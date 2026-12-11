<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    check_csrf();
    $_SESSION = [];
    session_destroy();
}
redirect('login.php');
