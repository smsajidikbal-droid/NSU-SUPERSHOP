<?php
/**
 * Stock rules.
 *
 * The triggers in the SQL file already handle NEW sale and purchase lines
 * (stock down/up, sale total up). They do not cover editing or deleting lines,
 * and cascaded deletes do not fire triggers, so those cases are handled here.
 * Every function below must be called inside transaction().
 */

function batch_info($batchId)
{
    $row = run('SELECT b.*, p.product_name, p.unit_price FROM batch b
                JOIN products p ON p.product_id = b.product_id WHERE b.batch_id = ?', [$batchId])->fetch();
    if (!$row) {
        throw new AppError('Please select a batch.');
    }
    return $row;
}

function locked_stock($batchId)
{
    $qty = run('SELECT quantity_available FROM inventory WHERE batch_id = ? FOR UPDATE', [$batchId])->fetchColumn();
    return $qty === false ? null : (int) $qty;
}

/** Add (+) or remove (-) units from one batch, never going below zero. */
function change_stock($batchId, $delta)
{
    if ($delta === 0) {
        return;
    }
    $qty = locked_stock($batchId);
    if (($qty === null ? 0 : $qty) + $delta < 0) {
        $b = batch_info($batchId);
        throw new AppError('Not enough stock in ' . $b['batch_number'] . ': ' . (int) $qty . ' available, '
            . (-$delta) . ' needed. Some of these units may already have been sold.');
    }
    if ($qty === null) {
        run('INSERT INTO inventory (batch_id, quantity_available) VALUES (?, ?)', [$batchId, $delta]);
    } else {
        run('UPDATE inventory SET quantity_available = quantity_available + ? WHERE batch_id = ?', [$delta, $batchId]);
    }
}

function check_line_amount($qty, $price)
{
    if ($qty * (float) $price > 99999999.99) {
        throw new AppError('The line amount is too large.');
    }
}

function sale_row($saleId)
{
    $row = run('SELECT * FROM sale WHERE sale_id = ? FOR UPDATE', [$saleId])->fetch();
    if (!$row) {
        throw new AppError('Please select a sale.');
    }
    return $row;
}

function check_not_expired(array $batch, $saleDate)
{
    if ($batch['expiry_date'] && $batch['expiry_date'] < $saleDate) {
        throw new AppError($batch['batch_number'] . ' (' . $batch['product_name'] . ') expired on '
            . nice_date($batch['expiry_date']) . ' and cannot be sold.');
    }
}

function recalc_sale_total($saleId)
{
    run('UPDATE sale SET total_amount = COALESCE(
            (SELECT SUM(quantity_sold * selling_price) FROM sale_details WHERE sale_id = ?), 0)
         WHERE sale_id = ?', [$saleId, $saleId]);
}

/* ---------- sales ---------- */

function add_sale_line($saleId, $batchId, $qty, $price)
{
    $sale  = sale_row($saleId);
    $batch = batch_info($batchId);
    check_not_expired($batch, $sale['sale_date']);
    check_line_amount($qty, $price);

    $stock = (int) locked_stock($batchId);
    if ($stock < $qty) {
        throw new AppError("Insufficient stock in {$batch['batch_number']}: only $stock available.");
    }
    // triggers deduct the stock and add to sale.total_amount
    run('INSERT INTO sale_details (sale_id, batch_id, quantity_sold, selling_price) VALUES (?,?,?,?)',
        [$saleId, $batchId, $qty, $price]);
}

function update_sale_line($id, $saleId, $batchId, $qty, $price)
{
    $old = run('SELECT * FROM sale_details WHERE sale_detail_id = ? FOR UPDATE', [$id])->fetch();
    if (!$old) {
        throw new AppError('That sale line no longer exists.');
    }
    $sale  = sale_row($saleId);
    $batch = batch_info($batchId);
    if ((int) $old['batch_id'] !== $batchId || (int) $old['sale_id'] !== $saleId) {
        check_not_expired($batch, $sale['sale_date']);
    }
    check_line_amount($qty, $price);

    if ((int) $old['batch_id'] === $batchId) {
        change_stock($batchId, (int) $old['quantity_sold'] - $qty);
    } else {
        change_stock((int) $old['batch_id'], (int) $old['quantity_sold']);
        change_stock($batchId, -$qty);
    }
    run('UPDATE sale_details SET sale_id=?, batch_id=?, quantity_sold=?, selling_price=? WHERE sale_detail_id=?',
        [$saleId, $batchId, $qty, $price, $id]);
    recalc_sale_total((int) $old['sale_id']);
    recalc_sale_total($saleId);
}

function delete_sale_line($id)
{
    $old = run('SELECT * FROM sale_details WHERE sale_detail_id = ? FOR UPDATE', [$id])->fetch();
    if (!$old) {
        return;
    }
    change_stock((int) $old['batch_id'], (int) $old['quantity_sold']);
    run('DELETE FROM sale_details WHERE sale_detail_id = ?', [$id]);
    recalc_sale_total((int) $old['sale_id']);
}

function delete_sale($saleId)
{
    $lines = run('SELECT batch_id, quantity_sold FROM sale_details WHERE sale_id = ? FOR UPDATE', [$saleId])->fetchAll();
    foreach ($lines as $line) {
        change_stock((int) $line['batch_id'], (int) $line['quantity_sold']);
    }
    run('DELETE FROM sale WHERE sale_id = ?', [$saleId]);
}

/* ---------- purchases ---------- */

function check_purchase($purchaseId)
{
    if (!run('SELECT 1 FROM purchase WHERE purchase_id = ?', [$purchaseId])->fetchColumn()) {
        throw new AppError('Please select a purchase.');
    }
}

function add_purchase_line($purchaseId, $batchId, $qty, $cost)
{
    check_purchase($purchaseId);
    batch_info($batchId);
    check_line_amount($qty, $cost);
    // trigger adds the stock
    run('INSERT INTO purchase_details (purchase_id, batch_id, quantity, unit_cost) VALUES (?,?,?,?)',
        [$purchaseId, $batchId, $qty, $cost]);
}

function update_purchase_line($id, $purchaseId, $batchId, $qty, $cost)
{
    $old = run('SELECT * FROM purchase_details WHERE purchase_detail_id = ? FOR UPDATE', [$id])->fetch();
    if (!$old) {
        throw new AppError('That purchase line no longer exists.');
    }
    check_purchase($purchaseId);
    batch_info($batchId);
    check_line_amount($qty, $cost);

    if ((int) $old['batch_id'] === $batchId) {
        change_stock($batchId, $qty - (int) $old['quantity']);
    } else {
        change_stock((int) $old['batch_id'], -(int) $old['quantity']);
        change_stock($batchId, $qty);
    }
    run('UPDATE purchase_details SET purchase_id=?, batch_id=?, quantity=?, unit_cost=? WHERE purchase_detail_id=?',
        [$purchaseId, $batchId, $qty, $cost, $id]);
}

function delete_purchase_line($id)
{
    $old = run('SELECT * FROM purchase_details WHERE purchase_detail_id = ? FOR UPDATE', [$id])->fetch();
    if (!$old) {
        return;
    }
    change_stock((int) $old['batch_id'], -(int) $old['quantity']);
    run('DELETE FROM purchase_details WHERE purchase_detail_id = ?', [$id]);
}

function delete_purchase($purchaseId)
{
    $lines = run('SELECT purchase_detail_id FROM purchase_details WHERE purchase_id = ?', [$purchaseId])->fetchAll();
    foreach ($lines as $line) {
        delete_purchase_line((int) $line['purchase_detail_id']);
    }
    run('DELETE FROM purchase WHERE purchase_id = ?', [$purchaseId]);
}

/** Batch drop-down for sale / purchase forms. */
function batch_options($forSale = false, $keepId = 0)
{
    $where = $forSale
        ? 'WHERE (i.quantity_available > 0 AND (b.expiry_date IS NULL OR b.expiry_date >= CURDATE())) OR b.batch_id = ' . (int) $keepId
        : '';
    $rows = run("SELECT b.batch_id, p.product_name, b.batch_number, b.expiry_date, p.unit_price, b.purchase_price,
                        COALESCE(i.quantity_available, 0) AS qty
                 FROM batch b JOIN products p ON p.product_id = b.product_id
                 LEFT JOIN inventory i ON i.batch_id = b.batch_id
                 $where ORDER BY p.product_name, b.expiry_date")->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $label = $r['product_name'] . ' | ' . $r['batch_number'] . ' | stock ' . $r['qty']
               . ' | exp ' . nice_date($r['expiry_date'])
               . ' | ' . ($forSale ? 'price ' . $r['unit_price'] : 'cost ' . $r['purchase_price']);
        $out[] = [$r['batch_id'], $label];
    }
    return $out;
}
