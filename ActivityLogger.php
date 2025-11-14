<?php
class ActivityLogger {
    private $db;
    private $userId = null;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->userId = $_SESSION['admin_authenticated'] ?? null ? 1 : null; // Admin = 1
    }

    public function log($action_type, $description, $upload_id = null) {
        try {
            $ip = getClientIP();
            $stmt = $this->db->prepare("
                INSERT INTO activity_log 
                (action_type, user_id, upload_id, description, ip_address) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$action_type, $this->userId, $upload_id, $description, $ip]);
        } catch (Exception $e) {
            error_log("Activity log hiba: " . $e->getMessage());
        }
    }

    public function getRecentActivity($limit = 50) {
        $stmt = $this->db->prepare("
            SELECT al.*, u.username 
            FROM activity_log al 
            LEFT JOIN users u ON al.user_id = u.id 
            ORDER BY al.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getStats() {
        $stats = [
            'total_uploads' => 0,
            'total_files' => 0,
            'total_size' => 0,
            'active_uploads' => 0,
            'expired_uploads' => 0,
            'total_downloads' => 0
        ];

        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM uploads");
            $stats['total_uploads'] = $stmt->fetchColumn();

            $stmt = $this->db->query("SELECT COUNT(*) FROM files");
            $stats['total_files'] = $stmt->fetchColumn();

            $stmt = $this->db->query("SELECT COALESCE(SUM(file_size), 0) FROM files");
            $stats['total_size'] = $stmt->fetchColumn();

            $stmt = $this->db->query("SELECT COUNT(*) FROM uploads WHERE expires_at > NOW()");
            $stats['active_uploads'] = $stmt->fetchColumn();

            $stmt = $this->db->query("SELECT COUNT(*) FROM uploads WHERE expires_at <= NOW()");
            $stats['expired_uploads'] = $stmt->fetchColumn();

            $stmt = $this->db->query("SELECT COALESCE(SUM(download_count), 0) FROM uploads");
            $stats['total_downloads'] = $stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Stats hiba: " . $e->getMessage());
        }

        return $stats;
    }
}
?>