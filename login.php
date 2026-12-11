<?php
require __DIR__ . '/includes/bootstrap.php';

try {
    db()->query('SELECT 1 FROM products LIMIT 1');
} catch (PDOException $ex) {
    $code = isset($ex->errorInfo[1]) ? (int) $ex->errorInfo[1] : (int) $ex->getCode();
    if ($code === 1049 || $code === 1146) {
        redirect('setup.php');
    }
    throw $ex;
}
ensure_users_table();

if (current_user()) {
    redirect('index.php');
}

$error = '';
$username = '';
if (is_post()) {
    try {
        check_csrf();
        $username = input($_POST, 'username');
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $row = run('SELECT user_id, password_hash FROM app_users WHERE username = ?', [$username])->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['user_id'];
            unset($_SESSION['csrf']);
            redirect('index.php');
        }
        sleep(1);
        $error = 'Wrong username or password.';
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    }
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · NSU SUPER SHOP</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth">
    <form class="card" method="post">
        <h1>NSU SUPER SHOP</h1>
        <p class="muted">Supermarket Inventory &amp; Expiry Management</p>
        <?php if (!empty($_SESSION['flash'])): foreach ($_SESSION['flash'] as $f): ?>
            <div class="alert <?= e($f[0]) ?>"><?= e($f[1]) ?></div>
        <?php endforeach; unset($_SESSION['flash']); endif; ?>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label>Username <input name="username" value="<?= e($username) ?>" required autofocus autocomplete="username"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn primary">Log in</button>
    </form>
</div>
</body>
</html>
