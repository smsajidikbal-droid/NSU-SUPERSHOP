<?php
$user = current_user();
$page = basename($_SERVER['SCRIPT_NAME']);
$activeTable = isset($activeTable) ? $activeTable : '';
$menu = [
    'Catalogue' => ['products' => 'Products', 'categories' => 'Categories', 'supplier' => 'Suppliers'],
    'Stock'     => ['batch' => 'Batches', 'inventory' => 'Inventory'],
    'Trade'     => ['sale' => 'Sales', 'sale_details' => 'Sale lines', 'purchase' => 'Purchases', 'purchase_details' => 'Purchase lines'],
];
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · NSU SUPER SHOP</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <a class="brand" href="index.php">NSU SUPER SHOP<small>Inventory &amp; Expiry</small></a>
        <nav>
            <a href="index.php" class="<?= $page === 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <?php if (can('create', 'sale')): ?>
                <a href="sale_new.php" class="<?= $page === 'sale_new.php' ? 'active' : '' ?>">+ New sale</a>
            <?php endif; ?>
            <?php foreach ($menu as $group => $items): ?>
                <?php $visible = array_filter(array_keys($items), function ($navKey) { return can('view', $navKey); }); ?>
                <?php if ($visible): ?>
                    <h4><?= e($group) ?></h4>
                    <?php foreach ($visible as $navKey): ?>
                        <a href="list.php?t=<?= e($navKey) ?>" class="<?= $activeTable === $navKey ? 'active' : '' ?>"><?= e($items[$navKey]) ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <h4>More</h4>
            <?php if (can('view', 'reports')): ?>
                <a href="reports.php" class="<?= $page === 'reports.php' ? 'active' : '' ?>">Reports</a>
            <?php endif; ?>
            <?php if (can('view', 'users')): ?>
                <a href="users.php" class="<?= $page === 'users.php' ? 'active' : '' ?>">Users</a>
            <?php endif; ?>
            <a href="password.php" class="<?= $page === 'password.php' ? 'active' : '' ?>">Change password</a>
        </nav>
    </aside>
    <div class="main">
        <header class="topbar">
            <h1><?= e($title) ?></h1>
            <div class="who">
                <span><?= e($user['full_name']) ?></span> <?= badge($user['role']) ?>
                <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn small">Log out</button></form>
            </div>
        </header>
        <main>
            <?php if (!empty($_SESSION['flash'])): ?>
                <?php foreach ($_SESSION['flash'] as $f): ?>
                    <div class="alert <?= e($f[0]) ?>"><?= e($f[1]) ?></div>
                <?php endforeach; unset($_SESSION['flash']); ?>
            <?php endif; ?>
            <?php if (!empty($error)): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
