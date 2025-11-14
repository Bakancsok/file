<?php
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ OPcache törölve!<br>";
} else {
    echo "⚠️ OPcache nincs engedélyezve<br>";
}

if (function_exists('apcu_clear_cache')) {
    apcu_clear_cache();
    echo "✅ APCu cache törölve!<br>";
}

echo "<br><a href='test_login.php'>Próbáld újra a login tesztet</a>";
?>
```

2. **VAGY egyszerűen nevezd át a `UserManager.php` fájlt átmenetileg:**
```
UserManager.php → UserManager_old.php