<?php
require_once __DIR__ . '/config.php';

class Settings {
    private $db;
    private $cache = [];
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->loadSettings();
    }
    
    private function loadSettings() {
        $stmt = $this->db->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $this->cache[$row['setting_key']] = $row['setting_value'];
        }
        
        // Encryption key generálás ha nincs
        if (empty($this->cache['encryption_key'])) {
            $key = base64_encode(random_bytes(32));
            $this->set('encryption_key', $key);
            $this->cache['encryption_key'] = $key;
        }
    }
    
    public function get($key, $default = null) {
        return $this->cache[$key] ?? $default;
    }
    
	public function set($key, $value) {
		$stmt = $this->db->prepare("
			INSERT INTO settings (setting_key, setting_value) 
			VALUES (:key, :value)
			ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
		");
		$stmt->execute([':key' => $key, ':value' => $value]);
		$this->cache[$key] = $value;
		return true;
	}
    
    public function getAll() {
        return $this->cache;
    }
    
    public function updateMultiple($settings) {
        foreach ($settings as $key => $value) {
            $this->set($key, $value);
        }
        return true;
    }
    
    // FTP beállítások
    public function getFtpConfig() {
        return [
            'host' => $this->get('ftp_host'),
            'username' => $this->get('ftp_username'),
            'password' => $this->get('ftp_password'),
            'port' => (int)$this->get('ftp_port', 21),
            'path' => $this->get('ftp_path', '/uploads')
        ];
    }
    
    // SMTP beállítások
    public function getSmtpConfig() {
        return [
            'host' => $this->get('smtp_host'),
            'port' => (int)$this->get('smtp_port', 587),
            'username' => $this->get('smtp_username'),
            'password' => $this->get('smtp_password'),
            'from_email' => $this->get('smtp_from_email'),
            'from_name' => $this->get('smtp_from_name', 'FileShare Platform')
        ];
    }
    
    // Admin jelszó ellenőrzés
    public function verifyAdminPassword($password) {
        $hash = $this->get('admin_password');
        return password_verify($password, $hash);
    }
    
    // Admin jelszó frissítés
    public function updateAdminPassword($newPassword) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->set('admin_password', $hash);
    }
    
    // Encryption key
    public function getEncryptionKey() {
        return base64_decode($this->get('encryption_key'));
    }
}

// FTP Manager osztály
class FTPManager {
    private $settings;
    public $conn = null;
    
    public function __construct() {
        $this->settings = new Settings();
    }
    
    public function connect() {
        $config = $this->settings->getFtpConfig();
        
        if (empty($config['host']) || empty($config['username'])) {
            throw new Exception('FTP konfiguráció hiányos');
        }
        
        $this->conn = ftp_connect($config['host'], $config['port'], 30);
        if (!$this->conn) {
            throw new Exception('FTP kapcsolat sikertelen: ' . $config['host']);
        }
        
        if (!ftp_login($this->conn, $config['username'], $config['password'])) {
            throw new Exception('FTP bejelentkezés sikertelen');
        }
        
        ftp_pasv($this->conn, true);
        return true;
    }
    
    public function uploadFile($localPath, $remoteName) {
        if (!$this->conn) {
            $this->connect();
        }
        
        $config = $this->settings->getFtpConfig();
        $remotePath = rtrim($config['path'], '/') . '/' . $remoteName;
        
        // Könyvtár létrehozása ha szükséges
        $this->createDirectory(dirname($remotePath));
        
        if (ftp_put($this->conn, $remotePath, $localPath, FTP_BINARY)) {
            return $remotePath;
        }
        
        throw new Exception('FTP feltöltés sikertelen: ' . $remoteName);
    }
    
    private function createDirectory($dir) {
        $parts = explode('/', trim($dir, '/'));
        $path = '';
        
        foreach ($parts as $part) {
            $path .= '/' . $part;
            @ftp_mkdir($this->conn, $path);
        }
    }
    
    public function deleteFile($remotePath) {
        if (!$this->conn) {
            $this->connect();
        }
        return @ftp_delete($this->conn, $remotePath);
    }
    
    public function __destruct() {
        if ($this->conn) {
            ftp_close($this->conn);
        }
    }
}

// Email Manager osztály
class EmailManager {
    private $settings;
    
    public function __construct() {
        $this->settings = new Settings();
    }
    
    public function sendUploadNotification($recipientEmail, $senderEmail, $message, $downloadUrl, $fileCount, $totalSize, $expiresAt) {
        $config = $this->settings->getSmtpConfig();
        
        if (empty($config['host']) || empty($config['username'])) {
            throw new Exception('SMTP konfiguráció hiányos');
        }
        
        $subject = "Fájlokat küldtek neked - FileShare";
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #4F46E5; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .button { display: inline-block; background: #4F46E5; color: white; padding: 12px 30px; 
                          text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .info { background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #4F46E5; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>📁 Új fájlok érkeztek</h1>
                </div>
                <div class='content'>
                    <p><strong>Feladó:</strong> $senderEmail</p>
                    
                    " . (!empty($message) ? "<div class='info'><strong>Üzenet:</strong><br>$message</div>" : "") . "
                    
                    <div class='info'>
                        <p><strong>Fájlok száma:</strong> $fileCount db</p>
                        <p><strong>Teljes méret:</strong> " . formatBytes($totalSize) . "</p>
                        <p><strong>Lejárat:</strong> $expiresAt</p>
                    </div>
                    
                    <center>
                        <a href='$downloadUrl' class='button'>Fájlok letöltése</a>
                    </center>
                    
                    <p style='color: #666; font-size: 12px; margin-top: 30px;'>
                        Ez egy automatikus üzenet. A fájlok csak a megadott ideig érhetők el.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return $this->send($recipientEmail, $subject, $body, $config);
    }
    
    private function send($to, $subject, $htmlBody, $config) {
        $headers = "From: {$config['from_name']} <{$config['from_email']}>\r\n";
        $headers .= "Reply-To: {$config['from_email']}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        // SMTP kapcsolat
        ini_set('SMTP', $config['host']);
        ini_set('smtp_port', $config['port']);
        
        // Egyszerűsített küldés (production környezetben PHPMailer ajánlott)
        return mail($to, $subject, $htmlBody, $headers);
    }
}