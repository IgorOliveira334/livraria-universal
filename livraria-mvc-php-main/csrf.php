<?php
/**
 * Proteção CSRF para formulários que alteram estado.
 * A sessão deve estar ativa antes de chamar estas funções.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('A sessão precisa estar ativa para gerar o token CSRF.');
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_validate(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        http_response_code(403);
        exit('Solicitação não autorizada.');
    }

    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !is_string($sessionToken)
        || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(403);
        exit('Solicitação inválida ou expirada. Atualize a página e tente novamente.');
    }
}
