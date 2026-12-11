<?php
/**
 * One definition per table. list.php, form.php and delete.php read this,
 * so adding a column means changing only this file.
 *
 * columns : key => [heading, type]          (key must be a column of "select")
 * search  : SQL expressions matched by the search box
 * filters : name => [label, kind, ...]
 *             select : [label, 'select', sql condition with ?, options query]
 *             date   : [label, 'date',   sql condition with ?]
 *             choice : [label, 'choice', [value => [text, sql condition]]]
 * fields  : name => [label, type, extra]    (the create / edit form)
 */

$categoryList = 'SELECT category_id, category_name FROM categories ORDER BY category_name';
$productList  = 'SELECT product_id, product_name FROM products ORDER BY product_name';
$supplierList = 'SELECT supplier_id, supplier_name FROM supplier ORDER BY supplier_name';
$saleList     = "SELECT sale_id, CONCAT('Sale #', sale_id, ' | ', sale_date) FROM sale ORDER BY sale_id DESC";
$purchaseList = "SELECT pu.purchase_id, CONCAT('Purchase #', pu.purchase_id, ' | ', s.supplier_name, ' | ', pu.purchase_date)
                 FROM purchase pu JOIN supplier s ON s.supplier_id = pu.supplier_id ORDER BY pu.purchase_id DESC";

$expiryStatus = "CASE WHEN b.expiry_date IS NULL THEN 'NO EXPIRY'
                      WHEN b.expiry_date < CURDATE() THEN 'EXPIRED'
                      WHEN b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'EXPIRING SOON'
                      ELSE 'GOOD' END";
$expiryFilter = ['Expiry', 'choice', [
    'expired' => ['Expired', 'b.expiry_date < CURDATE()'],
    'week'    => ['Expires within 7 days', 'b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'],
    'month'   => ['Expires within 30 days', 'b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)'],
    'good'    => ['More than 30 days left', 'b.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)'],
]];

return [
    'products' => [
        'label' => 'Products', 'singular' => 'Product', 'pk' => 'product_id', 'sort' => ['product_id', 'asc'],
        'from'  => 'products t JOIN categories c ON c.category_id = t.category_id
                    JOIN vw_product_stock v ON v.product_id = t.product_id',
        'select' => 't.product_id, t.product_name, c.category_name, t.unit_price, t.reorder_level, v.total_stock, v.stock_status',
        'columns' => [
            'product_id' => ['ID', 'int'], 'product_name' => ['Product', 'text'], 'category_name' => ['Category', 'text'],
            'unit_price' => ['Unit price', 'money'], 'reorder_level' => ['Reorder level', 'int'],
            'total_stock' => ['Stock', 'int'], 'stock_status' => ['Status', 'badge'],
        ],
        'search' => ['t.product_name', 'c.category_name'],
        'filters' => [
            'category' => ['Category', 'select', 't.category_id = ?', $categoryList],
            'status' => ['Stock status', 'choice', [
                'attention' => ['Low or out of stock', "v.stock_status <> 'OK'"],
                'ok'  => ['OK', "v.stock_status = 'OK'"],
                'low' => ['Low stock', "v.stock_status = 'LOW STOCK'"],
                'out' => ['Out of stock', "v.stock_status = 'OUT OF STOCK'"],
            ]],
        ],
        'fields' => [
            'product_name' => ['Product name', 'text', 100],
            'category_id' => ['Category', 'select', $categoryList],
            'unit_price' => ['Unit price', 'money'],
            'reorder_level' => ['Reorder level', 'int', 0],
        ],
    ],

    'categories' => [
        'label' => 'Categories', 'singular' => 'Category', 'pk' => 'category_id', 'sort' => ['category_id', 'asc'],
        'from'  => 'categories t',
        'select' => 't.category_id, t.category_name,
                     (SELECT COUNT(*) FROM products p WHERE p.category_id = t.category_id) AS product_count',
        'columns' => ['category_id' => ['ID', 'int'], 'category_name' => ['Category', 'text'], 'product_count' => ['Products', 'int']],
        'search' => ['t.category_name'],
        'filters' => [],
        'fields' => ['category_name' => ['Category name', 'text', 100]],
    ],

    'supplier' => [
        'label' => 'Suppliers', 'singular' => 'Supplier', 'pk' => 'supplier_id', 'sort' => ['supplier_id', 'asc'],
        'from'  => 'supplier t',
        'select' => 't.supplier_id, t.supplier_name, t.phone, t.email, t.address,
                     (SELECT COUNT(*) FROM purchase p WHERE p.supplier_id = t.supplier_id) AS purchase_count',
        'columns' => [
            'supplier_id' => ['ID', 'int'], 'supplier_name' => ['Supplier', 'text'], 'phone' => ['Phone', 'text'],
            'email' => ['Email', 'text'], 'address' => ['Address', 'text'], 'purchase_count' => ['Purchases', 'int'],
        ],
        'search' => ['t.supplier_name', 't.phone', 't.email', 't.address'],
        'filters' => [],
        'fields' => [
            'supplier_name' => ['Supplier name', 'text', 100],
            'phone' => ['Phone', 'tel', 15],
            'email' => ['Email', 'email', 100],
            'address' => ['Address', 'text', 150],
        ],
    ],

    'batch' => [
        'label' => 'Batches', 'singular' => 'Batch', 'pk' => 'batch_id', 'sort' => ['batch_id', 'asc'],
        'from'  => 'batch b JOIN products p ON p.product_id = b.product_id LEFT JOIN inventory i ON i.batch_id = b.batch_id',
        'alias' => 'b',
        'select' => "b.batch_id, b.batch_number, p.product_name, b.manufacture_date, b.expiry_date, b.purchase_price,
                     COALESCE(i.quantity_available, 0) AS quantity_available, $expiryStatus AS expiry_status",
        'columns' => [
            'batch_id' => ['ID', 'int'], 'batch_number' => ['Batch no.', 'text'], 'product_name' => ['Product', 'text'],
            'manufacture_date' => ['Manufactured', 'date'], 'expiry_date' => ['Expires', 'date'],
            'purchase_price' => ['Cost', 'money'], 'quantity_available' => ['Stock', 'int'], 'expiry_status' => ['Status', 'badge'],
        ],
        'search' => ['b.batch_number', 'p.product_name'],
        'filters' => ['product' => ['Product', 'select', 'b.product_id = ?', $productList], 'expiry' => $expiryFilter],
        'fields' => [
            'product_id' => ['Product', 'select', $productList],
            'batch_number' => ['Batch number', 'text', 100],
            'manufacture_date' => ['Manufacture date', 'date', 'optional'],
            'expiry_date' => ['Expiry date', 'date', 'optional'],
            'purchase_price' => ['Purchase price', 'money', 'zero'],
        ],
    ],

    'inventory' => [
        'label' => 'Inventory', 'singular' => 'Inventory record', 'pk' => 'inventory_id', 'sort' => ['inventory_id', 'asc'],
        'from'  => 'inventory t JOIN batch b ON b.batch_id = t.batch_id JOIN products p ON p.product_id = b.product_id',
        'select' => "t.inventory_id, p.product_name, b.batch_number, b.expiry_date, t.quantity_available,
                     t.last_updated, $expiryStatus AS expiry_status",
        'columns' => [
            'inventory_id' => ['ID', 'int'], 'product_name' => ['Product', 'text'], 'batch_number' => ['Batch no.', 'text'],
            'expiry_date' => ['Expires', 'date'], 'quantity_available' => ['Quantity', 'int'],
            'last_updated' => ['Last updated', 'text'], 'expiry_status' => ['Status', 'badge'],
        ],
        'search' => ['p.product_name', 'b.batch_number'],
        'filters' => [
            'product' => ['Product', 'select', 'b.product_id = ?', $productList],
            'expiry' => $expiryFilter,
            'qty' => ['Quantity', 'choice', [
                'in'  => ['In stock', 't.quantity_available > 0'],
                'out' => ['Empty', 't.quantity_available = 0'],
            ]],
        ],
        'fields' => [
            'batch_id' => ['Batch', 'select',
                "SELECT b.batch_id, CONCAT(p.product_name, ' | ', b.batch_number) FROM batch b
                 JOIN products p ON p.product_id = b.product_id ORDER BY p.product_name, b.batch_number"],
            'quantity_available' => ['Quantity available', 'int', 0],
        ],
    ],

    'purchase' => [
        'label' => 'Purchases', 'singular' => 'Purchase', 'pk' => 'purchase_id', 'sort' => ['purchase_id', 'desc'],
        'from'  => 'purchase t JOIN supplier s ON s.supplier_id = t.supplier_id',
        'select' => 't.purchase_id, s.supplier_name, t.purchase_date,
            (SELECT COALESCE(SUM(quantity),0) FROM purchase_details d WHERE d.purchase_id = t.purchase_id) AS total_quantity,
            (SELECT COALESCE(SUM(quantity*unit_cost),0) FROM purchase_details d WHERE d.purchase_id = t.purchase_id) AS total_cost',
        'columns' => [
            'purchase_id' => ['ID', 'int'], 'supplier_name' => ['Supplier', 'text'], 'purchase_date' => ['Date', 'date'],
            'total_quantity' => ['Units', 'int'], 'total_cost' => ['Total cost', 'money'],
        ],
        'search' => ['s.supplier_name', 't.purchase_id'],
        'filters' => [
            'supplier' => ['Supplier', 'select', 't.supplier_id = ?', $supplierList],
            'from' => ['From', 'date', 't.purchase_date >= ?'],
            'to' => ['To', 'date', 't.purchase_date <= ?'],
        ],
        'fields' => [
            'supplier_id' => ['Supplier', 'select', $supplierList],
            'purchase_date' => ['Purchase date', 'date'],
        ],
        'create_url' => 'purchase_new.php', 'view_url' => 'purchase_view.php',
    ],

    'purchase_details' => [
        'label' => 'Purchase lines', 'singular' => 'Purchase line', 'pk' => 'purchase_detail_id', 'sort' => ['purchase_detail_id', 'desc'],
        'from'  => 'purchase_details t JOIN purchase pu ON pu.purchase_id = t.purchase_id
                    JOIN batch b ON b.batch_id = t.batch_id JOIN products p ON p.product_id = b.product_id',
        'select' => 't.purchase_detail_id, t.purchase_id, pu.purchase_date, p.product_name, b.batch_number,
                     t.quantity, t.unit_cost, (t.quantity * t.unit_cost) AS line_total',
        'columns' => [
            'purchase_detail_id' => ['ID', 'int'], 'purchase_id' => ['Purchase', 'int'], 'purchase_date' => ['Date', 'date'],
            'product_name' => ['Product', 'text'], 'batch_number' => ['Batch no.', 'text'],
            'quantity' => ['Qty', 'int'], 'unit_cost' => ['Unit cost', 'money'], 'line_total' => ['Line total', 'money'],
        ],
        'search' => ['p.product_name', 'b.batch_number', 't.purchase_id'],
        'filters' => [
            'product' => ['Product', 'select', 'b.product_id = ?', $productList],
            'from' => ['From', 'date', 'pu.purchase_date >= ?'],
            'to' => ['To', 'date', 'pu.purchase_date <= ?'],
        ],
        'fields' => [
            'purchase_id' => ['Purchase', 'select', $purchaseList],
            'batch_id' => ['Batch', 'select', 'batches'],
            'quantity' => ['Quantity', 'int', 1],
            'unit_cost' => ['Unit cost', 'money'],
        ],
    ],

    'sale' => [
        'label' => 'Sales', 'singular' => 'Sale', 'pk' => 'sale_id', 'sort' => ['sale_id', 'desc'],
        'from'  => 'sale t',
        'select' => 't.sale_id, t.sale_date,
            (SELECT COALESCE(SUM(quantity_sold),0) FROM sale_details d WHERE d.sale_id = t.sale_id) AS items,
            t.total_amount',
        'columns' => [
            'sale_id' => ['ID', 'int'], 'sale_date' => ['Date', 'date'],
            'items' => ['Units', 'int'], 'total_amount' => ['Total', 'money'],
        ],
        'search' => ['t.sale_id',
            "(SELECT GROUP_CONCAT(p.product_name SEPARATOR ' ') FROM sale_details d JOIN batch b ON b.batch_id = d.batch_id
              JOIN products p ON p.product_id = b.product_id WHERE d.sale_id = t.sale_id)"],
        'filters' => [
            'from' => ['From', 'date', 't.sale_date >= ?'],
            'to' => ['To', 'date', 't.sale_date <= ?'],
        ],
        'fields' => ['sale_date' => ['Sale date', 'date']],
        'create_url' => 'sale_new.php', 'view_url' => 'sale_view.php',
    ],

    'sale_details' => [
        'label' => 'Sale lines', 'singular' => 'Sale line', 'pk' => 'sale_detail_id', 'sort' => ['sale_detail_id', 'desc'],
        'from'  => 'sale_details t JOIN sale s ON s.sale_id = t.sale_id
                    JOIN batch b ON b.batch_id = t.batch_id JOIN products p ON p.product_id = b.product_id',
        'select' => 't.sale_detail_id, t.sale_id, s.sale_date, p.product_name, b.batch_number,
                     t.quantity_sold, t.selling_price, (t.quantity_sold * t.selling_price) AS line_total',
        'columns' => [
            'sale_detail_id' => ['ID', 'int'], 'sale_id' => ['Sale', 'int'], 'sale_date' => ['Date', 'date'],
            'product_name' => ['Product', 'text'], 'batch_number' => ['Batch no.', 'text'],
            'quantity_sold' => ['Qty', 'int'], 'selling_price' => ['Price', 'money'], 'line_total' => ['Line total', 'money'],
        ],
        'search' => ['p.product_name', 'b.batch_number', 't.sale_id'],
        'filters' => [
            'product' => ['Product', 'select', 'b.product_id = ?', $productList],
            'from' => ['From', 'date', 's.sale_date >= ?'],
            'to' => ['To', 'date', 's.sale_date <= ?'],
        ],
        'fields' => [
            'sale_id' => ['Sale', 'select', $saleList],
            'batch_id' => ['Batch', 'select', 'batches'],
            'quantity_sold' => ['Quantity sold', 'int', 1],
            'selling_price' => ['Selling price', 'money'],
        ],
    ],
];
