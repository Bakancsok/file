<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Settings.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method', 'method' => $_SERVER['REQUEST_METHOD']], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$password = $input['password'] ?? '';

// Debug info
$debug = [
    'received_password' => $password,
    'password_length' => strlen($password)
];

if (empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Jelszó megadása kötelező', 'debug' => $debug], 400);
}

try {
    $settings = new Settings();
    $stored_hash = $settings->get('admin_password');
    
    $debug['stored_hash'] = $stored_hash;
    $debug['hash_length'] = strlen($stored_hash);
    
    // Közvetlen password_verify teszt
    $verify_result = password_verify($password, $stored_hash);
    $debug['verify_result'] = $verify_result;
    
    // Settings osztály metódus teszt
    $settings_verify = $settings->verifyAdminPassword($password);
    $debug['settings_verify'] = $settings_verify;
    
    if ($verify_result || $settings_verify) {
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_login_time'] = time();
        
        $logger = new ActivityLogger();
        $logger->log('admin_login', 'Admin bejelentkezés sikeres');
        
        jsonResponse(['success' => true, 'message' => 'Sikeres bejelentkezés', 'debug' => $debug]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Hibás jelszó', 'debug' => $debug], 401);
    }
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false, 
        'message' => 'Hiba: ' . $e->getMessage(),
        'debug' => $debug,
        'trace' => $e->getTraceAsString()
    ], 500);
}
?>