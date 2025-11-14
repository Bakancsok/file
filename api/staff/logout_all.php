<?php
session_start();
session_unset();
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');

echo "✅ Minden session törölve!<br>";
echo "<a href='staff/login.html'>Próbáld újra a staff belépést</a>";
?>