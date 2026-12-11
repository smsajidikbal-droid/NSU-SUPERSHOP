<?php
/** An error whose message is safe to show to the user. */
class AppError extends Exception
{
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Read a string from GET/POST; arrays and missing keys become ''. */
function input(array $source, $key)
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function flash($message, $type = 'success')
{
    $_SESSION['flash'][] = [$type, $message];
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf()
{
    if (!hash_equals(csrf_token(), input($_POST, 'csrf'))) {
        throw new AppError('Your session expired. Go back, reload the page and try again.');
    }
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Turn database errors into plain sentences. */
function friendly_error($e)
{
    if ($e instanceof AppError) {
        return $e->getMessage();
    }
    if ($e instanceof PDOException) {
        $code = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : (int) $e->getCode();
        if ($code === 1644) {                       // SIGNAL raised by one of the triggers
            return $e->errorInfo[2];
        }
        if ($code === 1062) {
            return 'That value already exists. It must be unique.';
        }
        if ($code === 1451) {
            return 'This record cannot be deleted because other records still use it. Remove those first.';
        }
        if ($code === 1452) {
            return 'The selected related record does not exist.';
        }
        if ($code === 2002 || $code === 1045) {
            return 'Cannot connect to MySQL. Start MySQL in the XAMPP Control Panel and check the settings in db.php.';
        }
        if ($code === 1049 || $code === 1146) {
            return 'The database is not installed yet. Open setup.php.';
        }
    }
    return 'Unexpected error. Check the Apache error log for details.';
}

/** Run $work inside a transaction. */
function transaction(callable $work)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function money($value)
{
    return '৳ ' . number_format((float) $value, 2);
}

function nice_date($value)
{
    return $value ? date('d M Y', strtotime($value)) : '—';
}

function badge($text)
{
    $map = [
        'OK' => 'ok', 'LOW STOCK' => 'warn', 'OUT OF STOCK' => 'bad', 'EXPIRED' => 'bad',
        'EXPIRING SOON' => 'warn', 'GOOD' => 'ok', 'NO EXPIRY' => 'muted',
        'admin' => 'info', 'manager' => 'ok', 'cashier' => 'muted',
    ];
    $class = isset($map[$text]) ? $map[$text] : 'muted';
    return '<span class="badge ' . $class . '">' . e($text) . '</span>';
}

/** Format one value for a table cell. Returns safe HTML. */
function cell($value, $type)
{
    switch ($type) {
        case 'money':
            return e(money($value));
        case 'date':
            return e(nice_date($value));
        case 'badge':
            return badge($value);
        default:
            return $value === null || $value === '' ? '—' : e($value);
    }
}

/**
 * Print a simple table. $columns = [key => [label, type]].
 */
function data_table(array $rows, array $columns, $empty = 'Nothing to show.')
{
    if (!$rows) {
        echo '<p class="empty">' . e($empty) . '</p>';
        return;
    }
    echo '<div class="table-wrap"><table><thead><tr>';
    foreach ($columns as $col) {
        $num = in_array($col[1], ['int', 'money'], true) ? ' class="num"' : '';
        echo '<th' . $num . '>' . e($col[0]) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($columns as $key => $col) {
            $num = in_array($col[1], ['int', 'money'], true) ? ' class="num"' : '';
            echo '<td' . $num . '>' . cell($row[$key], $col[1]) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

/* ---------- validation ---------- */

function valid_int($value, $label, $min = 0)
{
    if (!preg_match('/^-?\d{1,9}$/', $value) || (int) $value < $min) {
        throw new AppError("$label must be a whole number, $min or more.");
    }
    return (int) $value;
}

function valid_money($value, $label, $allowZero = false)
{
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) || (!$allowZero && (float) $value <= 0)) {
        throw new AppError("$label must be a number " . ($allowZero ? 'of 0 or more' : 'greater than 0') . ' (up to 2 decimals).');
    }
    return $value;
}

function valid_date($value, $label)
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$d || $d->format('Y-m-d') !== $value || $value < '1900-01-01') {
        throw new AppError("$label must be a valid date.");
    }
    return $value;
}

function is_date($value)
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

/** <option> list from rows of [id, label]. */
function options(array $rows, $selected, $placeholder = '— select —')
{
    $html = '<option value="">' . e($placeholder) . '</option>';
    foreach ($rows as $row) {
        $values = array_values($row);
        $sel = (string) $values[0] === (string) $selected ? ' selected' : '';
        $html .= '<option value="' . e($values[0]) . '"' . $sel . '>' . e($values[1]) . '</option>';
    }
    return $html;
}
