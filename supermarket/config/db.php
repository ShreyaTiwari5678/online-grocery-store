<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'supermart_db');

function getDB()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        catch (PDOException $e) {
            die("<div style='font-family:sans-serif;padding:20px;background:#fee;border:1px solid red;color:#c00;'>
                <h3>Database Connection Error</h3>
                <p>" . htmlspecialchars($e->getMessage()) . "</p>
                <p>Please ensure MySQL is running and the database <strong>" . DB_NAME . "</strong> exists.<br>
                Import <code>config/schema.sql</code> in phpMyAdmin.</p>
            </div>");
        }
    }
    return $pdo;
}
?>
