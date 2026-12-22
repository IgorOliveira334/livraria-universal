<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/csrf.php';
csrf_validate();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

$isAdmin = isset($_SESSION['email']) && (int) ($_SESSION['admin'] ?? 0) === 1;
$isLoggedIn = !empty($_SESSION['email']);

if (!$isLoggedIn) {
    header('Location: ./login.php');
    exit;
}

require_once __DIR__ . '/DAO/Connection.php';
require_once __DIR__ . '/DAO/UserDTO.php';
require_once __DIR__ . '/Model/UserModel.php';
require_once __DIR__ . '/Controller/UserController.php';

$userDTO = new UserDTO($con);
$userController = new UserController(new UserModel($userDTO));

if ($isAdmin && (isset($_POST['delete']) || isset($_POST['create']) || isset($_POST['edit']))) {
    require_once __DIR__ . '/DAO/PurchaseDTO.php';
    require_once __DIR__ . '/Model/PurchaseModel.php';
    require_once __DIR__ . '/Controller/PurchaseController.php';

    $purchaseController = new PurchaseController(new PurchaseModel(new PurchaseDTO($con)));
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    try {
        if (isset($_POST['delete'])) {
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Compra inválida.');
            }
            $purchaseController->deletePurchase($id);
        } elseif (isset($_POST['create']) || isset($_POST['edit'])) {
            $idUser = filter_input(INPUT_POST, 'id_user', FILTER_VALIDATE_INT);
            $idBook = filter_input(INPUT_POST, 'id_book', FILTER_VALIDATE_INT);

            if (!$idUser || $idUser < 1 || !$idBook || $idBook < 1) {
                throw new InvalidArgumentException('Informe IDs válidos de usuário e livro.');
            }

            if (isset($_POST['create'])) {
                if (!$purchaseController->createPurchase($idUser, $idBook, null)) {
                    throw new InvalidArgumentException('Livro indisponível para compra.');
                }
            } else {
                if (!$id || $id < 1) {
                    throw new InvalidArgumentException('Compra inválida para edição.');
                }
                if (!$purchaseController->updatePurchase($id, $idUser, $idBook, null)) {
                    throw new InvalidArgumentException('Livro indisponível para compra.');
                }
            }
        } else {
            throw new InvalidArgumentException('Operação não reconhecida.');
        }

        header('Location: ./admin/purchases.php?success=Operação concluída.');
    } catch (Throwable $e) {
        error_log('Purchase administration failed: ' . $e->getMessage());
        header('Location: ./admin/purchases.php?error=' . urlencode('Não foi possível concluir a operação. Verifique os dados informados.'));
    }
    exit;
}

if (isset($_POST['delete']) || isset($_POST['create']) || isset($_POST['edit'])) {
    http_response_code(403);
    exit('Acesso não autorizado.');
}

$idBook = filter_input(INPUT_POST, 'id_book', FILTER_VALIDATE_INT);
if (!$idBook || $idBook < 1) {
    http_response_code(400);
    exit('Livro inválido.');
}

$userId = $userController->getIdByEmail($_SESSION['email']);
if (!$userId) {
    $_SESSION = [];
    session_destroy();
    header('Location: ./login.php');
    exit;
}

if (!$userController->makePurchase($idBook, $userId)) {
    http_response_code(404);
    exit('Livro não encontrado, indisponível ou já adquirido.');
}

header('Location: ./index.php?purchase=success');
exit;
