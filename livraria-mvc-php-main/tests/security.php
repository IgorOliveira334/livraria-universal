<?php
declare(strict_types=1);

require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/../DAO/PrivateStorage.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function securityExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Falha no teste de segurança: ' . $message);
    }
}

$firstToken = csrf_token();
$secondToken = csrf_token();

securityExpect(strlen($firstToken) === 64, 'token CSRF deve ter 256 bits em hexadecimal');
securityExpect((bool) preg_match('/^[a-f0-9]{64}$/', $firstToken), 'token CSRF deve conter somente hexadecimal');
securityExpect(hash_equals($firstToken, $secondToken), 'token deve permanecer estável durante a sessão');

$_POST['csrf_token'] = $firstToken;
csrf_validate();

$applicationRoot = realpath(__DIR__ . '/..');
$privatePdfPath = private_pdf_storage_directory();
securityExpect(
    $applicationRoot !== false && strpos($privatePdfPath, $applicationRoot . DIRECTORY_SEPARATOR) !== 0,
    'armazenamento privado de PDFs deve ficar fora do document root da aplicação'
);

$downloadSource = file_get_contents(__DIR__ . '/../download_book.php');
securityExpect(
    is_string($downloadSource)
        && strpos($downloadSource, 'INNER JOIN purchases') !== false
        && strpos($downloadSource, 'u.email = :email') !== false,
    'rota de download deve validar compra e identidade do usuário'
);

echo "Todos os testes de segurança passaram.\n";
