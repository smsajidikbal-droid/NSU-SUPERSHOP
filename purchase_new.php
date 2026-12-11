<?php

require __DIR__ . '/includes/bootstrap.php';
require_can('create', 'purchase');

$rowsShown = 8;
$error = '';

if (is_post()) {
    try {
        check_csrf();
        $supplier = valid_int(input($_POST, 'supplier_id'), 'Supplier', 1);
        $date = valid_date(input($_POST, 'purchase_date'), 'Purchase date');
        if ($date > date('Y-m-d')) {
            throw new AppError('The date cannot be in the future.');
        }
        $lines = [];
        for ($i = 0; $i < $rowsShown; $i++) {
            $batch = input($_POST, "batch_$i");
            $qty = input($_POST, "qty_$i");
            $cost = input($_POST, "cost_$i");
            if ($batch === '' && $qty === '' && $cost === '') {
                continue;
            }
            $n = $i + 1;
            $lines[] = [
                valid_int($batch, "Line $n: batch", 1),
                valid_int($qty, "Line $n: quantity", 1),
                $cost === '' ? null : valid_money($cost, "Line $n: unit cost"),
            ];
        }
        if (!$lines) {
            throw new AppError('Add at least one line.');
        }

        $purchaseId = transaction(function () use ($supplier, $date, $lines) {
            run('INSERT INTO purchase (supplier_id, purchase_date) VALUES (?, ?)', [$supplier, $date]);
            $purchaseId = (int) db()->lastInsertId();
            foreach ($lines as $line) {
                list($batchId, $qty, $cost) = $line;
                if ($cost === null) {
                    $cost = batch_info($batchId)['purchase_price'];
                }
                add_purchase_line($purchaseId, $batchId, $qty, $cost);
            }
            return $purchaseId;
        });
        flash("Purchase #$purchaseId recorded and stock added.");
        redirect("purchase_view.php?id=$purchaseId");
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log((string) $ex);
        $error = friendly_error($ex);
    }
}

$batches = batch_options(false);
$suppliers = run('SELECT supplier_id, supplier_name FROM supplier ORDER BY supplier_name')->fetchAll();
$activeTable = 'purchase';
$title = 'New purchase';
require __DIR__ . '/includes/header.php';
?>
<form class="card" method="post">
    <?= csrf_field() ?>
    <div class="filters">
        <label>Supplier <select name="supplier_id"><?= options($suppliers, input($_POST, 'supplier_id')) ?></select></label>
        <label>Purchase date <input type="date" name="purchase_date" value="<?= e(input($_POST, 'purchase_date') ?: date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></label>
    </div>
    <p class="muted">Receiving a new shipment? <a href="form.php?t=batch">Create its batch first</a>, then select it here.
        Leave unit cost empty to use the batch's purchase price.</p>
    <div class="table-wrap">
        <table class="lines">
            <thead><tr><th>#</th><th>Product / batch</th><th>Quantity</th><th>Unit cost</th></tr></thead>
            <tbody>
            <?php for ($i = 0; $i < $rowsShown; $i++): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><select name="batch_<?= $i ?>"><?= options($batches, input($_POST, "batch_$i")) ?></select></td>
                    <td><input type="number" name="qty_<?= $i ?>" min="1" value="<?= e(input($_POST, "qty_$i")) ?>"></td>
                    <td><input type="number" name="cost_<?= $i ?>" min="0.01" step="0.01" value="<?= e(input($_POST, "cost_$i")) ?>"></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </div>
    <div class="buttons">
        <button class="btn primary">Save purchase</button>
        <a class="btn" href="list.php?t=purchase">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php';
