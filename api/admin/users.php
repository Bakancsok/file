<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_authenticated'])) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userManager = new UserManager();
$logger = new ActivityLogger();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $users = $userManager->getAllUsers();
    jsonResponse($users);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = $input['username'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Minden mező kitöltése kötelező'], 400);
    }
    
    try {
        $userId = $userManager->createUser($username, $email, $password);
        $logger->log('admin_action', "Új felhasználó létrehozva: $username");
        jsonResponse(['success' => true, 'message' => 'Felhasználó létrehozva', 'user_id' => $userId]);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $userId = $_GET['id'] ?? null;
    
    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'User ID hiányzik'], 400);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    try {
        $userManager->updateUser($userId, $input);
        $logger->log('admin_action', "Felhasználó frissítve: ID $userId");
        jsonResponse(['success' => true, 'message' => 'Felhasználó frissítve']);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $userId = $_GET['id'] ?? null;
    
    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'User ID hiányzik'], 400);
    }
    
    try {
        $userManager->deleteUser($userId);
        $logger->log('admin_action', "Felhasználó törölve: ID $userId");
        jsonResponse(['success' => true, 'message' => 'Felhasználó törölve']);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
    }
    
} else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}
?>