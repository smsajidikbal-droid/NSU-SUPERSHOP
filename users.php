<?php

require __DIR__ . '/includes/bootstrap.php';
require_can('view', 'users');

$roles = [['admin', 'admin'], ['manager', 'manager'], ['cashier', 'cashier']];
$me = (int) current_user()['user_id'];
$id = (int) input($_GET, 'id');
$edit = $id ? run('SELECT user_id, username, full_name, role FROM app_users WHERE user_id = ?', [$id])->fetch() : null;
if (!$edit) {
    $id = 0;
}
$error = '';
$form = $edit ?: ['username' => '', 'full_name' => '', 'role' => 'cashier'];

if (is_post()) {
    try {
        check_csrf();
        $deleteId = (int) input($_POST, 'delete');
        if ($deleteId) {
            if ($deleteId === $me) {
                throw new AppError('You cannot delete your own account.');
            }
            run('DELETE FROM app_users WHERE user_id = ?', [$deleteId]);
            flash('User deleted.');
            redirect('users.php');
        }

        $form = ['username' => input($_POST, 'username'), 'full_name' => input($_POST, 'full_name'), 'role' => input($_POST, 'role')];
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $form['username'])) {
            throw new AppError('Username: 3-50 letters, numbers, dot or underscore.');
        }
        if ($form['full_name'] === '' || strlen($form['full_name']) > 100) {
            throw new AppError('Full name is required (up to 100 characters).');
        }
        if (!in_array($form['role'], ['admin', 'manager', 'cashier'], true)) {
            throw new AppError('Choose a role.');
        }
        if ((!$id || $password !== '') && strlen($password) < 8) {
            throw new AppError('Password must be at least 8 characters.');
        }
        if ($id === $me && $form['role'] !== 'admin') {
            throw new AppError('You cannot remove your own admin role.');
        }

        if ($id) {
            run('UPDATE app_users SET username=?, full_name=?, role=? WHERE user_id=?',
                [$form['username'], $form['full_name'], $form['role'], $id]);
            if ($password !== '') {
                run('UPDATE app_users SET password_hash=? WHERE user_id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        } else {
            run('INSERT INTO app_users (username, full_name, password_hash, role) VALUES (?,?,?,?)',
                [$form['username'], $form['full_name'], password_hash($password, PASSWORD_DEFAULT), $form['role']]);
        }
        flash($id ? 'User updated.' : 'User added.');
        redirect('users.php');
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log((string) $ex);
        $error = friendly_error($ex);
    }
}

$q = input($_GET, 'q');
$like = '%' . addcslashes($q, '%_\\') . '%';
$users = run('SELECT user_id, username, full_name, role FROM app_users WHERE username LIKE ? OR full_name LIKE ? ORDER BY user_id',
             [$like, $like])->fetchAll();

$title = 'Users';
require __DIR__ . '/includes/header.php';
?>
<form class="card form" method="post">
    <h2><?= $id ? 'Edit user' : 'Add user' ?></h2>
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($form['username']) ?>" maxlength="50" required></label>
    <label>Full name <input name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required></label>
    <label>Role <select name="role"><?= options($roles, $form['role']) ?></select></label>
    <label>Password <?= $id ? '<span class="muted">(leave empty to keep)</span>' : '' ?>
        <input type="password" name="password" autocomplete="new-password"></label>
    <div class="buttons">
        <button class="btn primary">Save</button>
        <?php if ($id): ?><a class="btn" href="users.php">Cancel</a><?php endif; ?>
    </div>
</form>

<div class="card">
    <form class="filters" method="get">
        <label>Search <input type="search" name="q" value="<?= e($q) ?>"></label>
        <button class="btn primary">Apply</button>
        <a class="btn" href="users.php">Reset</a>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Username</th><th>Full name</th><th>Role</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td><td><?= badge($u['role']) ?></td>
                <td class="actions">
                    <a class="btn small" href="users.php?id=<?= (int) $u['user_id'] ?>">Edit</a>
                    <?php if ((int) $u['user_id'] !== $me): ?>
                        <details>
                            <summary class="btn small danger">Delete</summary>
                            <form method="post" action="users.php">
                                <?= csrf_field() ?>
                                <button class="btn small danger" name="delete" value="<?= (int) $u['user_id'] ?>">Confirm delete</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php require __DIR__ . '/includes/footer.php';
