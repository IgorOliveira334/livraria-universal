#!/usr/bin/env bash
set -euo pipefail

APP_DIR="livraria-mvc-php-main"
BASE_URL="http://127.0.0.1:8765"
SERVER_LOG="$(mktemp)"
USER_JAR="$(mktemp)"
LOGIN_JAR="$(mktemp)"
ADMIN_JAR="$(mktemp)"
BODY="$(mktemp)"
HEADERS="$(mktemp)"
PDF_NAME="ci-smoke-$(date +%s)-$RANDOM.pdf"
PDF_PATH="$PWD/private_uploads/pdfs/$PDF_NAME"
SERVER_PID=""

cleanup() {
  if [[ -n "$SERVER_PID" ]]; then kill "$SERVER_PID" 2>/dev/null || true; fi
  mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" \
    -e "UPDATE books SET file = NULL WHERE file = '$PDF_NAME';" >/dev/null 2>&1 || true
  rm -f "$PDF_PATH" "$SERVER_LOG" "$USER_JAR" "$LOGIN_JAR" "$ADMIN_JAR" "$BODY" "$HEADERS"
}
trap cleanup EXIT

php -S 127.0.0.1:8765 -t "$APP_DIR" >"$SERVER_LOG" 2>&1 &
SERVER_PID=$!
for attempt in $(seq 1 30); do
  if curl -sS "$BASE_URL/login.php" -o /dev/null; then break; fi
  sleep 1
done
curl -fsS "$BASE_URL/login.php" -o /dev/null

# Public pages and protected endpoints.
for page in index.php catalogo.php livro.php cadastro.php login.php; do
  code="$(curl -sS -o "$BODY" -w '%{http_code}' "$BASE_URL/$page")"
  [[ "$code" == "200" ]] || { echo "$page returned HTTP $code"; exit 1; }
done
code="$(curl -sS -o /dev/null -w '%{http_code}' "$BASE_URL/admin/index.php")"
[[ "$code" == "302" ]] || { echo "Admin page should redirect guests (got $code)"; exit 1; }
code="$(curl -sS -o /dev/null -w '%{http_code}' "$BASE_URL/download_book.php?id=1")"
[[ "$code" == "401" ]] || { echo "PDF endpoint should reject guests (got $code)"; exit 1; }
code="$(curl -sS -o /dev/null -w '%{http_code}' "$BASE_URL/logout.php")"
[[ "$code" == "405" ]] || { echo "Logout GET should be rejected (got $code)"; exit 1; }
code="$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$BASE_URL/logout.php")"
[[ "$code" == "403" ]] || { echo "Logout without CSRF should be rejected (got $code)"; exit 1; }

# Register a real temporary user through the HTTP form.
register_html="$(curl -fsS -c "$USER_JAR" -b "$USER_JAR" "$BASE_URL/cadastro.php")"
csrf="$(printf '%s' "$register_html" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p' | head -n1)"
[[ "$csrf" =~ ^[a-f0-9]{64}$ ]] || { echo "Registration form did not render a valid CSRF token"; exit 1; }
USER_EMAIL="ci-user-$(date +%s)-$RANDOM@example.test"
USER_PASSWORD="CITestPassword123!"
USER_SECRET="CITestSecret456!"
code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -c "$USER_JAR" -b "$USER_JAR" \
  --data-urlencode "csrf_token=$csrf" --data-urlencode "name=CI Test User" \
  --data-urlencode "email=$USER_EMAIL" --data-urlencode "password=$USER_PASSWORD" \
  --data-urlencode "secret=$USER_SECRET" --data-urlencode "register=1" \
  "$BASE_URL/registerAunthy.php")"
[[ "$code" == "302" ]] || { echo "Registration failed with HTTP $code"; cat "$BODY"; exit 1; }

# A non-admin must not enter the admin area or run admin actions.
code="$(curl -sS -o /dev/null -w '%{http_code}' -b "$USER_JAR" "$BASE_URL/admin/index.php")"
[[ "$code" == "302" ]] || { echo "Non-admin entered admin area (HTTP $code)"; exit 1; }
code="$(curl -sS -o /dev/null -w '%{http_code}' -b "$USER_JAR" \
  --data-urlencode "csrf_token=$csrf" --data-urlencode "delete=1" --data-urlencode "id=1" \
  "$BASE_URL/bookAction.php")"
[[ "$code" == "403" ]] || { echo "Non-admin book action was not rejected (HTTP $code)"; exit 1; }

# Login through the login form using a separate browser session.
login_html="$(curl -fsS -c "$LOGIN_JAR" -b "$LOGIN_JAR" "$BASE_URL/login.php")"
login_csrf="$(printf '%s' "$login_html" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p' | head -n1)"
[[ "$login_csrf" =~ ^[a-f0-9]{64}$ ]] || { echo "Login form did not render a valid CSRF token"; exit 1; }
code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -c "$LOGIN_JAR" -b "$LOGIN_JAR" \
  --data-urlencode "csrf_token=$login_csrf" --data-urlencode "email=$USER_EMAIL" \
  --data-urlencode "password=$USER_PASSWORD" --data-urlencode "secret=$USER_SECRET" \
  --data-urlencode "login=1" "$BASE_URL/loginAunthy.php")"
[[ "$code" == "302" ]] || { echo "Login failed with HTTP $code"; cat "$BODY"; exit 1; }

# Purchase, duplicate prevention, and protected PDF delivery.
book_html="$(curl -fsS -c "$LOGIN_JAR" -b "$LOGIN_JAR" "$BASE_URL/livro.php?id=1")"
book_csrf="$(printf '%s' "$book_html" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p' | head -n1)"
[[ "$book_csrf" =~ ^[a-f0-9]{64}$ ]] || { echo "Book page did not render a valid CSRF token"; exit 1; }
code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -c "$LOGIN_JAR" -b "$LOGIN_JAR" \
  --data-urlencode "csrf_token=$book_csrf" --data-urlencode "id_book=1" --data-urlencode "buy=1" \
  "$BASE_URL/purchaseAction.php")"
[[ "$code" == "302" ]] || { echo "Purchase failed with HTTP $code"; cat "$BODY"; exit 1; }
code="$(curl -sS -o "$BODY" -w '%{http_code}' -b "$LOGIN_JAR" \
  --data-urlencode "csrf_token=$book_csrf" --data-urlencode "id_book=1" --data-urlencode "buy=1" \
  "$BASE_URL/purchaseAction.php")"
[[ "$code" == "404" ]] || { echo "Duplicate purchase should be rejected (got $code)"; exit 1; }

mkdir -p "$(dirname "$PDF_PATH")"
printf '%%PDF-1.4\n%% CI protected download test\n%%%%EOF\n' > "$PDF_PATH"
mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" \
  -e "UPDATE books SET file = '$PDF_NAME' WHERE id = 1;"
code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -b "$LOGIN_JAR" "$BASE_URL/download_book.php?id=1")"
[[ "$code" == "200" ]] || { echo "Purchased PDF download failed with HTTP $code"; cat "$BODY"; exit 1; }
grep -qi '^Content-Type: application/pdf' "$HEADERS"
grep -q '^%PDF-' "$BODY"

# Create a temporary admin and verify protected admin pages and CRUD actions.
export LIVRARIA_ADMIN_NAME="CI Administrator"
export LIVRARIA_ADMIN_EMAIL="ci-admin-$(date +%s)-$RANDOM@example.test"
export LIVRARIA_ADMIN_PASSWORD="CITestAdminPassword123!"
export LIVRARIA_ADMIN_SECRET="CITestAdminSecret456!"
php "$APP_DIR/scripts/create_admin.php"

admin_html="$(curl -fsS -c "$ADMIN_JAR" -b "$ADMIN_JAR" "$BASE_URL/login.php")"
admin_csrf="$(printf '%s' "$admin_html" | sed -n 's/.*name="csrf_token" value="\([a-f0-9]*\)".*/\1/p' | head -n1)"
code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -c "$ADMIN_JAR" -b "$ADMIN_JAR" \
  --data-urlencode "csrf_token=$admin_csrf" --data-urlencode "email=$LIVRARIA_ADMIN_EMAIL" \
  --data-urlencode "password=$LIVRARIA_ADMIN_PASSWORD" --data-urlencode "secret=$LIVRARIA_ADMIN_SECRET" \
  --data-urlencode "login=1" "$BASE_URL/loginAunthy.php")"
[[ "$code" == "302" ]] || { echo "Admin login failed with HTTP $code"; cat "$BODY"; exit 1; }

for page in admin/index.php admin/books.php admin/authors.php admin/purchases.php; do
  code="$(curl -sS -o "$BODY" -w '%{http_code}' -b "$ADMIN_JAR" "$BASE_URL/$page")"
  [[ "$code" == "200" ]] || { echo "$page failed for admin (HTTP $code)"; cat "$BODY"; exit 1; }
done

code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -b "$ADMIN_JAR" \
  --data-urlencode "csrf_token=$admin_csrf" --data-urlencode "create=1" \
  --data-urlencode "name=CI Temporary Author" "$BASE_URL/authorAction.php")"
[[ "$code" == "302" ]] || { echo "Admin author creation failed (HTTP $code)"; cat "$BODY"; exit 1; }

AUTHOR_ID="$(mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" -Nse "SELECT id FROM authors WHERE name='CI Temporary Author' ORDER BY id DESC LIMIT 1")"
[[ -n "$AUTHOR_ID" ]] || { echo "Temporary author was not persisted"; exit 1; }
mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" \
  -e "DELETE FROM authors WHERE id = $AUTHOR_ID;"

# Validate legitimate PDF/image uploads and reject a disguised text file.
PDF_UPLOAD="$(mktemp --suffix=.pdf)"
IMAGE_UPLOAD="$(mktemp --suffix=.png)"
INVALID_UPLOAD="$(mktemp --suffix=.pdf)"
printf '%%PDF-1.4\n%% CI upload test\n%%%%EOF\n' > "$PDF_UPLOAD"
printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/8ioAAAAASUVORK5CYII=' | base64 -d > "$IMAGE_UPLOAD"
printf 'this is not a PDF' > "$INVALID_UPLOAD"
TEST_BOOK_TITLE="CI Upload Book $RANDOM"

code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -b "$ADMIN_JAR" \
  -F "csrf_token=$admin_csrf" -F "create=1" -F "title=$TEST_BOOK_TITLE" \
  -F "description=Temporary upload validation" -F "price=12.34" -F "isbn=" \
  -F "category=Tecnologia" -F "rating=5" -F "pdf=@$PDF_UPLOAD;type=application/pdf" \
  -F "imageFile=@$IMAGE_UPLOAD;type=image/png" "$BASE_URL/bookAction.php")"
[[ "$code" == "302" ]] || { echo "Valid book uploads failed (HTTP $code)"; cat "$BODY"; exit 1; }

BOOK_ROW="$(mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" -Nse "SELECT id, file, image FROM books WHERE title='$TEST_BOOK_TITLE' ORDER BY id DESC LIMIT 1")"
[[ -n "$BOOK_ROW" ]] || { echo "Uploaded test book was not persisted"; exit 1; }
IFS=$'\t' read -r TEST_BOOK_ID STORED_PDF STORED_IMAGE <<< "$BOOK_ROW"
[[ -f "$PWD/private_uploads/pdfs/$STORED_PDF" ]] || { echo "Uploaded PDF was not stored privately"; exit 1; }
[[ -f "$APP_DIR/assets/images/$STORED_IMAGE" ]] || { echo "Uploaded cover image was not stored"; exit 1; }
[[ ! -e "$APP_DIR/assets/pdfs/$STORED_PDF" ]] || { echo "PDF was stored in the public directory"; exit 1; }

code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -b "$ADMIN_JAR" \
  -F "csrf_token=$admin_csrf" -F "create=1" -F "title=CI Invalid PDF $RANDOM" \
  -F "description=Must be rejected" -F "price=1.00" -F "isbn=" \
  -F "category=Tecnologia" -F "rating=5" -F "pdf=@$INVALID_UPLOAD;type=application/pdf" \
  "$BASE_URL/bookAction.php")"
[[ "$code" == "302" ]] || { echo "Invalid PDF handling returned HTTP $code"; cat "$BODY"; exit 1; }

mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" \
  -e "DELETE FROM books WHERE id = $TEST_BOOK_ID;"
rm -f "$PWD/private_uploads/pdfs/$STORED_PDF" "$APP_DIR/assets/images/$STORED_IMAGE" "$PDF_UPLOAD" "$IMAGE_UPLOAD" "$INVALID_UPLOAD"

echo "HTTP end-to-end tests passed: public pages, CSRF, registration, login, permissions, purchases, protected PDF delivery, admin CRUD and upload validation."
\t' read -r TEST_BOOK_ID STORED_PDF STORED_IMAGE <<< "$BOOK_ROW"
[[ -f "$PWD/private_uploads/pdfs/$STORED_PDF" ]] || { echo "Uploaded PDF was not stored privately"; exit 1; }
[[ -f "$APP_DIR/assets/images/$STORED_IMAGE" ]] || { echo "Uploaded cover image was not stored"; exit 1; }
[[ ! -e "$APP_DIR/assets/pdfs/$STORED_PDF" ]] || { echo "PDF was stored in the public directory"; exit 1; }

code="$(curl -sS -o "$BODY" -D "$HEADERS" -w '%{http_code}' -b "$ADMIN_JAR" \
  -F "csrf_token=$admin_csrf" -F "create=1" -F "title=CI Invalid PDF $RANDOM" \
  -F "description=Must be rejected" -F "price=1.00" -F "isbn=" \
  -F "category=Tecnologia" -F "rating=5" -F "pdf=@$INVALID_UPLOAD;type=application/pdf" \
  "$BASE_URL/bookAction.php")"
[[ "$code" == "302" ]] || { echo "Invalid PDF handling returned HTTP $code"; cat "$BODY"; exit 1; }

mysql -h"$LIVRARIA_DB_HOST" -P"$LIVRARIA_DB_PORT" -u"$LIVRARIA_DB_USER" -p"$LIVRARIA_DB_PASSWORD" "$LIVRARIA_DB_NAME" \
  -e "DELETE FROM books WHERE id = $TEST_BOOK_ID;"
rm -f "$PWD/private_uploads/pdfs/$STORED_PDF" "$APP_DIR/assets/images/$STORED_IMAGE" "$PDF_UPLOAD" "$IMAGE_UPLOAD" "$INVALID_UPLOAD"

echo "HTTP end-to-end tests passed: public pages, CSRF, registration, login, permissions, purchases, protected PDF delivery, admin CRUD and upload validation."
