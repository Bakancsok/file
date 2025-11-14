<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// FileShare Platform - Konfiguráció
// Telepítés után töltsd ki az adatbázis adatokat!

// Adatbázis konfiguráció - VÁLTOZTASD MEG EZEKET!
define('DB_HOST', 'localhost');
define('DB_NAME', 'studio_dbuser');  // ← IDE a valódi adatbázis nevet!
define('DB_USER', 'studio_dbuser');  // ← IDE a valódi MySQL usert!
define('DB_PASS', '123456');  // ← IDE a valódi MySQL jelszót!
define('DB_CHARSET', 'utf8mb4');

// Alkalmazás beállítások - VÁLTOZTASD MEG!
define('BASE_URL', 'http://www.tunderstudio.hu');
define('UPLOAD_TEMP_DIR', __DIR__ . '/temp_uploads/');
define('SESSION_LIFETIME', 3600); // 1 óra

// Biztonsági
define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 perc

// Debug mód (éles környezetben kapcsold ki!)
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Adatbázis kapcsolat osztály
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // TILTSUK A KLÓNOZÁST
    private function __clone() {}
    public function __wakeup() {}
}

// Session indítás
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF védelem
function generateCsrfToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCsrfToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Segéd függvények
function getClientIP() {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return substr($filename, 0, 255);
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Temp upload mappa létrehozása
if (!file_exists(UPLOAD_TEMP_DIR)) {
    mkdir(UPLOAD_TEMP_DIR, 0755, true);
}