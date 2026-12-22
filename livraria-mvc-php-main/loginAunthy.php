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

if (!isset($_POST['login'])) {
    http_response_code(400);
    exit('Solicitação inválida.');
}

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? '';
$secret = $_POST['secret'] ?? '';

if (!$email || !is_string($password) || $password === ''
    || !is_string($secret) || trim($secret) === '') {
    header('Location: ./login.php?error=Preencha%20as%20credenciais%20corretamente');
    exit;
}

require_once __DIR__ . '/DAO/Connection.php';
require_once __DIR__ . '/DAO/UserDTO.php';
require_once __DIR__ . '/Model/UserModel.php';
require_once __DIR__ . '/Controller/UserController.php';

$userDTO = new UserDTO($con);
$userModel = new UserModel($userDTO);
$userController = new UserController($userModel);
$userController->login($email, $password, trim($secret));
