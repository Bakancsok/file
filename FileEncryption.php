<?php
require_once __DIR__ . '/Settings.php';

class FileEncryption {
    private $settings;
    private $key;
    private $cipher = 'aes-256-cbc';
    
    public function __construct() {
        $this->settings = new Settings();
        $this->key = $this->settings->getEncryptionKey();
    }
    
    public function encryptFile($sourcePath, $destPath) {
        if (!file_exists($sourcePath)) {
            throw new Exception('Forrásfájl nem található');
        }
        
        $iv = random_bytes(openssl_cipher_iv_length($this->cipher));
        $data = file_get_contents($sourcePath);
        
        if ($data === false) {
            throw new Exception('Fájl olvasási hiba');
        }
        
        $encrypted = openssl_encrypt($data, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Titkosítási hiba');
        }
        
        // IV + titkosított adat tárolása
        $result = file_put_contents($destPath, $iv . $encrypted);
        
        if ($result === false) {
            throw new Exception('Titkosított fájl írási hiba');
        }
        
        return true;
    }
    
    public function decryptFile($sourcePath, $destPath) {
        if (!file_exists($sourcePath)) {
            throw new Exception('Titkosított fájl nem található');
        }
        
        $data = file_get_contents($sourcePath);
        
        if ($data === false) {
            throw new Exception('Fájl olvasási hiba');
        }
        
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        $decrypted = openssl_decrypt($encrypted, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Dekódolási hiba');
        }
        
        $result = file_put_contents($destPath, $decrypted);
        
        if ($result === false) {
            throw new Exception('Dekódolt fájl írási hiba');
        }
        
        return true;
    }
    
    public function generateEncryptedFilename($originalName) {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $hash = bin2hex(random_bytes(16));
        return $hash . ($ext ? '.' . $ext : '') . '.enc';
    }
}

// Upload Manager osztály
class UploadManager {
    private $db;
    private $settings;
    private $ftp;
    private $crypto;
    private $email;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->settings = new Settings();
        $this->ftp = new FTPManager();
        $this->crypto = new FileEncryption();
        $this->email = new EmailManager();
    }
    
    public function createUpload($data) {
        $token = bin2hex(random_bytes(32));
        $storageHours = (int)$this->settings->get('storage_hours', 48);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$storageHours} hours"));
        
        $stmt = $this->db->prepare("
            INSERT INTO uploads (upload_token, user_id, user_type, sender_email, 
                                recipient_email, message, expires_at, ip_address)
            VALUES (:token, :user_id, :user_type, :sender_email, 
                    :recipient_email, :message, :expires_at, :ip)
        ");
        
        $stmt->execute([
            ':token' => $token,
            ':user_id' => $data['user_id'] ?? null,
            ':user_type' => $data['user_type'],
            ':sender_email' => $data['sender_email'],
            ':recipient_email' => $data['recipient_email'],
            ':message' => $data['message'] ?? '',
            ':expires_at' => $expiresAt,
            ':ip' => getClientIP()
        ]);
        
        return [
            'upload_id' => $this->db->lastInsertId(),
            'token' => $token,
            'expires_at' => $expiresAt
        ];
    }
    
    public function addFile($uploadId, $fileData) {
        $originalName = $fileData['name'];
        $tempPath = $fileData['tmp_name'];
        $fileSize = $fileData['size'];
        $mimeType = $fileData['type'];
        
        // Méret ellenőrzés
        $maxSize = (int)$this->settings->get('max_file_size', 2048) * 1024 * 1024;
        if ($fileSize > $maxSize) {
            throw new Exception('A fájl túl nagy: ' . formatBytes($fileSize));
        }
        
        // Titkosított fájlnév generálás
        $encryptedName = $this->crypto->generateEncryptedFilename($originalName);
        $encryptedPath = UPLOAD_TEMP_DIR . $encryptedName;
        
        // Fájl titkosítás
        $this->crypto->encryptFile($tempPath, $encryptedPath);
        
        // FTP feltöltés
        $ftpPath = $this->ftp->uploadFile($encryptedPath, $encryptedName);
        
        // Helyi titkosított fájl törlése
        @unlink($encryptedPath);
        
        // Adatbázisba mentés
        $stmt = $this->db->prepare("
            INSERT INTO files (upload_id, original_name, encrypted_name, 
                              file_size, mime_type, ftp_path)
            VALUES (:upload_id, :original_name, :encrypted_name, 
                    :file_size, :mime_type, :ftp_path)
        ");
        
        $stmt->execute([
            ':upload_id' => $uploadId,
            ':original_name' => $originalName,
            ':encrypted_name' => $encryptedName,
            ':file_size' => $fileSize,
            ':mime_type' => $mimeType,
            ':ftp_path' => $ftpPath
        ]);
        
        // Upload statisztika frissítés
        $this->db->prepare("
            UPDATE uploads 
            SET file_count = file_count + 1, 
                total_size = total_size + :size
            WHERE id = :id
        ")->execute([':size' => $fileSize, ':id' => $uploadId]);
        
        return $this->db->lastInsertId();
    }
    
    public function sendNotification($uploadId) {
        $stmt = $this->db->prepare("
            SELECT u.*, 
                   (SELECT COUNT(*) FROM files WHERE upload_id = u.id) as file_count,
                   u.total_size
            FROM uploads u
            WHERE u.id = :id
        ");
        $stmt->execute([':id' => $uploadId]);
        $upload = $stmt->fetch();
        
        if (!$upload) {
            throw new Exception('Upload nem található');
        }
        
        $downloadUrl = BASE_URL . '/download?token=' . $upload['upload_token'];
        
        return $this->email->sendUploadNotification(
            $upload['recipient_email'],
            $upload['sender_email'],
            $upload['message'],
            $downloadUrl,
            $upload['file_count'],
            $upload['total_size'],
            date('Y-m-d H:i', strtotime($upload['expires_at']))
        );
    }
    
    public function getUploadByToken($token) {
        $stmt = $this->db->prepare("
            SELECT u.*, 
                   (SELECT COUNT(*) FROM files WHERE upload_id = u.id) as file_count
            FROM uploads u
            WHERE u.upload_token = :token 
            AND u.expires_at > NOW()
        ");
        $stmt->execute([':token' => $token]);
        return $stmt->fetch();
    }
    
    public function getFiles($uploadId) {
        $stmt = $this->db->prepare("
            SELECT id, original_name, file_size, mime_type, created_at
            FROM files
            WHERE upload_id = :id
            ORDER BY created_at ASC
        ");
        $stmt->execute([':id' => $uploadId]);
        return $stmt->fetchAll();
    }
    
    public function incrementDownloadCount($uploadId) {
        $this->db->prepare("
            UPDATE uploads 
            SET download_count = download_count + 1
            WHERE id = :id
        ")->execute([':id' => $uploadId]);
    }
    
    public function cleanExpiredUploads() {
        // Lejárt uploadok keresése
        $stmt = $this->db->query("
            SELECT u.id, f.ftp_path
            FROM uploads u
            LEFT JOIN files f ON f.upload_id = u.id
            WHERE u.expires_at < NOW()
        ");
        
        $deleted = 0;
        while ($row = $stmt->fetch()) {
            if ($row['ftp_path']) {
                $this->ftp->deleteFile($row['ftp_path']);
            }
            $deleted++;
        }
        
        // Törlés adatbázisból
        $this->db->query("DELETE FROM uploads WHERE expires_at < NOW()");
        
        return $deleted;
    }
}