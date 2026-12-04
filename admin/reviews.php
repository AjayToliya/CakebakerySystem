<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$statuses = ['Pending', 'Published', 'Hidden'];
$notice = '';
$noticeType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewId = filter_var($_POST['review_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $_POST['status'] ?? '';
    if (!bakery_csrf_ok()) {
        $notice = 'The form expired. Reload the page and try again.';
        $noticeType = 'error';
    } elseif (!$reviewId || !in_array($status, $statuses, true)) {
        $notice = 'Choose a valid review and status.';
        $noticeType = 'error';
    } else {
        $update = $con->prepare('UPDATE reviews SET status = ? WHERE id = ?');
        $update->bind_param('si', $status, $reviewId);
        $update->execute();
        header('Location: reviews.php?saved=1');
        exit;
    }
}

$reviewQuery = $con->query(
    'SELECT r.id, r.rating, r.review_text, r.status, r.created_at,
            u.first_name, u.last_name, u.email, p.name AS product_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     JOIN products p ON p.id = r.product_id
     ORDER BY r.id DESC'
);
$reviews = $reviewQuery ? $reviewQuery->fetch_all(MYSQLI_ASSOC) : [];
$published = 0;
$pending = 0;
$ratingTotal = 0;
foreach ($reviews as $review) {
    $ratingTotal += (int) $review['rating'];
    if ($review['status'] === 'Published') {
        $published++;
    } elseif ($review['status'] === 'Pending') {
        $pending++;
    }
}
$average = $reviews ? $ratingTotal / count($reviews) : 0;
if (isset($_GET['saved'])) {
    $notice = 'Review status saved. Published reviews show on the cake page.';
}

$activePage = 'reviews';
$adminPageTitle = 'Reviews';
$adminPageSubtitle = 'Customer feedback saved from completed orders.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if ($notice !== ''): ?>
    <div class="form-notice form-notice-<?= $noticeType === 'error' ? 'error' : 'success' ?>"><?= $h($notice) ?></div>
<?php endif; ?>
<section class="stats-grid review-stats">
    <article class="stat-card">
        <span class="stat-icon">★</span>
        <div class="stat-label">Average rating</div>
        <div class="stat-value"><?= number_format($average, 1) ?> <small>/ 5</small></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✦</span>
        <div class="stat-label">Total reviews</div>
        <div class="stat-value"><?= count($reviews) ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✓</span>
        <div class="stat-label">Published</div>
        <div class="stat-value"><?= $published ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">◷</span>
        <div class="stat-label">Awaiting review</div>
        <div class="stat-value"><?= $pending ?></div>
    </article>
</section>

<section class="admin-card review-panel">
    <div class="card-heading">
        <div>
            <h2>Customer reviews</h2>
            <p>Publish a review to show it on the menu, or hide it</p>
        </div>
        <button class="admin-action order-export" id="review-export" type="button">Export reviews</button>
    </div>
    <div class="order-toolbar">
        <label class="order-search">
            <span aria-hidden="true">⌕</span>
            <input id="review-search" type="search" placeholder="Search customer or product">
        </label>
        <label class="order-filter">
            <span>Filter</span>
            <select id="review-filter">
                <option value="all">All reviews</option>
                <option value="5">5 stars</option>
                <option value="4">4 stars</option>
                <option value="3">3 stars</option>
                <option value="2">2 stars</option>
                <option value="1">1 star</option>
                <option value="published">Published</option>
                <option value="pending">Pending</option>
                <option value="hidden">Hidden</option>
            </select>
        </label>
    </div>
    <div class="table-wrap">
        <table class="review-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Rating</th>
                    <th>Review</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="review-table-body">
                <?php if (!$reviews): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No reviews yet. Customers can review a cake after its order is marked completed.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($reviews as $review): ?>
                    <?php
                    $statusClass = bakery_status_class($review['status']);
                    $name = $review['first_name'] . ' ' . $review['last_name'];
                    $date = date('d M Y', strtotime($review['created_at']));
                    ?>
                    <tr data-rating="<?= (int) $review['rating'] ?>" data-status="<?= $h(strtolower($review['status'])) ?>">
                        <td>
                            <span class="table-primary"><?= $h($name) ?></span>
                            <span class="table-sub"><?= $h($review['email']) ?></span>
                        </td>
                        <td><span class="review-product"><?= $h($review['product_name']) ?></span></td>
                        <td>
                            <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="<?= $i <= (int) $review['rating'] ? 'star-filled' : 'star-empty' ?>">★</span>
                                <?php endfor; ?>
                            </span>
                            <span class="review-rating"><?= (int) $review['rating'] ?>.0</span>
                        </td>
                        <td class="review-copy"><?= $h($review['review_text']) ?></td>
                        <td class="order-date"><?= $h($date) ?></td>
                        <td>
                            <span class="status-badge <?= $h($statusClass) ?>"><?= $h($review['status']) ?></span>
                            <form class="inline-status" method="post">
                                <input type="hidden" name="csrf" value="<?= $h(bakery_csrf()) ?>">
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <label class="visually-hidden" for="review-status-<?= (int) $review['id'] ?>">Status for <?= $h($name) ?></label>
                                <select id="review-status-<?= (int) $review['id'] ?>" name="status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= $h($status) ?>" <?= $review['status'] === $status ? 'selected' : '' ?>><?= $h($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="admin-action" type="submit">Save</button>
                            </form>
                        </td>
                        <td>
                            <button class="review-action" type="button"
                                data-name="<?= $h($name) ?>"
                                data-product="<?= $h($review['product_name']) ?>"
                                data-rating="<?= (int) $review['rating'] ?>"
                                data-review="<?= $h($review['review_text']) ?>"
                                data-date="<?= $h($date) ?>">•••</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr id="review-no-results" hidden>
                    <td colspan="7" class="empty-state">No reviews match your search.</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="order-footer">
        <p>Showing <strong id="review-visible-count"><?= count($reviews) ?></strong> of <?= count($reviews) ?> reviews</p>
        <div class="pagination" aria-label="Review pages">
            <button id="review-prev" type="button" aria-label="Previous page">‹</button>
            <button id="review-page" type="button" class="active" aria-current="page">1</button>
            <button id="review-next" type="button" aria-label="Next page">›</button>
        </div>
    </div>
</section>

<div class="order-modal-backdrop" id="review-modal" hidden>
    <section class="order-modal" role="dialog" aria-modal="true" aria-labelledby="review-modal-title">
        <div class="order-modal-header">
            <div>
                <span class="eyebrow">REVIEW DETAILS</span>
                <h2 id="review-modal-title">Customer review</h2>
            </div>
            <button class="modal-close" type="button" aria-label="Close review details">×</button>
        </div>
        <div class="order-modal-body">
            <div class="review-modal-meta">
                <div><span>Product</span><strong id="review-detail-product"></strong></div>
                <div><span>Submitted</span><strong id="review-detail-date"></strong></div>
            </div>
            <div class="review-modal-rating" id="review-detail-stars"></div>
            <blockquote class="review-modal-copy" id="review-detail-copy"></blockquote>
        </div>
        <div class="order-modal-footer">
            <button class="admin-action modal-close-action" type="button">Close</button>
        </div>
    </section>
</div>
<script>
const reviewSearch = document.querySelector('#review-search');
const reviewFilter = document.querySelector('#review-filter');
const reviewRows = [...document.querySelectorAll('#review-table-body tr[data-status]')];
const reviewNoResults = document.querySelector('#review-no-results');
const reviewVisibleCount = document.querySelector('#review-visible-count');
const reviewModal = document.querySelector('#review-modal');
const pageSize = 6;
let page = 1;

function matchedReviews() {
    const query = reviewSearch.value.trim().toLowerCase();
    const filter = reviewFilter.value;
    return reviewRows.filter(row => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesFilter = filter === 'all'
            || row.dataset.rating === filter
            || row.dataset.status === filter;
        return matchesQuery && matchesFilter;
    });
}

function filterReviews() {
    const matched = matchedReviews();
    const pages = Math.max(1, Math.ceil(matched.length / pageSize));
    if (page > pages) page = pages;
    reviewRows.forEach(row => { row.hidden = true; });
    matched.forEach((row, index) => {
        row.hidden = index < (page - 1) * pageSize || index >= page * pageSize;
    });
    reviewNoResults.hidden = matched.length !== 0;
    reviewVisibleCount.textContent = matched.length;
    document.querySelector('#review-page').textContent = page + ' / ' + pages;
    document.querySelector('#review-prev').disabled = page <= 1;
    document.querySelector('#review-next').disabled = page >= pages;
}

reviewSearch.addEventListener('input', () => { page = 1; filterReviews(); });
reviewFilter.addEventListener('change', () => { page = 1; filterReviews(); });
document.querySelector('#review-prev').addEventListener('click', () => { page -= 1; filterReviews(); });
document.querySelector('#review-next').addEventListener('click', () => { page += 1; filterReviews(); });
filterReviews();

document.querySelectorAll('.review-action').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelector('#review-modal-title').textContent = button.dataset.name;
        document.querySelector('#review-detail-product').textContent = button.dataset.product;
        document.querySelector('#review-detail-date').textContent = button.dataset.date;
        document.querySelector('#review-detail-copy').textContent = button.dataset.review;
        const rating = Number(button.dataset.rating);
        document.querySelector('#review-detail-stars').innerHTML =
            Array.from({length: 5}, (_, index) =>
                `<span class="${index < rating ? 'star-filled' : 'star-empty'}">★</span>`
            ).join('') + `<strong>${rating}.0</strong>`;
        reviewModal.hidden = false;
        document.body.classList.add('order-modal-open');
    });
});

function closeReviewModal() {
    reviewModal.hidden = true;
    document.body.classList.remove('order-modal-open');
}

reviewModal.querySelector('.modal-close').addEventListener('click', closeReviewModal);
reviewModal.querySelector('.modal-close-action').addEventListener('click', closeReviewModal);
reviewModal.addEventListener('click', event => {
    if (event.target === reviewModal) closeReviewModal();
});

document.querySelector('#review-export').addEventListener('click', () => {
    const lines = ['Customer,Email,Product,Rating,Review,Date,Status'];
    matchedReviews().forEach(row => {
        const cells = [...row.querySelectorAll('td')];
        const values = [
            cells[0].querySelector('.table-primary').textContent,
            cells[0].querySelector('.table-sub').textContent,
            cells[1].textContent.trim(),
            cells[2].querySelector('.review-rating').textContent,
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
    link.download = 'sweet-cake-reviews.csv';
    link.click();
    URL.revokeObjectURL(url);
});
</script>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
