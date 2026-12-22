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

if (!isset($_POST['register'])) {
    http_response_code(400);
    exit('Solicitação inválida.');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
$secret = trim((string) ($_POST['secret'] ?? ''));

$nameLength = preg_match_all('/./us', $name);
$secretLength = preg_match_all('/./us', $secret);

if ($name === '' || $nameLength === false || $nameLength > 255 || !$email
    || !is_string($password) || strlen($password) < 8
    || $secret === '' || $secretLength === false || $secretLength > 255) {
    header('Location: ./cadastro.php?error=Confira%20os%20dados%20e%20use%20uma%20senha%20com%20ao%20menos%208%20caracteres');
    exit;
}

require_once __DIR__ . '/DAO/Connection.php';
require_once __DIR__ . '/DAO/UserDTO.php';
require_once __DIR__ . '/Model/UserModel.php';
require_once __DIR__ . '/Controller/UserController.php';

$userDTO = new UserDTO($con);
$userModel = new UserModel($userDTO);
$userController = new UserController($userModel);

// Public registration must never grant administrator privileges.
$userController->register($name, $email, $password, false, $secret);
