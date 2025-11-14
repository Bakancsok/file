<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Settings.php';
require_once __DIR__ . '/../../FileEncryption.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

$userManager = new UserManager();

if (!$userManager->isLoggedIn() || $_SESSION['user_type'] !== 'staff') {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

$recipientEmail = $_POST['recipient_email'] ?? '';
$message = $_POST['message'] ?? '';

if (empty($recipientEmail)) {
    jsonResponse(['success' => false, 'message' => 'Email cím megadása kötelező'], 400);
}

if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Érvénytelen email cím'], 400);
}

if (empty($_FILES['files'])) {
    jsonResponse(['success' => false, 'message' => 'Legalább egy fájl kiválasztása kötelező'], 400);
}

try {
    $uploadManager = new UploadManager();
    
    $upload = $uploadManager->createUpload([
        'user_id' => $_SESSION['user_id'],
        'user_type' => 'staff',
        'sender_email' => $_SESSION['user_email'],
        'recipient_email' => $recipientEmail,
        'message' => $message
    ]);
    
    $files = $_FILES['files'];
    $fileCount = count($files['name']);
    
    for ($i = 0; $i < $fileCount; $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_OK) {
            $uploadManager->addFile($upload['upload_id'], [
                'name' => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'size' => $files['size'][$i],
                'type' => $files['type'][$i]
            ]);
        }
    }
    
    $uploadManager->sendNotification($upload['upload_id']);
    
    $logger = new ActivityLogger();
    $logger->log('staff_upload', "Files sent to $recipientEmail", $_SESSION['user_id'], $upload['upload_id']);
    
    jsonResponse([
        'success' => true, 
        'message' => 'Fájlok sikeresen elküldve',
        'token' => $upload['token']
    ]);
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>