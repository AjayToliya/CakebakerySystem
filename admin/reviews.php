<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
$activePage = 'reviews';
$adminPageTitle = 'Reviews';
$adminPageSubtitle = 'Customer feedback for Sweet Cake Bakery.';
include __DIR__ . '/includes/admin-header.php';
$reviews = [
    ['name' => 'Priya Sharma', 'email' => 'priya.sharma@example.com', 'product' => 'Black Forest Cake', 'rating' => 5, 'review' => 'The cake looked beautiful and tasted fresh. It was delivered exactly on time for our celebration.', 'date' => '24 Nov 2026', 'status' => 'Published'],
    ['name' => 'Rahul Mehta', 'email' => 'rahul.mehta@example.com', 'product' => 'Chocolate Cake', 'rating' => 4, 'review' => 'Very rich chocolate flavour and generous portion. The box could have been packaged more securely.', 'date' => '23 Nov 2026', 'status' => 'Published'],
    ['name' => 'Anjali Patel', 'email' => 'anjali.patel@example.com', 'product' => 'Red Velvet Cake', 'rating' => 5, 'review' => 'Excellent cream cheese frosting and soft layers. Everyone at the party loved it.', 'date' => '22 Nov 2026', 'status' => 'Published'],
    ['name' => 'Vikas Singh', 'email' => 'vikas.singh@example.com', 'product' => 'Pineapple Cake', 'rating' => 3, 'review' => 'The taste was good, but the cake arrived slightly later than the selected delivery slot.', 'date' => '21 Nov 2026', 'status' => 'Pending'],
    ['name' => 'Neha Gupta', 'email' => 'neha.gupta@example.com', 'product' => 'Custom Photo Cake', 'rating' => 5, 'review' => 'The photo print was clear and the design matched exactly what I requested. Highly recommended.', 'date' => '20 Nov 2026', 'status' => 'Published'],
    ['name' => 'Arjun Nair', 'email' => 'arjun.nair@example.com', 'product' => 'Cup Cakes', 'rating' => 2, 'review' => 'Some cupcakes were dry and the delivery packaging was damaged.', 'date' => '19 Nov 2026', 'status' => 'Hidden'],
];
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$average = array_sum(array_column($reviews, 'rating')) / count($reviews);
?>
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
        <div class="stat-value">4</div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">◷</span>
        <div class="stat-label">Awaiting review</div>
        <div class="stat-value">1</div>
    </article>
</section>

<section class="admin-card review-panel">
    <div class="card-heading">
        <div>
            <h2>Customer reviews</h2>
            <p>Moderate feedback and track customer satisfaction</p>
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
                <option value="published">Published</option>
                <option value="pending">Pending</option>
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
                <?php foreach ($reviews as $review): ?>
                    <?php
                    $statusClass = $review['status'] === 'Published' ? 'status-complete'
                        : ($review['status'] === 'Pending' ? 'status-pending' : 'status-neutral');
                    ?>
                    <tr data-rating="<?= (int) $review['rating'] ?>" data-status="<?= strtolower($h($review['status'])) ?>">
                        <td>
                            <span class="table-primary"><?= $h($review['name']) ?></span>
                            <span class="table-sub"><?= $h($review['email']) ?></span>
                        </td>
                        <td><span class="review-product"><?= $h($review['product']) ?></span></td>
                        <td>
                            <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="<?= $i <= (int) $review['rating'] ? 'star-filled' : 'star-empty' ?>">★</span>
                                <?php endfor; ?>
                            </span>
                            <span class="review-rating"><?= (int) $review['rating'] ?>.0</span>
                        </td>
                        <td class="review-copy"><?= $h($review['review']) ?></td>
                        <td class="order-date"><?= $h($review['date']) ?></td>
                        <td><span class="status-badge <?= $statusClass ?>"><?= $h($review['status']) ?></span></td>
                        <td>
                            <button class="review-action" type="button"
                                data-name="<?= $h($review['name']) ?>"
                                data-product="<?= $h($review['product']) ?>"
                                data-rating="<?= (int) $review['rating'] ?>"
                                data-review="<?= $h($review['review']) ?>"
                                data-date="<?= $h($review['date']) ?>">•••</button>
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
            <button type="button" disabled aria-label="Previous page">‹</button>
            <button type="button" class="active" aria-current="page">1</button>
            <button type="button" disabled aria-label="Next page">›</button>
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

function filterReviews() {
    const query = reviewSearch.value.trim().toLowerCase();
    const filter = reviewFilter.value;
    let visible = 0;

    reviewRows.forEach(row => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesFilter = filter === 'all'
            || row.dataset.rating === filter
            || row.dataset.status === filter;
        const show = matchesQuery && matchesFilter;
        row.hidden = !show;
        if (show) visible++;
    });

    reviewNoResults.hidden = visible !== 0;
    reviewVisibleCount.textContent = visible;
}

reviewSearch.addEventListener('input', filterReviews);
reviewFilter.addEventListener('change', filterReviews);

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
    reviewRows.forEach(row => {
        if (!row.hidden) {
            const cells = [...row.querySelectorAll('td')];
            const values = [
                cells[0].querySelector('.table-primary').textContent,
                cells[0].querySelector('.table-sub').textContent,
                cells[1].textContent.trim(),
                cells[2].querySelector('.review-rating').textContent,
                cells[3].textContent.trim(),
                cells[4].textContent.trim(),
                cells[5].textContent.trim()
            ];
            lines.push(values.map(value => '"' + value.replace(/"/g, '""') + '"').join(','));
        }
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