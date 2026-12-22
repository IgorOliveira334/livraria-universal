<?php

    class UserDTO {

        private $con;

        public function __construct(PDO $pDO) {
            $this->con = $pDO;
        }

        private function verifyAndUpgradeCredential($plainText, $storedHash) {
            if (!is_string($storedHash) || $storedHash === '') {
                return false;
            }

            if (password_verify($plainText, $storedHash)) {
                if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                    return password_hash($plainText, PASSWORD_DEFAULT);
                }

                return true;
            }

            // Upgrade legacy plaintext credentials after a successful login.
            if (hash_equals($storedHash, $plainText)) {
                return password_hash($plainText, PASSWORD_DEFAULT);
            }

            return false;
        }

        public function login($email, $password, $secret) {
            $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->con->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return null;
            }

            $passwordResult = $this->verifyAndUpgradeCredential(
                $password,
                $user['password'] ?? ''
            );
            $secretResult = $this->verifyAndUpgradeCredential(
                $secret,
                $user['secret_psw'] ?? ''
            );

            if ($passwordResult === false || $secretResult === false) {
                return null;
            }

            if (is_string($passwordResult) || is_string($secretResult)) {
                $update = $this->con->prepare(
                    "UPDATE users SET password = :password, secret_psw = :secret WHERE id = :id"
                );
                $update->execute([
                    ':password' => is_string($passwordResult)
                        ? $passwordResult
                        : $user['password'],
                    ':secret' => is_string($secretResult)
                        ? $secretResult
                        : $user['secret_psw'],
                    ':id' => $user['id']
                ]);
            }

            unset($user['password'], $user['secret_psw']);
            return $user;
        }

        public function register($name, $email, $password, $admin, $secret) {
            $checkSql = "SELECT id FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->con->prepare($checkSql);
            $stmt->execute([':email' => $email]);

            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                return "error";
            }

            $sql = "INSERT INTO users (name, email, password, admin, secret_psw)
                    VALUES (:name, :email, :password, 0, :secret)";
            $stmt = $this->con->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':secret' => password_hash($secret, PASSWORD_DEFAULT)
            ]);
        }

        public function update($name, $email, $password, $admin, $secret, $id) {
            $sql = "UPDATE users SET name = :name, email = :email, password = :password, admin = :admin, secret_psw = :secret WHERE id = :id";
            $stmt = $this->con->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':admin' => $admin,
                ':secret' => password_hash($secret, PASSWORD_DEFAULT),
                ':id' => $id
            ]);
        }

        public function getIdByEmail($email) {
            $sql = "SELECT id FROM users WHERE email = :email";
            $stmt = $this->con->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ? $user['id'] : null;
        }

        public function makePurchase($id_book, $id_user) {
            // The catalog price is authoritative; never accept a browser-supplied price.
            // Locking the book row prevents concurrent duplicate purchases for the same user.
            $this->con->beginTransaction();

            try {
                $bookQuery = $this->con->prepare(
                    "SELECT price FROM books WHERE id = :id_book AND is_active = 1" . ($this->con->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '')
                );
                $bookQuery->execute([':id_book' => $id_book]);
                $book = $bookQuery->fetch(PDO::FETCH_ASSOC);

                if (!$book) {
                    $this->con->commit();
                    return false;
                }

                $existingPurchase = $this->con->prepare(
                    "SELECT id FROM purchases WHERE id_book = :id_book AND id_user = :id_user LIMIT 1"
                );
                $existingPurchase->execute([
                    ':id_book' => $id_book,
                    ':id_user' => $id_user
                ]);

                if ($existingPurchase->fetch(PDO::FETCH_ASSOC)) {
                    $this->con->commit();
                    return false;
                }

                $sql = "INSERT INTO purchases (id_book, id_user, price) VALUES (:id_book, :id_user, :price)";
                $stmt = $this->con->prepare($sql);
                $stmt->execute([
                    ':id_book' => $id_book,
                    ':id_user' => $id_user,
                    ':price' => $book['price']
                ]);

                $this->con->commit();
                return true;
            } catch (Throwable $exception) {
                if ($this->con->inTransaction()) {
                    $this->con->rollBack();
                }
                throw $exception;
            }
        }

        public function getAllUsers() {
            $sql = "SELECT id, name, email, admin, created_at FROM users";
            $stmt = $this->con->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

?>
