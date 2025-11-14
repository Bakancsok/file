<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Adatbázis kapcsolat teszt</h2>";

// Az aktuális config értékek
$host = 'localhost';
$dbname = 'studio_dbuser'; // ← Biztos ez a helyes adatbázis név?
$user = 'studio_dbuser';
$pass = '123456';

echo "<p>Próbálkozás ezekkel az adatokkal:</p>";
echo "Host: $host<br>";
echo "DB Name: $dbname<br>";
echo "User: $user<br>";
echo "Pass: " . str_repeat('*', strlen($pass)) . "<br><br>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Sikeres kapcsolat!</p>";
    
    // Tábla ellenőrzés
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>Talállott táblák:</p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Settings tábla teszt
    if (in_array('settings', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM settings");
        $count = $stmt->fetchColumn();
        echo "<p>Settings tábla: $count sor található</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Kapcsolat hiba:</p>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}
?>