<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$error = '';
if (is_post()) {
    try {
        check_csrf();
        $get = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; };
        $uid = current_user()['user_id'];
        $hash = run('SELECT password_hash FROM app_users WHERE user_id = ?', [$uid])->fetchColumn();
        if (!password_verify($get('current'), $hash)) {
            throw new AppError('Current password is wrong.');
        }
        if (strlen($get('new')) < 8) {
            throw new AppError('New password must be at least 8 characters.');
        }
        if ($get('new') !== $get('confirm')) {
            throw new AppError('The two new passwords do not match.');
        }
        run('UPDATE app_users SET password_hash = ? WHERE user_id = ?', [password_hash($get('new'), PASSWORD_DEFAULT), $uid]);
        flash('Password changed.');
        redirect('password.php');
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    }
}

$title = 'Change password';
require __DIR__ . '/includes/header.php';
?>
<form class="card form" method="post">
    <?= csrf_field() ?>
    <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
    <label>New password <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
    <label>Repeat new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
    <div class="buttons"><button class="btn primary">Update password</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php';
