<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$username = $input['username'] ?? '';
$password = $input['password'] ?? '';

// DEBUG log
file_put_contents(__DIR__ . '/login_debug.log', 
    date('Y-m-d H:i:s') . " - Attempting login: $username\n", 
    FILE_APPEND
);

$userManager = new UserManager();

if ($userManager->authenticate($username, $password)) {
    $logger = new ActivityLogger();
    $logger->log('staff_login', "Staff login: $username", $_SESSION['user_id']);
    
    jsonResponse(['success' => true, 'message' => 'Login successful']);
} else {
    jsonResponse(['success' => false, 'message' => 'Hibás bejelentkezési adatok'], 401);
}
?>