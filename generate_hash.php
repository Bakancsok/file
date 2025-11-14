<?php
$password = '123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Új jelszó hash generálása</h2>";
echo "Jelszó: <strong>$password</strong><br>";
echo "Hash: <code>$hash</code><br><br>";

echo "<h3>Másold ki és futtasd le ezt az SQL-t phpMyAdmin-ban:</h3>";
echo "<textarea rows='3' cols='100' onclick='this.select()'>";
echo "UPDATE users SET password_hash = '$hash' WHERE email = 'proba@proba.hu';";
echo "</textarea><br><br>";

// Ellenőrzés
if (password_verify($password, $hash)) {
    echo "✅ A generált hash HELYES a '$password' jelszóhoz!<br>";
} else {
    echo "❌ Valami hiba van!<br>";
}

// Ellenőrizzük a régi hasht is
$oldHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
echo "<br><h3>Régi hash ellenőrzése:</h3>";
echo "Régi hash: <code>$oldHash</code><br>";

if (password_verify($password, $oldHash)) {
    echo "✅ A régi hash is jó a '123' jelszóhoz!<br>";
} else {
    echo "❌ A régi hash NEM jó a '123' jelszóhoz!<br>";
    
    // Próbáljuk ki más jelszavakkal
    $testPasswords = ['password', '123456', 'admin', 'test'];
    echo "<br>Tesztelés más jelszavakkal:<br>";
    foreach ($testPasswords as $testPw) {
        if (password_verify($testPw, $oldHash)) {
            echo "✅ A régi hash a '<strong>$testPw</strong>' jelszóhoz tartozik!<br>";
        }
    }
}
?>