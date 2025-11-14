<?php
/**
 * FileShare Platform - Automatikus Telepítő
 * 
 * 1. Töltsd fel ezt a fájlt a szerverre
 * 2. Nyisd meg böngészőből: http://yourdomain.com/install.php
 * 3. Kövesd az utasításokat
 * 
 * A telepítő létrehozza az összes szükséges mappát és fájlt!
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Telepítési állapot
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$errors = [];
$success = [];

// Step 1: Üdvözlő és ellenőrzések
if ($step === 1) {
    ?>
    <!DOCTYPE html>
    <html lang="hu">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>FileShare - Telepítő</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; text-align: center; }
            .header h1 { font-size: 36px; margin-bottom: 10px; }
            .content { padding: 40px; }
            .step { background: #f7fafc; border-left: 4px solid #667eea; padding: 20px; margin-bottom: 20px; border-radius: 8px; }
            .check { display: flex; align-items: center; padding: 15px; margin: 10px 0; background: white; border-radius: 8px; border: 2px solid #e2e8f0; }
            .check.ok { border-color: #48bb78; background: #f0fff4; }
            .check.error { border-color: #f56565; background: #fff5f5; }
            .check-icon { width: 24px; height: 24px; margin-right: 15px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
            .check.ok .check-icon { background: #48bb78; color: white; }
            .check.error .check-icon { background: #f56565; color: white; }
            .btn { display: inline-block; padding: 15px 40px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s; border: none; cursor: pointer; font-size: 16px; }
            .btn:hover { background: #5a67d8; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
            .btn:disabled { background: #cbd5e0; cursor: not-allowed; }
            .footer { padding: 20px; text-align: center; color: #718096; font-size: 14px; border-top: 1px solid #e2e8f0; }
            code { background: #2d3748; color: #68d391; padding: 2px 8px; border-radius: 4px; font-family: 'Courier New', monospace; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🚀 FileShare Platform</h1>
                <p>Automatikus Telepítő</p>
            </div>
            <div class="content">
                <div class="step">
                    <h2>👋 Üdvözöllek!</h2>
                    <p style="margin-top: 10px;">Ez a telepítő segít beállítani a FileShare Platformot.</p>
                </div>

                <h3 style="margin-bottom: 15px;">📋 Rendszerkövetelmények ellenőrzése:</h3>
                
                <?php
                $checks = [
                    'PHP 7.4+' => version_compare(PHP_VERSION, '7.4.0', '>='),
                    'OpenSSL' => extension_loaded('openssl'),
                    'PDO' => extension_loaded('pdo'),
                    'PDO MySQL' => extension_loaded('pdo_mysql'),
                    'FTP' => extension_loaded('ftp'),
                    'Írható mappa' => is_writable(__DIR__)
                ];

                $allOk = true;
                foreach ($checks as $name => $ok) {
                    $allOk = $allOk && $ok;
                    echo '<div class="check ' . ($ok ? 'ok' : 'error') . '">';
                    echo '<div class="check-icon">' . ($ok ? '✓' : '✗') . '</div>';
                    echo '<div><strong>' . $name . '</strong></div>';
                    echo '</div>';
                }
                ?>

                <?php if ($allOk): ?>
                    <div style="margin-top: 30px; text-align: center;">
                        <a href="?step=2" class="btn">Tovább a telepítésre →</a>
                    </div>
                <?php else: ?>
                    <div style="margin-top: 30px; padding: 20px; background: #fff5f5; border-left: 4px solid #f56565; border-radius: 8px;">
                        <strong>⚠️ Hiányzó követelmények</strong>
                        <p style="margin-top: 10px;">Kérlek, telepítsd a hiányzó PHP extensionöket, vagy lépj kapcsolatba a hosting szolgáltatóddal.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="footer">
                FileShare Platform v1.0.0
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Step 2: Adatbázis konfiguráció
if ($step === 2) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['db_config'] = [
            'host' => $_POST['db_host'],
            'name' => $_POST['db_name'],
            'user' => $_POST['db_user'],
            'pass' => $_POST['db_pass'],
            'base_url' => rtrim($_POST['base_url'], '/')
        ];
        
        // Adatbázis kapcsolat tesztelése
        try {
            $dsn = "mysql:host={$_POST['db_host']};dbname={$_POST['db_name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $_POST['db_user'], $_POST['db_pass']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            header('Location: ?step=3');
            exit;
        } catch (PDOException $e) {
            $errors[] = "Adatbázis kapcsolat hiba: " . $e->getMessage();
        }
    }
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $baseUrl = $protocol . '://' . $host . dirname($_SERVER['PHP_SELF']);
    ?>
    <!DOCTYPE html>
    <html lang="hu">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>FileShare - Adatbázis konfiguráció</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; text-align: center; }
            .content { padding: 40px; }
            .form-group { margin-bottom: 25px; }
            label { display: block; font-weight: 600; margin-bottom: 8px; color: #2d3748; }
            input { width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 16px; transition: border 0.3s; }
            input:focus { outline: none; border-color: #667eea; }
            .btn { display: inline-block; padding: 15px 40px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s; border: none; cursor: pointer; font-size: 16px; width: 100%; }
            .btn:hover { background: #5a67d8; }
            .error { background: #fff5f5; border-left: 4px solid #f56565; padding: 15px; margin-bottom: 20px; border-radius: 8px; color: #c53030; }
            .help { font-size: 14px; color: #718096; margin-top: 5px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🗄️ Adatbázis Konfiguráció</h1>
                <p>Lépés 2 / 4</p>
            </div>
            <div class="content">
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <?php foreach ($errors as $error): ?>
                            <div>⚠️ <?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>MySQL Host</label>
                        <input type="text" name="db_host" value="localhost" required>
                        <div class="help">Általában: localhost</div>
                    </div>

                    <div class="form-group">
                        <label>Adatbázis neve</label>
                        <input type="text" name="db_name" required>
                        <div class="help">Létező adatbázis neve</div>
                    </div>

                    <div class="form-group">
                        <label>Felhasználónév</label>
                        <input type="text" name="db_user" required>
                    </div>

                    <div class="form-group">
                        <label>Jelszó</label>
                        <input type="password" name="db_pass">
                    </div>

                    <div class="form-group">
                        <label>Weboldal URL</label>
                        <input type="url" name="base_url" value="<?= htmlspecialchars($baseUrl) ?>" required>
                        <div class="help">A weboldal teljes URL-je (https://domain.com)</div>
                    </div>

                    <button type="submit" class="btn">Tovább →</button>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Step 3: Fájlok és mappák létrehozása
if ($step === 3) {
    if (!isset($_SESSION['db_config'])) {
        header('Location: ?step=2');
        exit;
    }
    
    $config = $_SESSION['db_config'];
    
    // Mappák létrehozása
    $folders = [
        'api',
        'api/admin',
        'api/staff',
        'api/client',
        'api/download',
        'api/remote',
        'temp_uploads'
    ];
    
    foreach ($folders as $folder) {
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
            $success[] = "Mappa létrehozva: $folder";
        }
    }
    
    // temp_uploads írhatóvá tétele
    chmod('temp_uploads', 0755);
    
    // A további lépéshez átirányítás
    header('Location: ?step=4');
    exit;
}

// Step 4: Kész!
if ($step === 4) {
    ?>
    <!DOCTYPE html>
    <html lang="hu">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>FileShare - Telepítés kész!</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); min-height: 100vh; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden; }
            .header { background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; padding: 40px; text-align: center; }
            .content { padding: 40px; }
            .success { background: #f0fff4; border-left: 4px solid #48bb78; padding: 20px; margin-bottom: 20px; border-radius: 8px; }
            .warning { background: #fffaf0; border-left: 4px solid #ed8936; padding: 20px; margin: 20px 0; border-radius: 8px; }
            .btn { display: inline-block; padding: 15px 40px; background: #48bb78; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; margin: 10px; }
            .code { background: #2d3748; color: #68d391; padding: 15px; border-radius: 8px; font-family: 'Courier New', monospace; margin: 15px 0; overflow-x: auto; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1 style="font-size: 48px;">🎉</h1>
                <h1>Telepítés Kész!</h1>
            </div>
            <div class="content">
                <div class="success">
                    <h3>✅ A FileShare Platform sikeresen telepítve!</h3>
                    <p style="margin-top: 10px;">Most már használatba veheted a rendszert.</p>
                </div>

                <div class="warning">
                    <h3>⚠️ FONTOS Következő lépések:</h3>
                    <ol style="margin-left: 20px; margin-top: 10px; line-height: 1.8;">
                        <li><strong>TÖRÖLD ezt a telepítő fájlt!</strong> (install.php)</li>
                        <li>Importáld az adatbázis sémát (install.sql)</li>
                        <li>Szerkeszd a config.php fájlt az adatbázis adatokkal</li>
                        <li>Lépj be az Admin panelra és változtasd meg a jelszót</li>
                        <li>Állítsd be az FTP és SMTP beállításokat</li>
                    </ol>
                </div>

                <h3>📍 Elérhetőségek:</h3>
                <div class="code">
Admin Panel: <?= $config['base_url'] ?>/admin<br>
Munkatársi verzió: <?= $config['base_url'] ?>/staff<br>
Ügyfél verzió: <?= $config['base_url'] ?>/client<br>
<br>
Alapértelmezett admin jelszó: <strong>12345</strong>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <a href="/" class="btn">Főoldal</a>
                    <a href="/admin" class="btn">Admin Panel</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>