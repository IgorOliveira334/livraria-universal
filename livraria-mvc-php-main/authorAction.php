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
require_once __DIR__ . '/DAO/AuthorDTO.php';
require_once __DIR__ . '/Model/AuthorModel.php';
require_once __DIR__ . '/Controller/AuthorController.php';

$authorController = new AuthorController(new AuthorModel(new AuthorDTO($con)));

$positiveId = static function ($value) {
    $id = filter_var($value, FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? $id : null;
};

try {
    if (isset($_POST['create'])) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $nameLength = preg_match_all('/./us', $name);
        if ($name === '' || $nameLength === false || $nameLength > 255) {
            throw new InvalidArgumentException('Informe um nome de autor válido.');
        }
        $authorController->addAuthor($name);
    } elseif (isset($_POST['edit'])) {
        $id = $positiveId($_POST['id'] ?? null);
        $name = trim((string) ($_POST['name'] ?? ''));
        $nameLength = preg_match_all('/./us', $name);
        if (!$id || $name === '' || $nameLength === false || $nameLength > 255) {
            throw new InvalidArgumentException('Informe dados válidos para o autor.');
        }
        $authorController->updateAuthor($id, $name);
    } elseif (isset($_POST['delete'])) {
        $id = $positiveId($_POST['id'] ?? null);
        if (!$id) {
            throw new InvalidArgumentException('Autor inválido.');
        }
        $authorController->deleteAuthor($id);
    } elseif (isset($_POST['createLink'])) {
        $authorId = $positiveId($_POST['id_author'] ?? null);
        $bookId = $positiveId($_POST['id_book'] ?? null);
        if (!$authorId || !$bookId) {
            throw new InvalidArgumentException('Selecione um autor e um livro válidos.');
        }
        $authorController->setAuthorBook($authorId, $bookId);
    } elseif (isset($_POST['editLink'])) {
        $oldAuthorId = $positiveId($_POST['old_id_author'] ?? null);
        $oldBookId = $positiveId($_POST['old_id_book'] ?? null);
        $authorId = $positiveId($_POST['id_author'] ?? null);
        $bookId = $positiveId($_POST['id_book'] ?? null);
        if (!$oldAuthorId || !$oldBookId || !$authorId || !$bookId) {
            throw new InvalidArgumentException('Dados inválidos para atualizar o vínculo.');
        }
        $authorController->updateAuthorBook($oldAuthorId, $oldBookId, $authorId, $bookId);
    } elseif (isset($_POST['deleteLink'])) {
        $authorId = $positiveId($_POST['id_author'] ?? null);
        $bookId = $positiveId($_POST['id_book'] ?? null);
        if (!$authorId || !$bookId) {
            throw new InvalidArgumentException('Vínculo inválido.');
        }
        $authorController->removeAuthorBook($authorId, $bookId);
    } else {
        http_response_code(400);
        exit('Operação não reconhecida.');
    }

    header('Location: ./admin/authors.php?success=Operação concluída.');
} catch (Throwable $exception) {
    error_log('Author operation failed: ' . $exception->getMessage());
    header('Location: ./admin/authors.php?error=Não foi possível concluir a operação. Verifique os dados informados.');
}
exit;
