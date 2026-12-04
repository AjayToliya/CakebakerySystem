<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$statuses = ['Pending', 'Preparing', 'Out for delivery', 'Completed', 'Cancelled'];
$notice = '';
$noticeType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $_POST['status'] ?? '';
    if (!bakery_csrf_ok()) {
        $notice = 'The form expired. Reload the page and try again.';
        $noticeType = 'error';
    } elseif (!$orderId || !in_array($status, $statuses, true)) {
        $notice = 'Choose a valid order and status.';
        $noticeType = 'error';
    } else {
        $update = $con->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $update->bind_param('si', $status, $orderId);
        $update->execute();
        if ($update->affected_rows >= 0 && $update->errno === 0) {
            header('Location: orders.php?saved=1');
            exit;
        }
        $notice = 'The order status could not be saved.';
        $noticeType = 'error';
    }
}

$orderQuery = $con->query(
    'SELECT o.id, o.order_code, o.customer_name, o.email, o.mobile, o.address_line, o.city, o.pincode,
            o.delivery_date, o.delivery_slot, o.total, o.status, o.created_at,
            GROUP_CONCAT(CONCAT(oi.quantity, " x ", oi.product_name) ORDER BY oi.id SEPARATOR ", ") AS items,
            COALESCE(SUM(oi.quantity), 0) AS quantity
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     GROUP BY o.id
     ORDER BY o.id DESC'
);
$orders = $orderQuery ? $orderQuery->fetch_all(MYSQLI_ASSOC) : [];
$statusCounts = [
    'all' => count($orders),
    'pending' => 0,
    'preparing' => 0,
    'delivery' => 0,
    'completed' => 0,
];
foreach ($orders as $order) {
    if ($order['status'] === 'Pending') {
        $statusCounts['pending']++;
    } elseif ($order['status'] === 'Preparing') {
        $statusCounts['preparing']++;
    } elseif ($order['status'] === 'Out for delivery') {
        $statusCounts['delivery']++;
    } elseif ($order['status'] === 'Completed') {
        $statusCounts['completed']++;
    }
}

if (isset($_GET['saved'])) {
    $notice = 'Order status saved.';
}

$activePage = 'orders';
$adminPageTitle = 'Order status';
$adminPageSubtitle = 'Real customer orders for Sweet Cake Bakery.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if ($notice !== ''): ?>
    <div class="form-notice form-notice-<?= $noticeType === 'error' ? 'error' : 'success' ?>"><?= $h($notice) ?></div>
<?php endif; ?>
<section class="stats-grid order-stats">
    <article class="stat-card">
        <span class="stat-icon">▤</span>
        <div class="stat-label">All orders</div>
        <div class="stat-value"><?= $statusCounts['all'] ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">◷</span>
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= $statusCounts['pending'] ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">◌</span>
        <div class="stat-label">Preparing</div>
        <div class="stat-value"><?= $statusCounts['preparing'] ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✓</span>
        <div class="stat-label">Completed</div>
        <div class="stat-value"><?= $statusCounts['completed'] ?></div>
    </article>
</section>

<section class="admin-card order-panel">
    <div class="card-heading">
        <div>
            <h2>Customer orders</h2>
            <p>Search live orders and save a new status</p>
        </div>
        <button class="admin-action order-export" type="button">Export list</button>
    </div>
    <div class="order-toolbar">
        <label class="order-search">
            <span aria-hidden="true">⌕</span>
            <input id="order-search" type="search" placeholder="Search order or customer">
        </label>
        <label class="order-filter">
            <span>Status</span>
            <select id="order-status-filter">
                <option value="all">All orders</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $h(strtolower($status)) ?>"><?= $h($status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="table-wrap">
        <table class="order-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="order-table-body">
                <?php if (!$orders): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No customer orders yet. Orders appear here after someone places one from the cart.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $statusClass = bakery_status_class($order['status']);
                    $when = date('d M Y, h:i A', strtotime($order['created_at']));
                    $delivery = date('d M Y', strtotime($order['delivery_date'])) . ' · ' . $order['delivery_slot'];
                    $address = $order['address_line'] . ', ' . $order['city'] . ' ' . $order['pincode'];
                    ?>
                    <tr data-status="<?= $h(strtolower($order['status'])) ?>">
                        <td>
                            <span class="table-primary"><?= $h($order['order_code']) ?></span>
                            <span class="table-sub"><?= (int) $order['quantity'] ?> item<?= (int) $order['quantity'] === 1 ? '' : 's' ?></span>
                        </td>
                        <td>
                            <span class="table-primary"><?= $h($order['customer_name']) ?></span>
                            <span class="table-sub"><?= $h($order['email']) ?></span>
                        </td>
                        <td class="order-items"><?= $h($order['items'] ?: 'No items') ?></td>
                        <td class="order-total">₹<?= number_format((float) $order['total'], 2) ?></td>
                        <td class="order-date"><?= $h($when) ?></td>
                        <td>
                            <span class="status-badge <?= $h($statusClass) ?>"><?= $h($order['status']) ?></span>
                            <form class="inline-status" method="post">
                                <input type="hidden" name="csrf" value="<?= $h(bakery_csrf()) ?>">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <label class="visually-hidden" for="status-<?= (int) $order['id'] ?>">Status for <?= $h($order['order_code']) ?></label>
                                <select id="status-<?= (int) $order['id'] ?>" name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= $h($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= $h($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="admin-action" type="submit">Save</button>
                            </form>
                        </td>
                        <td>
                            <button class="row-action" type="button"
                                title="View order"
                                aria-label="View <?= $h($order['order_code']) ?>"
                                data-order="<?= $h($order['order_code']) ?>"
                                data-customer="<?= $h($order['customer_name']) ?>"
                                data-email="<?= $h($order['email']) ?>"
                                data-items="<?= $h($order['items'] ?: 'No items') ?>"
                                data-total="<?= $h(number_format((float) $order['total'], 2)) ?>"
                                data-date="<?= $h($when) ?>"
                                data-status="<?= $h($order['status']) ?>"
                                data-delivery="<?= $h($delivery) ?>"
                                data-address="<?= $h($address) ?>"
                                data-mobile="<?= $h($order['mobile']) ?>">•••</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr id="order-no-results" hidden>
                    <td colspan="7" class="empty-state">No orders match your search.</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="order-footer">
        <p>Showing <strong id="order-visible-count"><?= count($orders) ?></strong> of <?= count($orders) ?> orders</p>
        <div class="pagination" aria-label="Order pages">
            <button id="order-prev" type="button" aria-label="Previous page">‹</button>
            <button id="order-page" type="button" class="active" aria-current="page">1</button>
            <button id="order-next" type="button" aria-label="Next page">›</button>
        </div>
    </div>
</section>
<div class="order-modal-backdrop" id="order-modal" hidden>
    <section class="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-modal-title">
        <div class="order-modal-header">
            <div>
                <span class="eyebrow">ORDER DETAILS</span>
                <h2 id="order-modal-title">Order</h2>
            </div>
            <button class="modal-close" type="button" aria-label="Close order details">×</button>
        </div>
        <div class="order-modal-body">
            <div class="order-detail-grid">
                <div><span>Customer</span><strong id="detail-customer"></strong></div>
                <div><span>Email</span><strong id="detail-email"></strong></div>
                <div><span>Mobile</span><strong id="detail-mobile"></strong></div>
                <div><span>Order date</span><strong id="detail-date"></strong></div>
                <div><span>Delivery</span><strong id="detail-delivery"></strong></div>
                <div><span>Current status</span><strong id="detail-status"></strong></div>
            </div>
            <div class="order-detail-items">
                <span>Address</span>
                <strong id="detail-address"></strong>
            </div>
            <div class="order-detail-items">
                <span>Items</span>
                <strong id="detail-items"></strong>
            </div>
            <div class="order-detail-total">
                <span>Order total</span>
                <strong id="detail-total"></strong>
            </div>
        </div>
        <div class="order-modal-footer">
            <button class="admin-action modal-close-action" type="button">Close</button>
        </div>
    </section>
</div>
<script>
const orderSearch = document.querySelector('#order-search');
const orderStatus = document.querySelector('#order-status-filter');
const orderRows = [...document.querySelectorAll('#order-table-body tr[data-status]')];
const noResults = document.querySelector('#order-no-results');
const visibleCount = document.querySelector('#order-visible-count');
const orderModal = document.querySelector('#order-modal');
const pageSize = 6;
let page = 1;

function matchedOrders() {
    const query = orderSearch.value.trim().toLowerCase();
    const status = orderStatus.value;
    return orderRows.filter(row => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesStatus = status === 'all' || row.dataset.status === status;
        return matchesQuery && matchesStatus;
    });
}

function filterOrders() {
    const matched = matchedOrders();
    const pages = Math.max(1, Math.ceil(matched.length / pageSize));
    if (page > pages) page = pages;
    orderRows.forEach(row => { row.hidden = true; });
    matched.forEach((row, index) => {
        row.hidden = index < (page - 1) * pageSize || index >= page * pageSize;
    });
    noResults.hidden = matched.length !== 0;
    visibleCount.textContent = matched.length;
    document.querySelector('#order-page').textContent = page + ' / ' + pages;
    document.querySelector('#order-prev').disabled = page <= 1;
    document.querySelector('#order-next').disabled = page >= pages;
}

orderSearch.addEventListener('input', () => { page = 1; filterOrders(); });
orderStatus.addEventListener('change', () => { page = 1; filterOrders(); });
document.querySelector('#order-prev').addEventListener('click', () => { page -= 1; filterOrders(); });
document.querySelector('#order-next').addEventListener('click', () => { page += 1; filterOrders(); });
filterOrders();

document.querySelectorAll('.row-action').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelector('#order-modal-title').textContent = button.dataset.order;
        document.querySelector('#detail-customer').textContent = button.dataset.customer;
        document.querySelector('#detail-email').textContent = button.dataset.email;
        document.querySelector('#detail-mobile').textContent = button.dataset.mobile;
        document.querySelector('#detail-date').textContent = button.dataset.date;
        document.querySelector('#detail-delivery').textContent = button.dataset.delivery;
        document.querySelector('#detail-status').textContent = button.dataset.status;
        document.querySelector('#detail-address').textContent = button.dataset.address;
        document.querySelector('#detail-items').textContent = button.dataset.items;
        document.querySelector('#detail-total').textContent = '₹' + button.dataset.total;
        orderModal.hidden = false;
        document.body.classList.add('order-modal-open');
    });
});

function closeOrderModal() {
    orderModal.hidden = true;
    document.body.classList.remove('order-modal-open');
}

document.querySelector('.modal-close').addEventListener('click', closeOrderModal);
document.querySelector('.modal-close-action').addEventListener('click', closeOrderModal);
orderModal.addEventListener('click', event => {
    if (event.target === orderModal) closeOrderModal();
});

document.querySelector('.order-export').addEventListener('click', () => {
    const lines = ['Order,Customer,Email,Items,Total,Date,Status'];
    matchedOrders().forEach(row => {
        const cells = [...row.querySelectorAll('td')];
        const values = [
            cells[0].querySelector('.table-primary').textContent,
            cells[1].querySelector('.table-primary').textContent,
            cells[1].querySelector('.table-sub').textContent,
            cells[2].textContent.trim(),
            cells[3].textContent.trim(),
            cells[4].textContent.trim(),
            cells[5].querySelector('.status-badge').textContent.trim()
        ];
        lines.push(values.map(value => '"' + value.replace(/"/g, '""') + '"').join(','));
    });
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'sweet-cake-orders.csv';
    link.click();
    URL.revokeObjectURL(url);
});
</script>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
