<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$tables = require __DIR__ . '/includes/tables.php';
$t = input($_GET, 't');
if (!isset($tables[$t])) redirect('index.php');

$def = $tables[$t];
$pk = $def['pk'];
$id = (int) input($_GET, 'id');
$editing = $id > 0;
require_can($editing ? 'update' : 'create', $t);

if (!$editing && isset($def['create_url'])) redirect($def['create_url']);

$values = [];
if ($editing) {
    $values = run("SELECT * FROM `$t` WHERE `$pk` = ?", [$id])->fetch();
    if (!$values) {
        flash('That record no longer exists.', 'error');
        redirect("list.php?t=$t");
    }
} else {
    foreach ($def['fields'] as $name => $field) $values[$name] = input($_GET, $name);
}

$cashierLine = $t === 'sale_details' && current_user()['role'] === 'cashier';
$fields = $def['fields'];
if ($cashierLine) unset($fields['selling_price']);

$error = '';
if (is_post()) {
    try {
        check_csrf();
        $data = [];
        foreach ($fields as $name => $field) {
            list($label, $type) = $field;
            $extra = isset($field[2]) ? $field[2] : null;
            $value = input($_POST, $name);
            
            if ($editing && $t === 'inventory' && $name === 'batch_id') $value = (string) $values['batch_id'];
            $values[$name] = $value;

            if ($value === '') {
                if ($type === 'date' && $extra === 'optional') { $data[$name] = null; continue; }
                throw new AppError("$label is required.");
            }

            if ($type === 'int')        $data[$name] = valid_int($value, $label, $extra);
            elseif ($type === 'money')  $data[$name] = valid_money($value, $label, $extra === 'zero');
            elseif ($type === 'date')   $data[$name] = valid_date($value, $label);
            elseif ($type === 'select') $data[$name] = valid_int($value, $label, 1);
            else {
                $len = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                if ($len > $extra) throw new AppError("$label can be at most $extra characters.");
                if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) throw new AppError('Enter a valid email address.');
                if ($type === 'tel' && !preg_match('/^\+?[0-9 \-]{6,15}$/', $value)) throw new AppError('Enter a valid phone number (digits, spaces, - and a leading +).');
                $data[$name] = $value;
            }
        }

        if ($t === 'batch' && $data['manufacture_date'] && $data['expiry_date'] && $data['expiry_date'] < $data['manufacture_date']) {
            throw new AppError('Expiry date cannot be before the manufacture date.');
        }
        if (($t === 'sale' || $t === 'purchase') && $data[$t . '_date'] > date('Y-m-d')) {
            throw new AppError('The date cannot be in the future.');
        }

        transaction(function () use ($t, $pk, $id, $editing, $data, $values, $cashierLine) {
            if ($t === 'sale_details') {
                $price = $cashierLine ? batch_info($data['batch_id'])['unit_price'] : $data['selling_price'];
                if ($cashierLine && sale_row($data['sale_id'])['sale_date'] !== date('Y-m-d')) {
                    throw new AppError("Cashiers can only add lines to today's sales.");
                }
                if ($editing) update_sale_line($id, $data['sale_id'], $data['batch_id'], $data['quantity_sold'], $price);
                else add_sale_line($data['sale_id'], $data['batch_id'], $data['quantity_sold'], $price);
                return;
            }
            if ($t === 'purchase_details') {
                if ($editing) update_purchase_line($id, $data['purchase_id'], $data['batch_id'], $data['quantity'], $data['unit_cost']);
                else add_purchase_line($data['purchase_id'], $data['batch_id'], $data['quantity'], $data['unit_cost']);
                return;
            }
            if ($t === 'sale') {
                $late = run('SELECT b.batch_number FROM sale_details d JOIN batch b ON b.batch_id = d.batch_id
                    WHERE d.sale_id = ? AND b.expiry_date < ? LIMIT 1', [$id, $data['sale_date']])->fetchColumn();
                if ($late && $data['sale_date'] > sale_row($id)['sale_date']) {
                    throw new AppError("Batch $late in this sale had already expired on that date.");
                }
            }
            if ($t === 'batch' && $editing) {
                $used = run('SELECT (SELECT COUNT(*) FROM sale_details WHERE batch_id = ?)
                    + (SELECT COUNT(*) FROM purchase_details WHERE batch_id = ?)', [$id, $id])->fetchColumn();
                $oldProduct = run('SELECT product_id FROM batch WHERE batch_id = ?', [$id])->fetchColumn();
                if ($used > 0 && (int) $oldProduct !== $data['product_id']) {
                    throw new AppError('This batch already has sales or purchases, so its product cannot be changed.');
                }
            }

            $cols = array_keys($data);
            if ($editing) {
                $set = implode(', ', array_map(function ($c) { return "`$c` = ?"; }, $cols));
                run("UPDATE `$t` SET $set WHERE `$pk` = ?", array_merge(array_values($data), [$id]));
            } else {
                $list = '`' . implode('`, `', $cols) . '`';
                $marks = implode(', ', array_fill(0, count($cols), '?'));
                run("INSERT INTO `$t` ($list) VALUES ($marks)", array_values($data));
            }
        });

        flash($def['singular'] . ($editing ? ' updated.' : ' added.'));
        if ($t === 'sale_details') redirect('sale_view.php?id=' . $data['sale_id']);
        if ($t === 'purchase_details') redirect('purchase_view.php?id=' . $data['purchase_id']);
        redirect("list.php?t=$t");
    } catch (AppError $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log((string) $ex);
        $error = friendly_error($ex);
    }
}

$activeTable = $t;
$title = ($editing ? 'Edit ' : 'Add ') . strtolower($def['singular']);
require __DIR__ . '/includes/header.php';
?>
<form class="card form" method="post" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => $field):
        list($label, $type) = $field;
        $extra = isset($field[2]) ? $field[2] : null;
        $value = isset($values[$name]) ? $values[$name] : '';
       
        if ($value === '' && !$editing && $type === 'date' && $extra !== 'optional' && !is_post()) $value = date('Y-m-d');
        ?>
        <label><?= e($label) ?><?= $extra === 'optional' ? ' <span class="muted">(optional)</span>' : '' ?>
            <?php if ($type === 'select'):
                $rows = $extra === 'batches' ? batch_options($t === 'sale_details', $editing ? $values['batch_id'] : 0) : run($extra)->fetchAll();
                $locked = $editing && $t === 'inventory' && $name === 'batch_id'; ?>
                <select name="<?= e($name) ?>"<?= $locked ? ' disabled' : '' ?>><?= options($rows, $value) ?></select>
            <?php elseif ($type === 'int'): ?>
                <input type="number" name="<?= e($name) ?>" value="<?= e($value) ?>" min="<?= (int) $extra ?>" step="1">
            <?php elseif ($type === 'money'): ?>
                <input type="number" name="<?= e($name) ?>" value="<?= e($value) ?>" min="0" step="0.01">
            <?php elseif ($type === 'date'): ?>
                <input type="date" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php else: ?>
                <input type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" maxlength="<?= (int) $extra ?>">
            <?php endif; ?>
        </label>
    <?php endforeach; ?>

    <?php if ($cashierLine): ?><p class="muted">The product's list price is applied automatically.</p><?php endif; ?>
    <?php if ($t === 'sale_details'): ?><p class="muted">Only unexpired batches with stock are listed. Stock and the sale total update automatically.</p><?php endif; ?>
    <?php if ($t === 'purchase_details'): ?><p class="muted">Stock updates automatically.</p><?php endif; ?>
    <?php if ($t === 'inventory'): ?><p class="muted">Use this for stock corrections such as damaged or expired goods. A new batch gets its record automatically.</p><?php endif; ?>

    <div class="buttons">
        <button class="btn primary">Save</button>
        <a class="btn" href="list.php?t=<?= e($t) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php';
