<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

csrf_validate();

if (empty($_SESSION['email']) || (int) ($_SESSION['admin'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Acesso não autorizado.');
}

require_once __DIR__ . '/DAO/Connection.php';
require_once __DIR__ . '/DAO/BookDTO.php';
require_once __DIR__ . '/Model/BookModel.php';
require_once __DIR__ . '/Controller/BookController.php';

$bookController = new BookController(new BookModel(new BookDTO($con)));
$redirect = './admin/books.php';

$positiveId = static function ($value) {
    $id = filter_var($value, FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? $id : null;
};

try {
    if (isset($_POST['delete'])) {
        $id = $positiveId($_POST['id'] ?? null);
        if (!$id) {
            throw new InvalidArgumentException('Livro inválido.');
        }

        $bookController->deleteBook($id);
    } elseif (isset($_POST['create']) || isset($_POST['edit'])) {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = $_POST['price'] ?? null;
        $isbn = trim((string) ($_POST['isbn'] ?? ''));
        $category = $_POST['category'] ?? 'Ficção';
        $rating = filter_var($_POST['rating'] ?? 5, FILTER_VALIDATE_FLOAT);
        $allowedCategories = ['Ficção', 'Educação', 'Romance', 'Tecnologia'];

        $titleLength = preg_match_all('/./us', $title);
        if ($title === '' || $titleLength === false || $titleLength > 255
            || !is_scalar($price) || !is_numeric($price)
            || !is_finite((float) $price) || (float) $price < 0
            || !in_array($category, $allowedCategories, true)
            || $rating === false || $rating < 0 || $rating > 5) {
            throw new InvalidArgumentException('Verifique os dados informados.');
        }

        $image = $_FILES['imageFile'] ?? null;
        $pdf = $_FILES['pdf'] ?? null;

        if (isset($_POST['create'])) {
            $bookController->addBook($title, $description, $price, $isbn, $image, $pdf, $category, $rating);
        } else {
            $id = $positiveId($_POST['id'] ?? null);
            if (!$id) {
                throw new InvalidArgumentException('Livro inválido para edição.');
            }
            $bookController->updateBook($id, $title, $description, $price, $isbn, $image, $pdf, $category, $rating);
        }
    } else {
        http_response_code(400);
        exit('Operação não reconhecida.');
    }

    header('Location: ' . $redirect . '?success=Operação concluída.');
} catch (Throwable $exception) {
    error_log('Book operation failed: ' . $exception->getMessage());
    header('Location: ' . $redirect . '?error=Não foi possível concluir a operação. Verifique os dados e os arquivos enviados.');
}
exit;
