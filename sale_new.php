<?php

require __DIR__ . '/includes/bootstrap.php';
require_can('create', 'sale');

$isCashier = current_user()['role'] === 'cashier';
$rowsShown = 8;
$error = '';
$date = date('Y-m-d');

if (is_post()) {
    try {
        check_csrf();
        if (!$isCashier) {
            $date = valid_date(input($_POST, 'sale_date'), 'Sale date');
            if ($date > date('Y-m-d')) {
                throw new AppError('The date cannot be in the future.');
            }
        }
        $lines = [];
        for ($i = 0; $i < $rowsShown; $i++) {
            $batch = input($_POST, "batch_$i");
            $qty = input($_POST, "qty_$i");
            $price = input($_POST, "price_$i");
            if ($batch === '' && $qty === '' && $price === '') {
                continue;
            }
            $n = $i + 1;
            $lines[] = [
                valid_int($batch, "Line $n: batch", 1),
                valid_int($qty, "Line $n: quantity", 1),
                ($isCashier || $price === '') ? null : valid_money($price, "Line $n: price"),
            ];
        }
        if (!$lines) {
            throw new AppError('Add at least one line.');
        }

        $saleId = transaction(function () use ($date, $lines) {
            run('INSERT INTO sale (total_amount, sale_date) VALUES (0, ?)', [$date]);
            $saleId = (int) db()->lastInsertId();
            foreach ($lines as $line) {
                list($batchId, $qty, $price) = $line;
                if ($price === null) {
                    $price = batch_info($batchId)['unit_price'];
                }
                add_sale_line($saleId, $batchId, $qty, $price);
            }
            return $saleId;
        });
        flash("Sale #$saleId recorded.");
        redirect("sale_view.php?id=$saleId");
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log((string) $ex);
        $error = friendly_error($ex);
    }
}

$batches = batch_options(true);
$activeTable = 'sale';
$title = 'New sale';
require __DIR__ . '/includes/header.php';
?>
<form class="card" method="post">
    <?= csrf_field() ?>
    <?php if (!$isCashier): ?>
        <label class="inline">Sale date <input type="date" name="sale_date" value="<?= e(input($_POST, 'sale_date') ?: $date) ?>" max="<?= date('Y-m-d') ?>"></label>
    <?php endif; ?>
    <p class="muted">Fill as many rows as you need. Expired and empty batches are not listed.
        <?= $isCashier ? 'List prices are applied automatically.' : 'Leave price empty to use the list price.' ?></p>
    <div class="table-wrap">
        <table class="lines">
            <thead><tr><th>#</th><th>Product / batch</th><th>Quantity</th><?php if (!$isCashier): ?><th>Price</th><?php endif; ?></tr></thead>
            <tbody>
            <?php for ($i = 0; $i < $rowsShown; $i++): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><select name="batch_<?= $i ?>"><?= options($batches, input($_POST, "batch_$i")) ?></select></td>
                    <td><input type="number" name="qty_<?= $i ?>" min="1" value="<?= e(input($_POST, "qty_$i")) ?>"></td>
                    <?php if (!$isCashier): ?>
                        <td><input type="number" name="price_<?= $i ?>" min="0.01" step="0.01" value="<?= e(input($_POST, "price_$i")) ?>"></td>
                    <?php endif; ?>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </div>
    <div class="buttons">
        <button class="btn primary">Save sale</button>
        <a class="btn" href="list.php?t=sale">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php';
