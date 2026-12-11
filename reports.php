<?php

require __DIR__ . '/includes/bootstrap.php';
require_can('view', 'reports');

$reports = [
    'sales'     => 'Sales (Q10)',
    'purchases' => 'Purchases (Q10)',
    'expired'   => 'Expired stock (Q10)',
    'inventory' => 'Current inventory (Q10)',
    'expiring'  => 'Expiring batches (Q12)',
    'units'     => 'Units sold (Q13)',
    'restock'   => 'Restocking (Q8, Q11)',
    'suppliers' => 'Supplier performance (Q6)',
    'unsold'    => 'Unsold 90 days (Q9)',
];
$r = input($_GET, 'r');
if (!isset($reports[$r])) {
    $r = 'sales';
}

$from = is_date(input($_GET, 'from')) ? input($_GET, 'from') : date('Y-m-d', strtotime('-90 days'));
$to = is_date(input($_GET, 'to')) ? input($_GET, 'to') : date('Y-m-d');
$days = input($_GET, 'days');
$days = preg_match('/^\d{1,4}$/', $days) ? (int) $days : 30;

$sections = []; 

switch ($r) {
    case 'sales':
        $rows = run('SELECT * FROM sales_report WHERE sale_date BETWEEN ? AND ? ORDER BY sale_date DESC, sale_id DESC', [$from, $to])->fetchAll();
        $sections[] = ['Total: ' . money(array_sum(array_column($rows, 'total_sales_amount'))), $rows,
            ['sale_id' => ['Sale', 'int'], 'sale_date' => ['Date', 'date'], 'total_items_sold' => ['Units', 'int'], 'total_sales_amount' => ['Amount', 'money']]];
        break;
    case 'purchases':
        $rows = run('SELECT * FROM purchase_report WHERE purchase_date BETWEEN ? AND ? ORDER BY purchase_date DESC, purchase_id DESC', [$from, $to])->fetchAll();
        $sections[] = ['Total: ' . money(array_sum(array_column($rows, 'total_purchase_cost'))), $rows,
            ['purchase_id' => ['Purchase', 'int'], 'supplier_name' => ['Supplier', 'text'], 'purchase_date' => ['Date', 'date'],
             'total_quantity' => ['Units', 'int'], 'total_purchase_cost' => ['Cost', 'money']]];
        break;
    case 'expired':
        $sections[] = ['Expired batches that still have stock', run('SELECT * FROM expired_products_report ORDER BY expiry_date')->fetchAll(),
            ['product_name' => ['Product', 'text'], 'batch_number' => ['Batch', 'text'], 'expiry_date' => ['Expired', 'date'], 'quantity_available' => ['Qty', 'int']]];
        break;
    case 'inventory':
        $sections[] = ['Stock per product', run('SELECT * FROM current_inventory_report ORDER BY product_name')->fetchAll(),
            ['product_id' => ['ID', 'int'], 'product_name' => ['Product', 'text'], 'category_name' => ['Category', 'text'], 'current_inventory' => ['Units', 'int']]];
        break;
    case 'expiring':
        $st = run('CALL sp_expiring_batches(?)', [$days]);
        $discount = $st->fetchAll();
        $st->nextRowset();
        $gone = $st->fetchAll();
        while ($st->nextRowset()) {
        }
        $st->closeCursor();
        $sections[] = ["To discount: expiring within $days days", $discount,
            ['product_name' => ['Product', 'text'], 'batch_number' => ['Batch', 'text'], 'expiry_date' => ['Expires', 'date'],
             'days_left' => ['Days left', 'int'], 'quantity_available' => ['Qty', 'int'], 'unit_price' => ['Price', 'money']]];
        $sections[] = ['Already expired: remove, do not discount', $gone,
            ['product_name' => ['Product', 'text'], 'batch_number' => ['Batch', 'text'], 'expiry_date' => ['Expired', 'date'],
             'days_overdue' => ['Days overdue', 'int'], 'quantity_available' => ['Qty', 'int']]];
        break;
    case 'units':
        $sections[] = ['Units sold per product', run('SELECT product_name, fn_units_sold(product_id, ?, ?) AS units_sold
                FROM products ORDER BY units_sold DESC, product_name', [$from, $to])->fetchAll(),
            ['product_name' => ['Product', 'text'], 'units_sold' => ['Units sold', 'int']]];
        break;
    case 'restock':
        $sections[] = ['Products at or below reorder level', run("SELECT * FROM vw_product_stock WHERE stock_status <> 'OK' ORDER BY total_stock")->fetchAll(),
            ['product_name' => ['Product', 'text'], 'category_name' => ['Category', 'text'], 'batch_count' => ['Batches', 'int'],
             'total_stock' => ['Stock', 'int'], 'reorder_level' => ['Reorder at', 'int'], 'shortfall' => ['Shortfall', 'int'], 'stock_status' => ['Status', 'badge']]];
        break;
    case 'suppliers':
        $sections[] = ['Purchases by supplier', run('SELECT s.supplier_name, COUNT(DISTINCT pu.purchase_id) AS purchases,
                COALESCE(SUM(pd.quantity),0) AS units, COALESCE(SUM(pd.quantity * pd.unit_cost),0) AS amount
                FROM supplier s LEFT JOIN purchase pu ON pu.supplier_id = s.supplier_id
                LEFT JOIN purchase_details pd ON pd.purchase_id = pu.purchase_id
                GROUP BY s.supplier_id, s.supplier_name ORDER BY amount DESC')->fetchAll(),
            ['supplier_name' => ['Supplier', 'text'], 'purchases' => ['Purchases', 'int'], 'units' => ['Units', 'int'], 'amount' => ['Amount', 'money']]];
        break;
    case 'unsold':
        $sections[] = ['No sale in the last 90 days', run('SELECT p.product_name, MAX(s.sale_date) AS last_sold
                FROM products p LEFT JOIN batch b ON b.product_id = p.product_id
                LEFT JOIN sale_details sd ON sd.batch_id = b.batch_id LEFT JOIN sale s ON s.sale_id = sd.sale_id
                GROUP BY p.product_id, p.product_name
                HAVING last_sold IS NULL OR last_sold < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                ORDER BY last_sold')->fetchAll(),
            ['product_name' => ['Product', 'text'], 'last_sold' => ['Last sold', 'date']]];
        break;
}

$title = 'Reports';
require __DIR__ . '/includes/header.php';
?>
<div class="tabs">
    <?php foreach ($reports as $key => $label): ?>
        <a href="reports.php?r=<?= e($key) ?>" class="<?= $key === $r ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if (in_array($r, ['sales', 'purchases', 'units'], true)): ?>
    <form class="card filters" method="get">
        <input type="hidden" name="r" value="<?= e($r) ?>">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <button class="btn primary">Show</button>
    </form>
<?php elseif ($r === 'expiring'): ?>
    <form class="card filters" method="get">
        <input type="hidden" name="r" value="expiring">
        <label>Within days <input type="number" name="days" min="0" max="9999" value="<?= $days ?>"></label>
        <button class="btn primary">Show</button>
    </form>
<?php endif; ?>

<?php foreach ($sections as $s): ?>
    <div class="card">
        <h2><?= e($s[0]) ?></h2>
        <?php data_table($s[1], $s[2], 'No data for this report.'); ?>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php';
