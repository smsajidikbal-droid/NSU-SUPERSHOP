<?php
require __DIR__ . '/includes/bootstrap.php';
require_can('view', 'purchase');

$id = (int) input($_GET, 'id');
$purchase = run('SELECT pu.*, s.supplier_name FROM purchase pu JOIN supplier s ON s.supplier_id = pu.supplier_id
                 WHERE pu.purchase_id = ?', [$id])->fetch();
if (!$purchase) {
    flash('Purchase not found.', 'error');
    redirect('list.php?t=purchase');
}
$lines = run('SELECT d.purchase_detail_id, p.product_name, b.batch_number, d.quantity, d.unit_cost,
                     d.quantity * d.unit_cost AS line_total
              FROM purchase_details d JOIN batch b ON b.batch_id = d.batch_id JOIN products p ON p.product_id = b.product_id
              WHERE d.purchase_id = ? ORDER BY d.purchase_detail_id', [$id])->fetchAll();
$total = array_sum(array_column($lines, 'line_total'));

$activeTable = 'purchase';
$title = "Purchase #$id";
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <h2><?= e($purchase['supplier_name']) ?> · <?= e(nice_date($purchase['purchase_date'])) ?> · Total <?= e(money($total)) ?></h2>
        <div>
            <?php if (can('create', 'purchase_details')): ?><a class="btn primary" href="form.php?t=purchase_details&amp;purchase_id=<?= $id ?>">+ Add line</a><?php endif; ?>
            <a class="btn" href="list.php?t=purchase">All purchases</a>
        </div>
    </div>
    <?php if (!$lines): ?><p class="empty">This purchase has no lines.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th>Batch no.</th><th class="num">Qty</th><th class="num">Unit cost</th><th class="num">Line total</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
            <tr>
                <td><?= e($l['product_name']) ?></td><td><?= e($l['batch_number']) ?></td>
                <td class="num"><?= e($l['quantity']) ?></td><td class="num"><?= e(money($l['unit_cost'])) ?></td>
                <td class="num"><?= e(money($l['line_total'])) ?></td>
                <td class="actions">
                    <?php if (can('update', 'purchase_details')): ?><a class="btn small" href="form.php?t=purchase_details&amp;id=<?= (int) $l['purchase_detail_id'] ?>">Edit</a><?php endif; ?>
                    <?php if (can('delete', 'purchase_details')): ?><a class="btn small danger" href="delete.php?t=purchase_details&amp;id=<?= (int) $l['purchase_detail_id'] ?>">Delete</a><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
