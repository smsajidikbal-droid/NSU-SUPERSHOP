<?php

require __DIR__ . '/includes/bootstrap.php';
require_login();

$tables = require __DIR__ . '/includes/tables.php';
$t = input($_GET, 't');
if (!isset($tables[$t])) {
    redirect('index.php');
}
require_can('delete', $t);
$def = $tables[$t];
$pk = $def['pk'];
$id = (int) input($_GET, 'id');

$row = run("SELECT {$def['select']} FROM {$def['from']} WHERE " . (isset($def['alias']) ? $def['alias'] : 't') . ".`$pk` = ?", [$id])->fetch();
if (!$row) {
    flash('That record no longer exists.', 'error');
    redirect("list.php?t=$t");
}

if (is_post()) {
    check_csrf();
    try {
        transaction(function () use ($t, $pk, $id) {
            switch ($t) {
                case 'sale':             delete_sale($id); break;
                case 'sale_details':     delete_sale_line($id); break;
                case 'purchase':         delete_purchase($id); break;
                case 'purchase_details': delete_purchase_line($id); break;
                default:                 run("DELETE FROM `$t` WHERE `$pk` = ?", [$id]);
            }
        });
        flash($def['singular'] . ' deleted.');
    } catch (AppError $ex) {
        flash($ex->getMessage(), 'error');
    } catch (PDOException $ex) {
        error_log((string) $ex);
        flash(friendly_error($ex), 'error');
    }
    redirect("list.php?t=$t");
}

$notes = [
    'sale' => 'All lines of this sale are removed and their units go back into stock.',
    'sale_details' => 'The units go back into stock and the sale total is recalculated.',
    'purchase' => 'All lines of this purchase are removed and their units are taken out of stock.',
    'purchase_details' => 'The units are taken out of stock.',
    'batch' => "The batch's inventory record (and any stock on it) is removed too.",
    'inventory' => 'The stock figure for this batch is removed.',
];

$activeTable = $t;
$title = 'Delete ' . strtolower($def['singular']);
require __DIR__ . '/includes/header.php';
?>
<div class="card form">
    <p>Are you sure? This cannot be undone.</p>
    <dl>
        <?php foreach ($def['columns'] as $key => $col): ?>
            <dt><?= e($col[0]) ?></dt><dd><?= cell($row[$key], $col[1]) ?></dd>
        <?php endforeach; ?>
    </dl>
    <?php if (isset($notes[$t])): ?><div class="alert warn"><?= e($notes[$t]) ?></div><?php endif; ?>
    <form method="post" class="buttons">
        <?= csrf_field() ?>
        <button class="btn danger">Yes, delete</button>
        <a class="btn" href="list.php?t=<?= e($t) ?>">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php';
