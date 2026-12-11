<?php

require __DIR__ . '/includes/bootstrap.php';
require_login();

function scalar($sql) { return run($sql)->fetchColumn(); }

$today = date('Y-m-d');
$soon  = "b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";

$cards = [
    ['Products', scalar("SELECT COUNT(*) FROM products"), 'list.php?t=products', ''],
    ['Units in stock', scalar("SELECT COALESCE(SUM(quantity_available),0) FROM inventory"), 'list.php?t=inventory', ''],
    ['Low / out of stock', scalar("SELECT COUNT(*) FROM vw_product_stock WHERE stock_status <> 'OK'"), 'list.php?t=products&status=attention', 'warn'],
    ['Expired batches in stock', scalar("SELECT COUNT(*) FROM expired_products_report"), 'list.php?t=inventory&expiry=expired&qty=in', 'bad'],
    ['Expiring in 30 days', scalar("SELECT COUNT(*) FROM batch b JOIN inventory i ON i.batch_id = b.batch_id WHERE i.quantity_available > 0 AND $soon"), 'list.php?t=inventory&expiry=month&qty=in', 'warn'],
    ["Today's sales", money(scalar("SELECT COALESCE(SUM(total_amount),0) FROM sale WHERE sale_date = CURDATE()")), "list.php?t=sale&from=$today&to=$today", ''],
];


if (can('view', 'reports')) {
    $cards[] = ['All-time sales', money(scalar("SELECT COALESCE(SUM(total_amount),0) FROM sale")), 'list.php?t=sale', ''];
    $cards[] = ['Stock value (at cost)', money(scalar("SELECT COALESCE(SUM(i.quantity_available * b.purchase_price),0) FROM inventory i JOIN batch b ON b.batch_id = i.batch_id")), 'reports.php?r=inventory', ''];
}

$expiring = run("SELECT p.product_name, b.batch_number, b.expiry_date, i.quantity_available
    FROM batch b JOIN products p ON p.product_id = b.product_id JOIN inventory i ON i.batch_id = b.batch_id
    WHERE i.quantity_available > 0 AND $soon ORDER BY b.expiry_date LIMIT 8")->fetchAll();

$expired = run("SELECT * FROM expired_products_report ORDER BY expiry_date LIMIT 8")->fetchAll();

$low = run("SELECT v.product_name, v.total_stock,
        COALESCE((SELECT SUM(i.quantity_available) FROM batch b JOIN inventory i ON i.batch_id = b.batch_id
            WHERE b.product_id = v.product_id AND (b.expiry_date IS NULL OR b.expiry_date >= CURDATE())), 0) AS sellable,
        v.reorder_level, v.stock_status
    FROM vw_product_stock v WHERE v.stock_status <> 'OK' ORDER BY v.total_stock LIMIT 8")->fetchAll();

$recent = run("SELECT sale_id, sale_date, total_amount FROM sale ORDER BY sale_date DESC, sale_id DESC LIMIT 6")->fetchAll();

$top = run("SELECT p.product_name, SUM(d.quantity_sold) AS units FROM sale_details d
    JOIN batch b ON b.batch_id = d.batch_id JOIN products p ON p.product_id = b.product_id
    GROUP BY p.product_id, p.product_name ORDER BY units DESC LIMIT 5")->fetchAll();

$tables = require __DIR__ . '/includes/tables.php';

$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="stats">
    <?php foreach ($cards as $c): ?>
        <a class="stat <?= e($c[3]) ?>" href="<?= e($c[2]) ?>"><span><?= e($c[0]) ?></span><strong><?= e($c[1]) ?></strong></a>
    <?php endforeach; ?>
</section>

<section class="grid">
    <div class="card">
        <h2>Expired — remove from shelves</h2>
        <?php data_table($expired, ['product_name' => ['Product', 'text'], 'batch_number' => ['Batch', 'text'], 'expiry_date' => ['Expired', 'date'], 'quantity_available' => ['Qty', 'int']], 'No expired stock.'); ?>
    </div>

    <div class="card">
        <h2>Expiring within 30 days</h2>
        <?php data_table($expiring, ['product_name' => ['Product', 'text'], 'batch_number' => ['Batch', 'text'], 'expiry_date' => ['Expires', 'date'], 'quantity_available' => ['Qty', 'int']], 'Nothing expiring soon.'); ?>
    </div>

    <div class="card">
        <h2>Needs restocking</h2>
        <?php data_table($low, ['product_name' => ['Product', 'text'], 'total_stock' => ['Stock', 'int'], 'sellable' => ['Not expired', 'int'], 'reorder_level' => ['Reorder at', 'int'], 'stock_status' => ['Status', 'badge']], 'All products are well stocked.'); ?>
    </div>

    <div class="card">
        <h2>Top sellers (units)</h2>
        <?php if (!$top): ?><p class="empty">No sales yet.</p><?php endif; ?>
        <?php $max = $top ? max(1, (int) $top[0]['units']) : 1; ?>
        <?php foreach ($top as $row): ?>
            <div class="bar">
                <span><?= e($row['product_name']) ?></span>
                <div><i style="width: <?= round($row['units'] / $max * 100) ?>%"></i></div>
                <b><?= (int) $row['units'] ?></b>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h2>Recent sales</h2>
        <?php data_table($recent, ['sale_id' => ['Sale', 'int'], 'sale_date' => ['Date', 'date'], 'total_amount' => ['Total', 'money']], 'No sales yet.'); ?>
    </div>

    <div class="card">
        <h2>All tables</h2>
        <ul class="table-links">
            <?php foreach ($tables as $key => $def): ?>
                <?php if (!can('view', $key)) continue; ?>
                <li><a href="list.php?t=<?= e($key) ?>"><?= e($def['label']) ?></a><b><?= (int) scalar("SELECT COUNT(*) FROM `$key`") ?></b></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
