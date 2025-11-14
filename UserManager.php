<?php
require_once __DIR__ . '/config.php';

class UserManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function authenticate($username, $password) {
        $stmt = $this->db->prepare("
            SELECT id, username, email, password_hash, is_active
            FROM users
            WHERE (username = ? OR email = ?) AND is_active = 1
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return false;
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        
        // Utolsó belépés frissítése
        $updateStmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        
        // Session beállítás
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_type'] = 'staff';
        
        return $user;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function createUser($username, $email, $password) {
        // Ellenőrzés: létezik-e már
        $stmt = $this->db->prepare("
            SELECT id FROM users WHERE username = :username OR email = :email
        ");
        $stmt->execute([':username' => $username, ':email' => $email]);
        
        if ($stmt->fetch()) {
            throw new Exception('A felhasználónév vagy email már foglalt');
        }
        
        // Email validálás
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Érvénytelen email cím');
        }
        
        // Jelszó hash
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password_hash)
            VALUES (:username, :email, :password)
        ");
        
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password' => $passwordHash
        ]);
        
        return $this->db->lastInsertId();
    }
    
    public function updateUser($id, $data) {
        $updates = [];
        $params = [':id' => $id];
        
        if (isset($data['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Érvénytelen email cím');
            }
            $updates[] = "email = :email";
            $params[':email'] = $data['email'];
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            $updates[] = "password_hash = :password";
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        if (isset($data['is_active'])) {
            $updates[] = "is_active = :is_active";
            $params[':is_active'] = (int)$data['is_active'];
        }
        
        if (empty($updates)) {
            return true;
        }
        
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function deleteUser($id) {
        // Ellenőrzés: van-e upload-ja
        $stmt = $this->db->prepare("SELECT COUNT(*) as cnt FROM uploads WHERE user_id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        
        if ($result['cnt'] > 0) {
            // User ID nullázása az uploadoknál törlés helyett
            $this->db->prepare("UPDATE uploads SET user_id = NULL WHERE user_id = :id")
                     ->execute([':id' => $id]);
        }
        
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
    
    public function getAllUsers() {
        $stmt = $this->db->query("
            SELECT u.id, u.username, u.email, u.is_active, u.created_at, u.last_login,
                   COUNT(up.id) as upload_count
            FROM users u
            LEFT JOIN uploads up ON up.user_id = u.id
            GROUP BY u.id
            ORDER BY u.created_at DESC
        ");
        return $stmt->fetchAll();
    }
    
    public function getUserById($id) {
        $stmt = $this->db->prepare("
            SELECT id, username, email, is_active, created_at, last_login
            FROM users
            WHERE id = :id
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getUserStats($userId) {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_uploads,
                SUM(file_count) as total_files,
                SUM(total_size) as total_size,
                SUM(download_count) as total_downloads
            FROM uploads
            WHERE user_id = :id
        ");
        $stmt->execute([':id' => $userId]);
        return $stmt->fetch();
    }
}

class ActivityLogger {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function log($actionType, $description, $userId = null, $uploadId = null) {
        $stmt = $this->db->prepare("
            INSERT INTO activity_log (action_type, user_id, upload_id, description, ip_address)
            VALUES (:type, :user_id, :upload_id, :desc, :ip)
        ");
        
        return $stmt->execute([
            ':type' => $actionType,
            ':user_id' => $userId,
            ':upload_id' => $uploadId,
            ':desc' => $description,
            ':ip' => getClientIP()
        ]);
    }
    
    public function getRecentActivity($limit = 50) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.username, up.upload_token
            FROM activity_log a
            LEFT JOIN users u ON u.id = a.user_id
            LEFT JOIN uploads up ON up.id = a.upload_id
            ORDER BY a.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getStats() {
        $stmt = $this->db->query("
            SELECT 
                (SELECT COUNT(*) FROM users WHERE is_active = 1) as active_users,
                (SELECT COUNT(*) FROM uploads WHERE expires_at > NOW()) as active_uploads,
                (SELECT COUNT(*) FROM files) as total_files,
                (SELECT SUM(total_size) FROM uploads) as total_storage,
                (SELECT SUM(download_count) FROM uploads) as total_downloads
        ");
        return $stmt->fetch();
    }
}