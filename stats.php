// ==================================================
// api/admin/stats.php
// ==================================================
/*
<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../UserManager.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_authenticated'])) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$logger = new ActivityLogger();
$stats = $logger->getStats();

jsonResponse($stats);
?>
*/