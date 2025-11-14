<?php
/**
 * Remote Control API
 * Távoli vezérlés API master kulccsal
 * 
 * Használat:
 * POST /api/remote/control.php
 * Headers: X-Master-Key: your_master_key
 * Body: {"action": "...", "params": {...}}
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Settings.php';
require_once __DIR__ . '/../../UserManager.php';
require_once __DIR__ . '/../../FileEncryption.php';

header('Content-Type: application/json');

// Master kulcs - VÁLTOZTASD MEG ÉLES KÖRNYEZETBEN!
define('MASTER_KEY', 'your_super_secret_master_key_change_this_12345');

// Autentikáció
$providedKey = $_SERVER['HTTP_X_MASTER_KEY'] ?? '';

if ($providedKey !== MASTER_KEY) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized - Invalid master key'], 401);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$params = $input['params'] ?? [];

$logger = new ActivityLogger();
$logger->log('remote_control', "Remote action: $action", null, null);

try {
    switch ($action) {
        // ============ RENDSZERINFO ============
        case 'get_system_info':
            $settings = new Settings();
            $stats = $logger->getStats();
            
            jsonResponse([
                'success' => true,
                'data' => [
                    'version' => '1.0.0',
                    'php_version' => phpversion(),
                    'install_path' => __DIR__,
                    'base_url' => BASE_URL,
                    'stats' => $stats,
                    'disk_space' => [
                        'free' => disk_free_space('.'),
                        'total' => disk_total_space('.')
                    ]
                ]
            ]);
            break;
            
        // ============ BEÁLLÍTÁSOK ============
        case 'get_settings':
            $settings = new Settings();
            $data = $settings->getAll();
            
            // Érzékeny adatok maszkolása
            $data['admin_password'] = '****';
            $data['ftp_password'] = '****';
            $data['smtp_password'] = '****';
            
            jsonResponse(['success' => true, 'data' => $data]);
            break;
            
        case 'update_settings':
            if (empty($params)) {
                jsonResponse(['success' => false, 'message' => 'No settings provided'], 400);
            }
            
            $settings = new Settings();
            $settings->updateMultiple($params);
            
            jsonResponse(['success' => true, 'message' => 'Settings updated']);
            break;
            
        // ============ FELHASZNÁLÓK ============
        case 'list_users':
            $userManager = new UserManager();
            $users = $userManager->getAllUsers();
            
            jsonResponse(['success' => true, 'data' => $users]);
            break;
            
        case 'create_user':
            $username = $params['username'] ?? '';
            $email = $params['email'] ?? '';
            $password = $params['password'] ?? '';
            
            if (empty($username) || empty($email) || empty($password)) {
                jsonResponse(['success' => false, 'message' => 'Missing required fields'], 400);
            }
            
            $userManager = new UserManager();
            $userId = $userManager->createUser($username, $email, $password);
            
            jsonResponse(['success' => true, 'message' => 'User created', 'user_id' => $userId]);
            break;
            
        case 'delete_user':
            $userId = $params['user_id'] ?? null;
            
            if (!$userId) {
                jsonResponse(['success' => false, 'message' => 'User ID required'], 400);
            }
            
            $userManager = new UserManager();
            $userManager->deleteUser($userId);
            
            jsonResponse(['success' => true, 'message' => 'User deleted']);
            break;
            
        // ============ AKTIVITÁS ============
        case 'get_activity':
            $limit = $params['limit'] ?? 100;
            $activities = $logger->getRecentActivity($limit);
            
            jsonResponse(['success' => true, 'data' => $activities]);
            break;
            
        // ============ FELTÖLTÉSEK KEZELÉSE ============
        case 'list_uploads':
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("
                SELECT u.*, 
                       (SELECT username FROM users WHERE id = u.user_id) as username
                FROM uploads u
                WHERE u.expires_at > NOW()
                ORDER BY u.created_at DESC
                LIMIT 50
            ");
            $uploads = $stmt->fetchAll();
            
            jsonResponse(['success' => true, 'data' => $uploads]);
            break;
            
        case 'delete_upload':
            $uploadId = $params['upload_id'] ?? null;
            
            if (!$uploadId) {
                jsonResponse(['success' => false, 'message' => 'Upload ID required'], 400);
            }
            
            $db = Database::getInstance()->getConnection();
            $uploadManager = new UploadManager();
            
            // Fájlok törlése FTP-ről
            $stmt = $db->prepare("SELECT ftp_path FROM files WHERE upload_id = :id");
            $stmt->execute([':id' => $uploadId]);
            
            $ftp = new FTPManager();
            while ($file = $stmt->fetch()) {
                $ftp->deleteFile($file['ftp_path']);
            }
            
            // Adatbázisból törlés
            $db->prepare("DELETE FROM uploads WHERE id = :id")->execute([':id' => $uploadId]);
            
            jsonResponse(['success' => true, 'message' => 'Upload deleted']);
            break;
            
        // ============ KARBANTARTÁS ============
        case 'cleanup_expired':
            $uploadManager = new UploadManager();
            $deleted = $uploadManager->cleanExpiredUploads();
            
            jsonResponse(['success' => true, 'message' => "Deleted $deleted expired uploads"]);
            break;
            
        case 'test_ftp':
            try {
                $ftp = new FTPManager();
                $ftp->connect();
                jsonResponse(['success' => true, 'message' => 'FTP connection successful']);
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => 'FTP error: ' . $e->getMessage()]);
            }
            break;
            
        case 'test_email':
            $recipientEmail = $params['email'] ?? '';
            
            if (empty($recipientEmail)) {
                jsonResponse(['success' => false, 'message' => 'Email required'], 400);
            }
            
            $emailManager = new EmailManager();
            $result = $emailManager->sendUploadNotification(
                $recipientEmail,
                'test@example.com',
                'Test message from remote control',
                BASE_URL,
                1,
                1024,
                date('Y-m-d H:i')
            );
            
            jsonResponse(['success' => $result, 'message' => $result ? 'Email sent' : 'Email failed']);
            break;
            
        // ============ RENDSZER VEZÉRLÉS ============
        case 'disable_system':
            $settings = new Settings();
            $settings->set('system_disabled', '1');
            $settings->set('disable_message', $params['message'] ?? 'A rendszer ideiglenesen nem elérhető.');
            
            jsonResponse(['success' => true, 'message' => 'System disabled']);
            break;
            
        case 'enable_system':
            $settings = new Settings();
            $settings->set('system_disabled', '0');
            
            jsonResponse(['success' => true, 'message' => 'System enabled']);
            break;
            
        case 'change_admin_password':
            $newPassword = $params['new_password'] ?? '';
            
            if (empty($newPassword)) {
                jsonResponse(['success' => false, 'message' => 'New password required'], 400);
            }
            
            $settings = new Settings();
            $settings->updateAdminPassword($newPassword);
            
            jsonResponse(['success' => true, 'message' => 'Admin password changed']);
            break;
            
        // ============ ADATBÁZIS BACKUP ============
        case 'backup_database':
            $db = Database::getInstance()->getConnection();
            $tables = ['settings', 'users', 'uploads', 'files', 'activity_log'];
            
            $backup = "-- FileShare Database Backup\n";
            $backup .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            
            foreach ($tables as $table) {
                $stmt = $db->query("SELECT * FROM $table");
                $rows = $stmt->fetchAll();
                
                $backup .= "-- Table: $table\n";
                foreach ($rows as $row) {
                    $values = array_map(function($v) use ($db) {
                        return $db->quote($v);
                    }, array_values($row));
                    
                    $backup .= "INSERT INTO $table VALUES (" . implode(', ', $values) . ");\n";
                }
                $backup .= "\n";
            }
            
            jsonResponse(['success' => true, 'data' => $backup]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Unknown action: ' . $action], 400);
    }
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
?>