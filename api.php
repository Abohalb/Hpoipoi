<?php
// api.php - Simple REST API for the IPTV panel (same as before)
header('Content-Type: application/json; charset=utf-8');
$config = require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$token = isset($_GET['token']) ? $_GET['token'] : (isset($_SERVER['HTTP_X_API_TOKEN']) ? $_SERVER['HTTP_X_API_TOKEN'] : null);
if (!$token || $token !== $config['API_TOKEN']) {
    http_response_code(401);
    echo json_encode(array('error' => 'Unauthorized - invalid API token'));
    exit;
}

try {
    $db = new PDO('sqlite:' . $config['DB_FILE']);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('error' => 'DB error: ' . $e->getMessage()));
    exit;
}

function json_input() {
    $data = file_get_contents('php://input');
    $obj = json_decode($data, true);
    return is_array($obj) ? $obj : array();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'create' && $method === 'POST') {
    $in = json_input();
    $username = isset($in['username']) && $in['username'] ? $in['username'] : 'u' . bin2hex(random_bytes(3));
    $password = isset($in['password']) && $in['password'] ? $in['password'] : bin2hex(random_bytes(6));
    $days = isset($in['days']) ? intval($in['days']) : 30;
    $expire = time() + $days * 24 * 3600;
    $now = time();

    $host_template = rtrim($config['XTREAM_HOST'], '/');
    $host = $host_template;
    $xtream = $host . '/get.php?username=' . rawurlencode($username) . '&password=' . rawurlencode($password) . '&type=m3u_plus';

    $m3u_file = 'playlist_' . $username . '.m3u';
    $m3u_content = "#EXTM3U\n#Generated: " . gmdate('c') . "\n#EXTINF:-1,Sample Channel\n" . $xtream . "\n";
    if ($config['SAVE_M3U']) file_put_contents(__DIR__ . '/' . $m3u_file, $m3u_content);

    $stmt = $db->prepare('INSERT INTO users (username, password, expire, m3u_file, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($username, $password, $expire, $m3u_file, $now, $now));
    $id = $db->lastInsertId();
    echo json_encode(array('success'=>true, 'id'=>$id, 'username'=>$username, 'password'=>$password, 'expire'=>date('c', $expire), 'xtream'=>$xtream, 'm3u_file'=>$m3u_file));
    exit;
}

if ($action === 'delete' && $method === 'POST') {
    $in = json_input();
    if (!isset($in['username'])) { http_response_code(400); echo json_encode(array('error'=>'username required')); exit; }
    $username = $in['username'];
    $stmt = $db->prepare('SELECT m3u_file FROM users WHERE username=?');
    $stmt->execute(array($username)); $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo json_encode(array('error'=>'not found')); exit; }
    if (!empty($row['m3u_file']) && file_exists(__DIR__ . '/' . $row['m3u_file'])) @unlink(__DIR__ . '/' . $row['m3u_file']);
    $stmt = $db->prepare('DELETE FROM users WHERE username=?');
    $stmt->execute(array($username));
    echo json_encode(array('success'=>true));
    exit;
}

if ($action === 'renew' && $method === 'POST') {
    $in = json_input();
    if (!isset($in['username']) || !isset($in['days'])) { http_response_code(400); echo json_encode(array('error'=>'username and days required')); exit; }
    $username = $in['username']; $days = intval($in['days']);
    $stmt = $db->prepare('SELECT expire FROM users WHERE username=?'); $stmt->execute(array($username)); $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo json_encode(array('error'=>'not found')); exit; }
    $new_expire = max(time(), intval($row['expire'])) + $days*24*3600;
    $stmt = $db->prepare('UPDATE users SET expire=?, updated_at=? WHERE username=?'); $stmt->execute(array($new_expire, time(), $username));
    echo json_encode(array('success'=>true, 'expire'=>date('c',$new_expire)));
    exit;
}

if ($action === 'list' && $method === 'GET') {
    $stmt = $db->query('SELECT id, username, password, expire, m3u_file, created_at FROM users ORDER BY id DESC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $r['expire_human'] = date('Y-m-d H:i:s', $r['expire']); }
    echo json_encode(array('users'=>$rows));
    exit;
}

if ($action === 'get' && $method === 'GET' && isset($_GET['username'])) {
    $username = $_GET['username'];
    $stmt = $db->prepare('SELECT id, username, password, expire, m3u_file FROM users WHERE username=?');
    $stmt->execute(array($username)); $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$r) { http_response_code(404); echo json_encode(array('error'=>'not found')); exit; }
    $r['expire_human'] = date('Y-m-d H:i:s', $r['expire']);
    echo json_encode($r);
    exit;
}

http_response_code(400);
echo json_encode(array('error'=>'invalid action'));
exit;
?>
