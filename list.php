<?php

require __DIR__ . '/includes/bootstrap.php';
require_login();

$tables = require __DIR__ . '/includes/tables.php';
$t = input($_GET, 't');
if (!isset($tables[$t])) {
    redirect('index.php');
}
require_can('view', $t);
$def = $tables[$t];

$where = [];
$params = [];

$q = input($_GET, 'q');
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $parts = [];
    foreach ($def['search'] as $expr) {
        $parts[] = "$expr LIKE ?";
        $params[] = $like;
    }
    $where[] = '(' . implode(' OR ', $parts) . ')';
}

foreach ($def['filters'] as $name => $filter) {
    $value = input($_GET, $name);
    if ($value === '') {
        continue;
    }
    if ($filter[1] === 'choice') {
        if (isset($filter[2][$value])) {
            $where[] = $filter[2][$value][1];
        }
    } elseif ($filter[1] !== 'date' || is_date($value)) {
        $where[] = $filter[2];
        $params[] = $value;
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$sort = input($_GET, 'sort');
$dir = input($_GET, 'dir') === 'desc' ? 'desc' : 'asc';
if (!isset($def['columns'][$sort])) {
    list($sort, $dir) = $def['sort'];
}

$perPage = 15;
$total = (int) run("SELECT COUNT(*) FROM {$def['from']}$whereSql", $params)->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) input($_GET, 'page')));
$offset = ($pageNo - 1) * $perPage;

$rows = run("SELECT {$def['select']} FROM {$def['from']}$whereSql
             ORDER BY `$sort` $dir, `{$def['pk']}` $dir LIMIT $perPage OFFSET $offset", $params)->fetchAll();

function url_with(array $changes)
{
    $query = array_filter(array_merge($_GET, $changes), 'is_scalar');
    return 'list.php?' . http_build_query($query);
}

$activeTable = $t;
$title = $def['label'];
require __DIR__ . '/includes/header.php';

$createUrl = isset($def['create_url']) ? $def['create_url'] : "form.php?t=$t";
$hasActions = isset($def['view_url']) || can('update', $t) || can('delete', $t);
?>
<div class="card">
    <form class="filters" method="get">
        <input type="hidden" name="t" value="<?= e($t) ?>">
        <label>Search <input type="search" name="q" value="<?= e($q) ?>" placeholder="Type to search…"></label>
        <?php foreach ($def['filters'] as $name => $filter): $value = input($_GET, $name); ?>
            <label><?= e($filter[0]) ?>
                <?php if ($filter[1] === 'date'): ?>
                    <input type="date" name="<?= e($name) ?>" value="<?= e($value) ?>">
                <?php elseif ($filter[1] === 'select'): ?>
                    <select name="<?= e($name) ?>"><?= options(run($filter[3])->fetchAll(), $value, 'All') ?></select>
                <?php else: ?>
                    <?php $choices = []; foreach ($filter[2] as $k => $c) { $choices[] = [$k, $c[0]]; } ?>
                    <select name="<?= e($name) ?>"><?= options($choices, $value, 'All') ?></select>
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        <button class="btn primary">Apply</button>
        <a class="btn" href="list.php?t=<?= e($t) ?>">Reset</a>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <h2><?= $total ?> record<?= $total === 1 ? '' : 's' ?></h2>
        <?php if (can('create', $t)): ?>
            <a class="btn primary" href="<?= e($createUrl) ?>">+ Add <?= e(strtolower($def['singular'])) ?></a>
        <?php endif; ?>
    </div>

    <?php if (!$rows): ?>
        <p class="empty">No records match.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <?php foreach ($def['columns'] as $key => $col):
                    $next = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc'; ?>
                    <th class="<?= in_array($col[1], ['int', 'money'], true) ? 'num' : '' ?>">
                        <a href="<?= e(url_with(['sort' => $key, 'dir' => $next, 'page' => 1])) ?>"><?= e($col[0]) ?><?= $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '' ?></a>
                    </th>
                <?php endforeach; ?>
                <?php if ($hasActions): ?><th>Actions</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): $id = (int) $row[$def['pk']]; ?>
                <tr>
                    <?php foreach ($def['columns'] as $key => $col): ?>
                        <td class="<?= in_array($col[1], ['int', 'money'], true) ? 'num' : '' ?>"><?= cell($row[$key], $col[1]) ?></td>
                    <?php endforeach; ?>
                    <?php if ($hasActions): ?>
                        <td class="actions">
                            <?php if (isset($def['view_url'])): ?>
                                <a class="btn small" href="<?= e($def['view_url']) ?>?id=<?= $id ?>">View</a>
                            <?php endif; ?>
                            <?php if (can('update', $t)): ?>
                                <a class="btn small" href="form.php?t=<?= e($t) ?>&amp;id=<?= $id ?>">Edit</a>
                            <?php endif; ?>
                            <?php if (can('delete', $t)): ?>
                                <a class="btn small danger" href="delete.php?t=<?= e($t) ?>&amp;id=<?= $id ?>">Delete</a>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <div class="pager">
            <?php if ($pageNo > 1): ?><a class="btn small" href="<?= e(url_with(['page' => $pageNo - 1])) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= $pageNo ?> of <?= $pages ?></span>
            <?php if ($pageNo < $pages): ?><a class="btn small" href="<?= e(url_with(['page' => $pageNo + 1])) ?>">Next →</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
