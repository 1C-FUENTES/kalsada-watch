<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/config/database.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $statement = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $statement->execute(['username' => $username]);
    $user = $statement->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_name'] = $user['fullname'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kalsada Watch - Login</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: Segoe UI, sans-serif; background: #eef3f8; color: #172b4d; }
    .login-card { width: min(420px, calc(100% - 32px)); background: white; border: 1px solid #dbe3ec; border-radius: 8px; padding: 32px; box-shadow: 0 14px 36px rgba(15,23,42,.12); }
    .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
    .brand-icon { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 6px; background: #2563eb; color: white; }
    h1 { margin: 0; font-size: 1.25rem; }
    .subtitle { margin: 4px 0 0; color: #64748b; font-size: .85rem; }
    label { display: block; margin: 14px 0 6px; font-size: .82rem; font-weight: 700; }
    input { width: 100%; height: 44px; border: 1px solid #dbe3ec; border-radius: 6px; padding: 0 12px; font: inherit; }
    input:focus { outline: 2px solid #bfdbfe; border-color: #2563eb; }
    button { width: 100%; height: 46px; margin-top: 18px; border: 0; border-radius: 6px; background: #2563eb; color: white; font: 700 0.9rem Segoe UI, sans-serif; cursor: pointer; }
    .error { margin: 12px 0 0; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 10px; font-size: .82rem; }
  </style>
</head>
<body>
  <main class="login-card">
    <div class="brand">
      <div class="brand-icon"><i class="fa-solid fa-road"></i></div>
      <div><h1>Kalsada Watch</h1><p class="subtitle">Barangay Administrator Login</p></div>
    </div>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
      <label for="username">Username</label>
      <input id="username" name="username" autocomplete="username" required>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button type="submit"><i class="fa-solid fa-right-to-bracket"></i> Sign In</button>
    </form>
  </main>
</body>
</html>
