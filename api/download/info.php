// =============================================================================
// 4. FÁJL: api/download/info.php
// =============================================================================
/*
<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../FileEncryption.php';

header('Content-Type: application/json');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    jsonResponse(['success' => false, 'message' => 'Token hiányzik'], 400);
}

try {
    $uploadManager = new UploadManager();
    $upload = $uploadManager->getUploadByToken($token);
    
    if (!$upload) {
        jsonResponse(['success' => false, 'message' => 'Érvénytelen vagy lejárt link'], 404);
    }
    
    $files = $uploadManager->getFiles($upload['id']);
    
    jsonResponse([
        'success' => true,
        'upload' => $upload,
        'files' => $files
    ]);
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>
*/