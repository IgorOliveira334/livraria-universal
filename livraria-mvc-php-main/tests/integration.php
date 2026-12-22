<?php
declare(strict_types=1);

require_once __DIR__ . '/../DAO/Connection.php';
require_once __DIR__ . '/../DAO/UserDTO.php';
require_once __DIR__ . '/../DAO/BookDTO.php';
require_once __DIR__ . '/../DAO/PurchaseDTO.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Falha no teste: ' . $message);
    }
}

$email = 'integration-' . bin2hex(random_bytes(6)) . '@example.test';
$userId = null;
$bookIds = [];

try {
    $userInsert = $con->prepare(
        'INSERT INTO users (name, email, password, admin, secret_psw)
         VALUES (:name, :email, :password, 0, :secret)'
    );
    $userInsert->execute([
        ':name' => 'Usuário de integração',
        ':email' => $email,
        ':password' => password_hash('test-password', PASSWORD_DEFAULT),
        ':secret' => password_hash('test-secret', PASSWORD_DEFAULT),
    ]);
    $userId = (int) $con->lastInsertId();

    $bookInsert = $con->prepare(
        'INSERT INTO books (title, description, price, is_active, category, rating)
         VALUES (:title, :description, :price, :active, :category, :rating)'
    );

    foreach ([
        ['Livro de teste A', '10.50', 1],
        ['Livro de teste B', '20.75', 1],
        ['Livro de teste inativo', '30.00', 0],
    ] as $bookData) {
        $bookInsert->execute([
            ':title' => $bookData[0],
            ':description' => 'Registro temporário para teste automatizado.',
            ':price' => $bookData[1],
            ':active' => $bookData[2],
            ':category' => 'Tecnologia',
            ':rating' => 5.0,
        ]);
        $bookIds[] = (int) $con->lastInsertId();
    }

    $userDTO = new UserDTO($con);
    $bookDTO = new BookDTO($con);
    $purchaseDTO = new PurchaseDTO($con);

    expect($userDTO->makePurchase($bookIds[0], $userId) === true, 'compra válida deve ser criada');
    expect($userDTO->makePurchase($bookIds[0], $userId) === false, 'compra duplicada deve ser recusada');
    expect($userDTO->makePurchase($bookIds[2], $userId) === false, 'livro inativo não pode ser comprado');

    $priceQuery = $con->prepare(
        'SELECT price FROM purchases WHERE id_user = :user AND id_book = :book'
    );
    $priceQuery->execute([':user' => $userId, ':book' => $bookIds[0]]);
    expect(abs((float) $priceQuery->fetchColumn() - 10.50) < 0.001, 'compra comum deve gravar o preço do catálogo');

    expect(
        $purchaseDTO->createPurchase($userId, $bookIds[1], 0.01) === true,
        'compra administrativa válida deve ser criada'
    );
    expect(
        $purchaseDTO->createPurchase($userId, $bookIds[1], 0.01) === false,
        'compra administrativa duplicada deve ser recusada'
    );
    expect(
        $purchaseDTO->createPurchase($userId, $bookIds[2], 99.99) === false,
        'compra administrativa de livro inativo deve ser recusada'
    );

    $adminPriceQuery = $con->prepare(
        'SELECT price FROM purchases WHERE id_user = :user AND id_book = :book'
    );
    $adminPriceQuery->execute([':user' => $userId, ':book' => $bookIds[1]]);
    expect(abs((float) $adminPriceQuery->fetchColumn() - 20.75) < 0.001, 'painel deve usar o preço do catálogo');

    $purchaseIdQuery = $con->prepare(
        'SELECT id FROM purchases WHERE id_user = :user AND id_book = :book'
    );
    $purchaseIdQuery->execute([':user' => $userId, ':book' => $bookIds[1]]);
    $purchaseId = (int) $purchaseIdQuery->fetchColumn();

    expect(
        $purchaseDTO->updatePurchase($purchaseId, $userId, $bookIds[0]) === false,
        'edição não pode criar uma compra duplicada'
    );
    expect(
        $purchaseDTO->updatePurchase($purchaseId, $userId, $bookIds[2]) === false,
        'edição não pode selecionar livro inativo'
    );
    expect(
        $purchaseDTO->updatePurchase($purchaseId, $userId, $bookIds[1]) === true,
        'edição válida sem alteração de valores deve ser aceita'
    );

    $allBooks = $bookDTO->getAllBooks();
    $foundAuthorlessBook = false;
    foreach ($allBooks as $book) {
        if ((int) $book['id'] === $bookIds[0]) {
            $foundAuthorlessBook = ($book['author'] === 'Autor desconhecido');
            break;
        }
    }
    expect($foundAuthorlessBook, 'livros sem autor associado devem continuar na listagem');

    echo "Todos os testes de integração passaram.\n";
} finally {
    if ($userId !== null) {
        $deletePurchases = $con->prepare('DELETE FROM purchases WHERE id_user = :user');
        $deletePurchases->execute([':user' => $userId]);
    }

    if ($bookIds !== []) {
        $placeholders = implode(',', array_fill(0, count($bookIds), '?'));
        $deleteBooks = $con->prepare("DELETE FROM books WHERE id IN ($placeholders)");
        $deleteBooks->execute($bookIds);
    }

    if ($userId !== null) {
        $deleteUser = $con->prepare('DELETE FROM users WHERE id = :id');
        $deleteUser->execute([':id' => $userId]);
    }
}
