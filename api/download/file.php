// =============================================================================
// 5. FÁJL: api/download/file.php
// =============================================================================
/*
<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../FileEncryption.php';

$token = $_GET['token'] ?? '';
$fileId = $_GET['file_id'] ?? '';

if (empty($token) || empty($fileId)) {
    http_response_code(400);
    die('Hiányzó paraméterek');
}

try {
    $uploadManager = new UploadManager();
    $upload = $uploadManager->getUploadByToken($token);
    
    if (!$upload) {
        http_response_code(404);
        die('Érvénytelen vagy lejárt link');
    }
    
    // Fájl adatainak lekérése
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT * FROM files 
        WHERE id = :id AND upload_id = :upload_id
    ");
    $stmt->execute([':id' => $fileId, ':upload_id' => $upload['id']]);
    $file = $stmt->fetch();
    
    if (!$file) {
        http_response_code(404);
        die('Fájl nem található');
    }
    
    // FTP-ről letöltés
    $ftp = new FTPManager();
    $ftp->connect();
    
    $tempEncrypted = UPLOAD_TEMP_DIR . 'download_' . uniqid() . '.enc';
    $tempDecrypted = UPLOAD_TEMP_DIR . 'download_' . uniqid() . '_dec';
    
    // Fájl letöltése FTP-ről
    if (!ftp_get($ftp->conn, $tempEncrypted, $file['ftp_path'], FTP_BINARY)) {
        http_response_code(500);
        die('Fájl letöltési hiba');
    }
    
    // Dekódolás
    $crypto = new FileEncryption();
    $crypto->decryptFile($tempEncrypted, $tempDecrypted);
    
    // Letöltés számláló növelése
    $uploadManager->incrementDownloadCount($upload['id']);
    
    // Aktivitás naplózás
    $logger = new ActivityLogger();
    $logger->log('file_download', "File downloaded: {$file['original_name']}", null, $upload['id']);
    
    // Fájl küldése
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
    header('Content-Length: ' . filesize($tempDecrypted));
    
    readfile($tempDecrypted);
    
    // Temp fájlok törlése
    @unlink($tempEncrypted);
    @unlink($tempDecrypted);
    
} catch (Exception $e) {
    http_response_code(500);
    die('Hiba: ' . $e->getMessage());
}
?>
*/