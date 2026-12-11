<?php
/** Creates the login table and the three default accounts on first use. */
function ensure_users_table()
{
    run("CREATE TABLE IF NOT EXISTS app_users (
            user_id       int(11) NOT NULL AUTO_INCREMENT,
            username      varchar(50) NOT NULL,
            full_name     varchar(100) NOT NULL,
            password_hash varchar(255) NOT NULL,
            role          enum('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
            PRIMARY KEY (user_id),
            UNIQUE KEY username (username)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    if ((int) run('SELECT COUNT(*) FROM app_users')->fetchColumn() === 0) {
        $defaults = [
            ['admin',   'System Administrator', 'Admin@123',   'admin'],
            ['manager', 'Store Manager',        'Manager@123', 'manager'],
            ['cashier', 'Front Cashier',        'Cashier@123', 'cashier'],
        ];
        foreach ($defaults as $u) {
            run('INSERT IGNORE INTO app_users (username, full_name, password_hash, role) VALUES (?,?,?,?)',
                [$u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3]]);
        }
    }
}

/** The logged-in user, re-read from the database so deleted users lose access at once. */
function current_user()
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $row = run('SELECT user_id, username, full_name, role FROM app_users WHERE user_id = ?',
                       [$_SESSION['user_id']])->fetch();
            $user = $row ?: null;
        }
    }
    return $user;
}

function require_login()
{
    if (!current_user()) {
        redirect('login.php');
    }
}

/**
 * Role rules. They mirror the GRANTs in Q15 of the SQL file:
 *   admin   : everything
 *   manager : reads everything, adds/edits stock-side tables, no sales entry, no delete
 *   cashier : reads product/stock tables, records sales, no edit, no delete
 */
function can($action, $resource)
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    if ($resource === 'users') {
        return false;
    }
    if ($user['role'] === 'manager') {
        $editable = ['products', 'categories', 'supplier', 'batch', 'inventory', 'purchase', 'purchase_details'];
        if ($action === 'view') {
            return true;
        }
        return ($action === 'create' || $action === 'update') && in_array($resource, $editable, true);
    }
    $readable = ['products', 'categories', 'batch', 'inventory', 'sale', 'sale_details'];
    if ($action === 'view') {
        return in_array($resource, $readable, true);
    }
    return $action === 'create' && ($resource === 'sale' || $resource === 'sale_details');
}

function require_can($action, $resource)
{
    require_login();
    if (!can($action, $resource)) {
        http_response_code(403);
        $title = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<div class="card"><p>Your role does not allow this action.</p>'
           . '<a class="btn" href="index.php">Back to dashboard</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}
