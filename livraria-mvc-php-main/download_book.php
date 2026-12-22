<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['email'])) {
    http_response_code(401);
    exit('Faça login para acessar sua biblioteca.');
}

$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$bookId || $bookId < 1) {
    http_response_code(404);
    exit('Livro não encontrado.');
}

require_once __DIR__ . '/DAO/Connection.php';
require_once __DIR__ . '/DAO/PrivateStorage.php';

try {
    $query = $con->prepare(
        'SELECT b.title, b.file
         FROM books b
         INNER JOIN purchases p ON p.id_book = b.id
         INNER JOIN users u ON u.id = p.id_user
         WHERE b.id = :book_id AND u.email = :email AND b.is_active = 1
         LIMIT 1'
    );
    $query->execute([
        ':book_id' => $bookId,
        ':email' => $_SESSION['email'],
    ]);
    $book = $query->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('Protected book download failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Não foi possível abrir o livro no momento.');
}

if (!$book || empty($book['file'])) {
    http_response_code(404);
    exit('Livro não encontrado na sua biblioteca.');
}

$fileName = basename((string) $book['file']);
$filePath = private_pdf_storage_directory() . $fileName;

if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('O arquivo deste livro não está disponível.');
}

$handle = fopen($filePath, 'rb');
$signature = $handle ? fread($handle, 5) : '';
if ($handle) {
    fclose($handle);
}
if ($signature !== '%PDF-') {
    http_response_code(404);
    exit('O arquivo deste livro não é válido.');
}

$safeTitle = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $book['title']);
$safeTitle = trim((string) $safeTitle, '._-');
if ($safeTitle === '') {
    $safeTitle = 'livro';
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $safeTitle . '.pdf"');
header('Content-Length: ' . (string) filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');

readfile($filePath);
exit;
