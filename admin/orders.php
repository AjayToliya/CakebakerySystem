<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
$activePage = 'orders';
$adminPageTitle = 'Order status';
$adminPageSubtitle = 'Order management for Sweet Cake Bakery.';
include __DIR__ . '/includes/admin-header.php';
$orders = [
    ['id' => '#SC-1048', 'customer' => 'Priya Sharma', 'email' => 'priya.sharma@example.com', 'items' => 'Black Forest Cake', 'quantity' => 1, 'total' => 500, 'date' => '24 Nov 2026, 09:30 AM', 'status' => 'Pending'],
    ['id' => '#SC-1047', 'customer' => 'Rahul Mehta', 'email' => 'rahul.mehta@example.com', 'items' => 'Chocolate Cake, Cup Cakes', 'quantity' => 3, 'total' => 1150, 'date' => '24 Nov 2026, 08:15 AM', 'status' => 'Preparing'],
    ['id' => '#SC-1046', 'customer' => 'Anjali Patel', 'email' => 'anjali.patel@example.com', 'items' => 'Red Velvet Cake', 'quantity' => 1, 'total' => 700, 'date' => '23 Nov 2026, 06:42 PM', 'status' => 'Out for delivery'],
    ['id' => '#SC-1045', 'customer' => 'Vikas Singh', 'email' => 'vikas.singh@example.com', 'items' => 'Pineapple Cake', 'quantity' => 2, 'total' => 900, 'date' => '23 Nov 2026, 03:20 PM', 'status' => 'Completed'],
    ['id' => '#SC-1044', 'customer' => 'Neha Gupta', 'email' => 'neha.gupta@example.com', 'items' => 'Custom Photo Cake', 'quantity' => 1, 'total' => 800, 'date' => '23 Nov 2026, 12:05 PM', 'status' => 'Completed'],
    ['id' => '#SC-1043', 'customer' => 'Arjun Nair', 'email' => 'arjun.nair@example.com', 'items' => 'Cup Cakes', 'quantity' => 4, 'total' => 1000, 'date' => '22 Nov 2026, 05:35 PM', 'status' => 'Cancelled'],
];
$statusCounts = [
    'all' => count($orders),
    'pending' => 1,
    'preparing' => 1,
    'delivery' => 1,
    'completed' => 2,
];
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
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
            <p>Review, search, and update recent bakery orders</p>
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
                <option value="pending">Pending</option>
                <option value="preparing">Preparing</option>
                <option value="out for delivery">Out for delivery</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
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
                <?php foreach ($orders as $order): ?>
                    <?php
                    $statusClass = 'status-neutral';
                    if ($order['status'] === 'Pending') $statusClass = 'status-pending';
                    if ($order['status'] === 'Preparing') $statusClass = 'status-preparing';
                    if ($order['status'] === 'Out for delivery') $statusClass = 'status-delivery';
                    if ($order['status'] === 'Completed') $statusClass = 'status-complete';
                    if ($order['status'] === 'Cancelled') $statusClass = 'status-cancelled';
                    ?>
                    <tr data-status="<?= strtolower($h($order['status'])) ?>">
                        <td>
                            <span class="table-primary"><?= $h($order['id']) ?></span>
                            <span class="table-sub"><?= (int) $order['quantity'] ?> item<?= $order['quantity'] === 1 ? '' : 's' ?></span>
                        </td>
                        <td>
                            <span class="table-primary"><?= $h($order['customer']) ?></span>
                            <span class="table-sub"><?= $h($order['email']) ?></span>
                        </td>
                        <td class="order-items"><?= $h($order['items']) ?></td>
                        <td class="order-total">₹<?= number_format((float) $order['total'], 2) ?></td>
                        <td class="order-date"><?= $h($order['date']) ?></td>
                        <td><span class="status-badge <?= $statusClass ?>"><?= $h($order['status']) ?></span></td>
                        <td>
                            <button class="row-action" type="button"
                                title="View order"
                                aria-label="View <?= $h($order['id']) ?>"
                                data-order="<?= $h($order['id']) ?>"
                                data-customer="<?= $h($order['customer']) ?>"
                                data-email="<?= $h($order['email']) ?>"
                                data-items="<?= $h($order['items']) ?>"
                                data-total="<?= $h(number_format((float) $order['total'], 2)) ?>"
                                data-date="<?= $h($order['date']) ?>"
                                data-status="<?= $h($order['status']) ?>">•••</button>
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
            <button type="button" disabled aria-label="Previous page">‹</button>
            <button type="button" class="active" aria-current="page">1</button>
            <button type="button" disabled aria-label="Next page">›</button>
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
                <div><span>Order date</span><strong id="detail-date"></strong></div>
                <div><span>Current status</span><strong id="detail-status"></strong></div>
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

function filterOrders() {
    const query = orderSearch.value.trim().toLowerCase();
    const status = orderStatus.value;
    let visible = 0;

    orderRows.forEach(row => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesStatus = status === 'all' || row.dataset.status === status;
        const show = matchesQuery && matchesStatus;
        row.hidden = !show;
        if (show) visible++;
    });

    noResults.hidden = visible !== 0;
    visibleCount.textContent = visible;
}

orderSearch.addEventListener('input', filterOrders);
orderStatus.addEventListener('change', filterOrders);

document.querySelectorAll('.row-action').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelector('#order-modal-title').textContent = button.dataset.order;
        document.querySelector('#detail-customer').textContent = button.dataset.customer;
        document.querySelector('#detail-email').textContent = button.dataset.email;
        document.querySelector('#detail-date').textContent = button.dataset.date;
        document.querySelector('#detail-status').textContent = button.dataset.status;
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
    orderRows.forEach(row => {
        if (!row.hidden) {
            const cells = [...row.querySelectorAll('td')];
            const values = [
                cells[0].querySelector('.table-primary').textContent,
                cells[1].querySelector('.table-primary').textContent,
                cells[1].querySelector('.table-sub').textContent,
                cells[2].textContent,
                cells[3].textContent,
                cells[4].textContent,
                cells[5].textContent.trim()
            ];
            lines.push(values.map(value => '"' + value.replace(/"/g, '""') + '"').join(','));
        }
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