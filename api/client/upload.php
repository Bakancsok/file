// =============================================================================
// 3. FÁJL: api/client/upload.php
// =============================================================================
/*
<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Settings.php';
require_once __DIR__ . '/../../FileEncryption.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

$senderEmail = $_POST['sender_email'] ?? '';
$message = $_POST['message'] ?? '';

if (empty($senderEmail)) {
    jsonResponse(['success' => false, 'message' => 'Email cím megadása kötelező'], 400);
}

if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Érvénytelen email cím'], 400);
}

if (empty($_FILES['files'])) {
    jsonResponse(['success' => false, 'message' => 'Legalább egy fájl kiválasztása kötelező'], 400);
}

try {
    $settings = new Settings();
    $recipientEmail = $settings->get('client_email');
    
    if (empty($recipientEmail)) {
        jsonResponse(['success' => false, 'message' => 'Rendszer hiba - ügyfél email nincs beállítva'], 500);
    }
    
    $uploadManager = new UploadManager();
    
    $upload = $uploadManager->createUpload([
        'user_id' => null,
        'user_type' => 'client',
        'sender_email' => $senderEmail,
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
    $logger->log('client_upload', "Client upload from $senderEmail", null, $upload['upload_id']);
    
    jsonResponse([
        'success' => true, 
        'message' => 'Fájlok sikeresen elküldve',
        'token' => $upload['token']
    ]);
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>
*/