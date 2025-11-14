<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/UserManager.php';

echo "<h2>Manuális Login Teszt - Session Cookie-val</h2>";

$testData = [
    'username' => 'proba@proba.hu',
    'password' => '123'
];

$apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/api/staff/login.php';
echo "API URL: $apiUrl<br><br>";

// Session cookie lekérése
$sessionName = session_name();
$sessionId = session_id();
$cookieHeader = "$sessionName=$sessionId";

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Cookie: ' . $cookieHeader,
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
]);
curl_setopt($ch, CURLOPT_COOKIE, $cookieHeader);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Status: $httpCode<br>";
if ($error) {
    echo "cURL Error: $error<br>";
}
echo "Response: <pre>" . htmlspecialchars($response) . "</pre>";

// Próbáljuk közvetlenül is
echo "<hr><h3>Közvetlen file_get_contents teszt:</h3>";

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode($testData)
    ]
]);

$result = @file_get_contents($apiUrl, false, $context);
echo "Result: <pre>" . htmlspecialchars($result) . "</pre>";
?>