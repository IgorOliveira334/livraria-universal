<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/csrf.php';
csrf_validate();
if (!isset($_SESSION['email']) || (int) ($_SESSION['admin'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Acesso não autorizado.');
}
require_once './DAO/Connection.php';
require_once './DAO/BookDTO.php';
require_once './Model/BookModel.php';
require_once './Controller/BookController.php';

$bookController = new BookController(new BookModel(new BookDTO($con)));
if (isset($_POST['delete'])) {
    $bookController->deleteBook((int)($_POST['id'] ?? 0));
    header('Location: ./admin/books.php?success=Livro removido do catálogo.');
    exit;
}
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$price = $_POST['price'] ?? '';
$isbn = trim($_POST['isbn'] ?? '');
$category = $_POST['category'] ?? 'Ficção';
$rating = (float) ($_POST['rating'] ?? 5.0);
$allowedCategories = ['Ficção', 'Educação', 'Romance', 'Tecnologia'];
if (!in_array($category, $allowedCategories, true) || $rating < 0 || $rating > 5 || $title === '' || !is_numeric($price) || (float)$price < 0) {
    header('Location: ./admin/books.php?error=Verifique os dados informados.'); exit;
}
$image = $_FILES['imageFile'] ?? null;
$pdf = $_FILES['pdf'] ?? null;
try {
    if (isset($_POST['create'])) {
        $bookController->addBook($title, $description, $price, $isbn, $image, $pdf, $category, $rating);
    } elseif (isset($_POST['edit'])) {
        $bookController->updateBook((int)($_POST['id'] ?? 0), $title, $description, $price, $isbn, $image, $pdf, $category, $rating);
    }
    header('Location: ./admin/books.php?success=Operação concluída.');
} catch (Throwable $e) {
    header('Location: ./admin/books.php?error=' . urlencode($e->getMessage()));
}
exit;
