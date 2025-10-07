<?php
// admin.php - upgraded admin UI (dashboard + management + settings)
$config = require __DIR__ . '/config.php';
session_start();

// auth
if (!isset($_SESSION['authed'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_pass'])) {
        if (hash_equals($config['ADMIN_PASS'], $_POST['admin_pass'])) {
            $_SESSION['authed'] = true;
            header('Location: admin.php');
            exit;
        } else $err = 'كلمة المرور خاطئة';
    }
    ?>
    <!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>دخول - لوحة IPTV</title></head><body style="font-family:Tahoma;padding:30px;text-align:center;">
    <h2>تسجيل الدخول إلى لوحة IPTV</h2>
    <?php if (!empty($err)) echo '<p style="color:red;">'.htmlspecialchars($err).'</p>'; ?>
    <form method="post"><input type="password" name="admin_pass" placeholder="كلمة المرور"><button type="submit">دخول</button></form>
    <p style="color:#666;margin-top:12px">ادخل كلمة المرور الإدارية لتظهر لك لوحة التحكم المتقدمة.</p>
    </body></html>
    <?php exit;
}

// DB
try {
    $db = new PDO('sqlite:' . $config['DB_FILE']);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('DB error: ' . $e->getMessage());
}

// handle settings save
if (isset($_POST['save_settings'])) {
    $new_admin = $_POST['admin_pass_new'] ?: $config['ADMIN_PASS'];
    $new_token = $_POST['api_token_new'] ?: $config['API_TOKEN'];
    $new_host = $_POST['xtream_host_new'] ?: $config['XTREAM_HOST'];
    // rewrite config.php
    $tpl = "<?php
return array(
    'ADMIN_PASS' => '%s',
    'API_TOKEN' => '%s',
    'DB_FILE' => __DIR__ . '/data.sqlite',
    'DYNU_API_KEY' => '%s',
    'DYNU_DOMAIN' => '%s',
    'XTREAM_HOST' => '%s',
    'SAVE_M3U' => %s
);
?>";
    $save = sprintf($tpl, addslashes($new_admin), addslashes($new_token), addslashes($_POST['dynu_api'] ?? ''), addslashes($_POST['dynu_domain'] ?? ''), addslashes($new_host), $config['SAVE_M3U'] ? 'true' : 'false');
    file_put_contents(__DIR__ . '/config.php', $save);
    header('Location: admin.php');
    exit;
}

// handle create/edit/delete via internal calls to api.php
$api_base = __DIR__ . '/api.php?token=' . urlencode($config['API_TOKEN']);

// Create user
if (isset($_POST['create_user'])) {
    $days = intval($_POST['days'] ?? 30);
    $payload = json_encode(array('days'=>$days));
    $ch = curl_init($api_base . '&action=create');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    $res = curl_exec($ch); curl_close($ch);
    $_SESSION['last_api'] = $res;
    header('Location: admin.php'); exit;
}

// Delete user
if (isset($_POST['delete_user'])) {
    $username = $_POST['username'];
    $payload = json_encode(array('username'=>$username));
    $ch = curl_init($api_base . '&action=delete');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    $res = curl_exec($ch); curl_close($ch);
    $_SESSION['last_api'] = $res;
    header('Location: admin.php'); exit;
}

// Renew user
if (isset($_POST['renew_user'])) {
    $username = $_POST['username'];
    $days = intval($_POST['days']);
    $payload = json_encode(array('username'=>$username,'days'=>$days));
    $ch = curl_init($api_base . '&action=renew');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    $res = curl_exec($ch); curl_close($ch);
    $_SESSION['last_api'] = $res;
    header('Location: admin.php'); exit;
}

// fetch users
$stmt = $db->query('SELECT id, username, password, expire, m3u_file, created_at FROM users ORDER BY id DESC');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// stats
$total = count($users);
$now = time();
$expired = 0;
$soon = 0;
foreach ($users as $u) {
    if ($u['expire'] <= $now) $expired++;
    elseif ($u['expire'] <= $now + 3*24*3600) $soon++;
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>لوحة التحكم - IPTV</title>
<style>
body{font-family:Tahoma;background:#f3f6f9;padding:18px}
.container{max-width:1100px;margin:0 auto}
.card{background:#fff;padding:14px;border-radius:8px;box-shadow:0 4px 18px rgba(0,0,0,0.06);margin-bottom:12px}
.table{width:100%;border-collapse:collapse}
.table th,.table td{padding:8px;border-bottom:1px solid #eee;text-align:left}
.badge{display:inline-block;padding:6px 8px;border-radius:6px}
.green{background:#e6f9ec;color:#0b6b2a}
.yellow{background:#fff8e1;color:#a67c00}
.red{background:#ffecec;color:#a00}
.actions form{display:inline}
</style>
</head><body>
<div class="container">
  <h1 style="text-align:center">لوحة تحكم IPTV</h1>

  <div class="card">
    <strong>الإحصائيات:</strong>
    <div style="margin-top:8px">
      <span class="badge"><?php echo $total; ?> إجمالي المستخدمين</span>
      <span class="badge green"><?php echo ($total-$expired-$soon); ?> نشط</span>
      <span class="badge yellow"><?php echo $soon; ?> قرب الانتهاء (≤3 أيام)</span>
      <span class="badge red"><?php echo $expired; ?> منتهي</span>
    </div>
  </div>

  <div class="card">
    <h3>إنشاء مستخدم جديد</h3>
    <form method="post">
      <label>مدة (أيام): <input type="number" name="days" value="30" min="1" style="width:90px"></label>
      <button name="create_user" type="submit">إنشاء</button>
    </form>
    <?php if (!empty($_SESSION['last_api'])): ?>
      <pre><?php echo htmlspecialchars($_SESSION['last_api']); unset($_SESSION['last_api']); ?></pre>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>المستخدمون</h3>
    <table class="table">
      <thead><tr><th>User</th><th>Pass</th><th>Expire</th><th>M3U</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): 
        $status_class = 'green'; $label='نشط';
        if ($u['expire'] <= $now) { $status_class='red'; $label='منتهي'; }
        elseif ($u['expire'] <= $now + 3*24*3600) { $status_class='yellow'; $label='قريب الانتهاء'; }
      ?>
      <tr>
        <td><?php echo htmlspecialchars($u['username']); ?></td>
        <td><?php echo htmlspecialchars($u['password']); ?></td>
        <td><span class="<?php echo $status_class; ?>"><?php echo date('Y-m-d H:i:s',$u['expire']); ?></span></td>
        <td><?php if ($u['m3u_file']) echo '<a href="'.htmlspecialchars($u['m3u_file']).'">'.htmlspecialchars($u['m3u_file']).'</a>'; ?></td>
        <td class="actions">
          <form method="post" style="display:inline"><input type="hidden" name="username" value="<?php echo htmlspecialchars($u['username']); ?>"><button name="delete_user" onclick="return confirm('حذف؟')">حذف</button></form>
          <form method="post" style="display:inline"><input type="hidden" name="username" value="<?php echo htmlspecialchars($u['username']); ?>"><input type="number" name="days" value="365" style="width:80px"><button name="renew_user">تجديد</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>إعدادات سريعة</h3>
    <form method="post">
      <label>كلمة مرور إدارية جديدة: <input type="text" name="admin_pass_new" placeholder="اترك فارغاً إن لم تغير"></label><br><br>
      <label>API Token للتطبيق: <input type="text" name="api_token_new" placeholder="اترك فارغاً إن لم تغير"></label><br><br>
      <label>XTREAM_HOST (مثال: http://2b2.xyz:8080): <input type="text" name="xtream_host_new" value="<?php echo htmlspecialchars($config['XTREAM_HOST']); ?>" style="width:380px"></label><br><br>
      <label>Dynu API: <input type="text" name="dynu_api" value="<?php echo htmlspecialchars($config['DYNU_API_KEY']); ?>"></label>
      <label>Dynu Domain: <input type="text" name="dynu_domain" value="<?php echo htmlspecialchars($config['DYNU_DOMAIN']); ?>"></label><br><br>
      <button name="save_settings" type="submit">حفظ الإعدادات</button>
    </form>
    <p style="font-size:13px;color:#666;margin-top:8px">ملاحظة: حفظ الإعدادات سيعيد كتابة ملف config.php (يجب أن يكون الملف قابل للكتابة).</p>
  </div>

  <div class="card">
    <h4>تعليمات سريعة</h4>
    <ul>
      <li>API للتطبيق: <code><?php echo htmlspecialchars((isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http') . '://' . $_SERVER['HTTP_HOST'] . '/api.php?token=' . $config['API_TOKEN']); ?></code></li>
      <li>استخدم هذه الروابط في التطبيق لإنشاء/قائمة/حذف المستخدمين.</li>
    </ul>
  </div>

</div>
</body></html>
