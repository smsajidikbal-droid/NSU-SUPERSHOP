<?php
require __DIR__ . '/includes/bootstrap.php';
require_can('view', 'sale');

$id = (int) input($_GET, 'id');
$sale = run('SELECT * FROM sale WHERE sale_id = ?', [$id])->fetch();
if (!$sale) {
    flash('Sale not found.', 'error');
    redirect('list.php?t=sale');
}
$lines = run('SELECT d.sale_detail_id, p.product_name, b.batch_number, d.quantity_sold, d.selling_price,
                     d.quantity_sold * d.selling_price AS line_total
              FROM sale_details d JOIN batch b ON b.batch_id = d.batch_id JOIN products p ON p.product_id = b.product_id
              WHERE d.sale_id = ? ORDER BY d.sale_detail_id', [$id])->fetchAll();
$canAdd = can('create', 'sale_details')
    && (current_user()['role'] !== 'cashier' || $sale['sale_date'] === date('Y-m-d'));

$activeTable = 'sale';
$title = "Sale #$id";
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <h2><?= e(nice_date($sale['sale_date'])) ?> · Total <?= e(money($sale['total_amount'])) ?></h2>
        <div>
            <?php if ($canAdd): ?><a class="btn primary" href="form.php?t=sale_details&amp;sale_id=<?= $id ?>">+ Add line</a><?php endif; ?>
            <a class="btn" href="list.php?t=sale">All sales</a>
        </div>
    </div>
    <?php if (!$lines): ?><p class="empty">This sale has no lines.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th>Batch no.</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Line total</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
            <tr>
                <td><?= e($l['product_name']) ?></td><td><?= e($l['batch_number']) ?></td>
                <td class="num"><?= e($l['quantity_sold']) ?></td><td class="num"><?= e(money($l['selling_price'])) ?></td>
                <td class="num"><?= e(money($l['line_total'])) ?></td>
                <td class="actions">
                    <?php if (can('update', 'sale_details')): ?><a class="btn small" href="form.php?t=sale_details&amp;id=<?= (int) $l['sale_detail_id'] ?>">Edit</a><?php endif; ?>
                    <?php if (can('delete', 'sale_details')): ?><a class="btn small danger" href="delete.php?t=sale_details&amp;id=<?= (int) $l['sale_detail_id'] ?>">Delete</a><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
