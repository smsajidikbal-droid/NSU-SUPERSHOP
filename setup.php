<?php

require __DIR__ . '/includes/bootstrap.php';

function existing_tables()
{
    $st = db(false)->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?
        AND table_name IN ('categories','supplier','products','batch','inventory','purchase','purchase_details','sale','sale_details')");
    $st->execute([DB_NAME]);
    return (int) $st->fetchColumn();
}


function split_sql($sql)
{
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\r\n|\n|\r/', $sql) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '--') === 0) {
            continue;
        }
        if (stripos($trimmed, 'DELIMITER ') === 0) {
            $delimiter = trim(substr($trimmed, 10));
            continue;
        }
        $buffer .= $line . "\n";
        if (substr($trimmed, -strlen($delimiter)) === $delimiter) {
            $statements[] = substr(rtrim($buffer), 0, -strlen($delimiter));
            $buffer = '';
        }
    }
    return $statements;
}

$error = '';
$count = existing_tables();
if ($count === 9) {
    redirect('login.php');
}

if (is_post() && $count === 0) {
    check_csrf();
    $skipped = 0;
    try {
        $pdo = db(false);
        foreach (split_sql(file_get_contents(__DIR__ . '/database/siem_full.sql')) as $statement) {
            try {
                $st = $pdo->query($statement);
                $st->closeCursor();
            } catch (PDOException $ex) {
                // the demo MySQL accounts (Q15) are optional: the web app does not use them
                if (preg_match('/^\s*(DROP USER|CREATE USER|GRANT|FLUSH)/i', $statement)) {
                    $skipped++;
                    continue;
                }
                throw $ex;
            }
        }
        flash('Database installed.' . ($skipped ? " $skipped user/GRANT statements were skipped (see README)." : ''));
        redirect('login.php');
    } catch (PDOException $ex) {
        $error = 'Import failed: ' . $ex->getMessage();
        $count = existing_tables();
    }
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Setup · SIEM</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth">
    <div class="card">
        <h1>SIEM setup</h1>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($count === 0): ?>
            <p>The <b><?= e(DB_NAME) ?></b> database has no tables yet. This creates the tables, sample data,
               views, procedure, function, triggers and the two demo MySQL users from your SQL file.</p>
            <form method="post"><?= csrf_field() ?><button class="btn primary">Install database</button></form>
        <?php else: ?>
            <p>The database is only partly installed (<?= (int) $count ?> of 9 tables). To avoid destroying data,
               setup will not touch it. Import <code>database/siem_full.sql</code> in phpMyAdmin, then
               <a href="login.php">log in</a>.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
