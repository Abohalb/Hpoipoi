<?php
// init_db.php - run once to create the SQLite DB
$config = require __DIR__ . '/config.php';
$dbfile = $config['DB_FILE'];
if (file_exists($dbfile)) {
    echo "DB already exists at $dbfile\n";
    exit;
}
try {
    $db = new PDO('sqlite:' . $dbfile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE,
        password TEXT,
        expire INTEGER,
        m3u_file TEXT,
        created_at INTEGER,
        updated_at INTEGER
    );");
    echo "DB created at $dbfile\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
