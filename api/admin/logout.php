<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

session_start();
$wasAuthenticated = isset($_SESSION['admin_authenticated']);

session_unset();
session_destroy();

if ($wasAuthenticated) {
    try {
        $logger = new ActivityLogger();
        $logger->log('admin_logout', 'Admin kijelentkezés');
    } catch (Exception $e) {
        // Csendben figyelmen kívül hagyjuk
    }
}

jsonResponse(['success' => true, 'message' => 'Sikeres kijelentkezés']);
?>