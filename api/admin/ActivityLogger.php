<?php
// ActivityLogger.php - Működő verzió

class ActivityLogger {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function log($type, $message) {
        $ip = getClientIP();
        $stmt = $this->db->prepare("INSERT INTO activity_log (type, message, ip, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$type, $message, $ip]);
    }

    public function getRecentActivity($limit = 50) {
        $stmt = $this->db->prepare("SELECT * FROM activity_log ORDER BY id DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getStats() {
        $total_users = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $total_uploads = $this->db->query("SELECT COUNT(*) FROM uploads")->fetchColumn() ?: 0;
        $total_size = $this->db->query("SELECT COALESCE(SUM(size), 0) FROM uploads")->fetchColumn() ?: 0;

        return [
            'total_users' => (int)$total_users,
            'total_uploads' => (int)$total_uploads,
            'total_size' => (int)$total_size,
            'recent_logins' => 0 // opcionális
        ];
    }
}