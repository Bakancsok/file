<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Settings.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

// Admin autentikáció ellenőrzés
if (!isset($_SESSION['admin_authenticated'])) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$settings = new Settings();
$logger = new ActivityLogger();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Beállítások lekérése
    $data = $settings->getAll();
    
    // Jelszavak maszkolása
    $data['admin_password'] = '****';
    $data['ftp_password'] = $data['ftp_password'] ? '****' : '';
    $data['smtp_password'] = $data['smtp_password'] ? '****' : '';
    
    jsonResponse($data);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Beállítások mentése
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['success' => false, 'message' => 'Invalid JSON'], 400);
    }
    
    try {
        // Admin jelszó kezelése külön
        if (!empty($input['new_admin_password'])) {
            $settings->updateAdminPassword($input['new_admin_password']);
            unset($input['new_admin_password']);
            $logger->log('admin_action', 'Admin jelszó megváltoztatva');
        }
        
        // Jelszó mezők kezelése - csak akkor frissítjük, ha nem maszkoltak
        if (isset($input['ftp_password']) && $input['ftp_password'] === '****') {
            unset($input['ftp_password']);
        }
        if (isset($input['smtp_password']) && $input['smtp_password'] === '****') {
            unset($input['smtp_password']);
        }
        
        // Beállítások mentése
        $settings->updateMultiple($input);
        
        $logger->log('admin_action', 'Beállítások frissítve');
        
        jsonResponse(['success' => true, 'message' => 'Beállítások mentve']);
        
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}