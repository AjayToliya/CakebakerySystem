<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/../includes/dbconnection.php';

$con->query(
    'CREATE TABLE IF NOT EXISTS suggestion_replies (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        message_id INT UNSIGNED NOT NULL,
        admin_id INT UNSIGNED NOT NULL,
        reply_text TEXT NOT NULL,
        replied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_suggestion_reply (message_id),
        KEY suggestion_reply_admin (admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageId = filter_var($_POST['message_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $replyText = trim(is_string($_POST['reply_text'] ?? null) ? $_POST['reply_text'] : '');

    if (!$messageId) {
        $replyNotice = 'Select a valid suggestion to reply to.';
        $replyNoticeType = 'error';
    } elseif ($replyText === '' || mb_strlen($replyText) > 3000) {
        $replyNotice = 'Enter a reply of up to 3,000 characters.';
        $replyNoticeType = 'error';
    } else {
        $check = $con->prepare('SELECT id, name, email FROM contact_messages WHERE id = ? LIMIT 1');
        $check->bind_param('i', $messageId);
        $check->execute();
        $suggestion = $check->get_result()->fetch_assoc();

        if (!$suggestion) {
            $replyNotice = 'That suggestion no longer exists.';
            $replyNoticeType = 'error';
        } else {
            $adminId = (int) ($_SESSION['admin_id'] ?? 0);
            $save = $con->prepare(
                'INSERT INTO suggestion_replies (message_id, admin_id, reply_text)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE reply_text = VALUES(reply_text), admin_id = VALUES(admin_id), replied_at = CURRENT_TIMESTAMP'
            );
            $save->bind_param('iis', $messageId, $adminId, $replyText);
            if ($save->execute()) {
                $sent = bakery_send_mail(
                    $suggestion['email'],
                    'Reply from Sweet Cake Bakery',
                    "Hello {$suggestion['name']},\n\n{$replyText}\n\nYou can also read this reply after signing in at Sweet Cake.\n\n" . BAKERY_ADDRESS
                );
                $replyNotice = $sent
                    ? 'Your reply was saved and emailed to the customer.'
                    : 'Your reply was saved. Email could not be sent from this server. The customer can read it after signing in with the same email.';
                $replyNoticeType = 'success';
            } else {
                $replyNotice = 'The reply could not be saved. Please try again.';
                $replyNoticeType = 'error';
            }
        }
    }
}

$messages = $con->query(
    'SELECT cm.id, cm.name, cm.email, cm.message, cm.received_at,
            sr.reply_text, sr.replied_at
     FROM contact_messages cm
     LEFT JOIN suggestion_replies sr ON sr.message_id = cm.id
     ORDER BY cm.id DESC'
);
$allCount = (int) $con->query('SELECT COUNT(*) AS total FROM contact_messages')->fetch_assoc()['total'];
$repliedCount = (int) $con->query('SELECT COUNT(*) AS total FROM suggestion_replies')->fetch_assoc()['total'];
$pendingCount = max(0, $allCount - $repliedCount);
$activePage = 'messages';
$adminPageTitle = 'Suggestions';
$adminPageSubtitle = 'Review customer ideas and send replies from the bakery team.';
include __DIR__ . '/includes/admin-header.php';
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($replyNotice)): ?>
    <div class="form-notice form-notice-<?= $replyNoticeType === 'success' ? 'success' : 'error' ?>">
        <?= $h($replyNotice) ?>
    </div>
<?php endif; ?>

<section class="stats-grid suggestion-stats">
    <article class="stat-card">
        <span class="stat-icon">✦</span>
        <div class="stat-label">All suggestions</div>
        <div class="stat-value"><?= $allCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">◷</span>
        <div class="stat-label">Needs reply</div>
        <div class="stat-value"><?= $pendingCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">✓</span>
        <div class="stat-label">Replied</div>
        <div class="stat-value"><?= $repliedCount ?></div>
    </article>
    <article class="stat-card">
        <span class="stat-icon">♙</span>
        <div class="stat-label">Today</div>
        <div class="stat-value"><?= (int) $con->query("SELECT COUNT(*) AS total FROM contact_messages WHERE DATE(received_at) = CURDATE()")->fetch_assoc()['total'] ?></div>
    </article>
</section>

<section class="admin-card suggestion-panel">
    <div class="card-heading">
        <div>
            <h2>Customer suggestions</h2>
            <p>Read feedback and respond to individual customers</p>
        </div>
        <span class="status-badge status-neutral"><?= $pendingCount ?> awaiting reply</span>
    </div>
    <div class="order-toolbar">
        <label class="order-search">
            <span aria-hidden="true">⌕</span>
            <input id="suggestion-search" type="search" placeholder="Search name, email, or suggestion">
        </label>
        <label class="order-filter">
            <span>Filter</span>
            <select id="suggestion-filter">
                <option value="all">All suggestions</option>
                <option value="pending">Needs reply</option>
                <option value="replied">Replied</option>
            </select>
        </label>
    </div>
    <div class="table-wrap">
        <table class="suggestion-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Suggestion</th>
                    <th>Received</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="suggestion-table-body">
                <?php if ($messages->num_rows): ?>
                    <?php while ($row = $messages->fetch_assoc()):
                        $isReplied = $row['reply_text'] !== null;
                        $statusClass = $isReplied ? 'status-complete' : 'status-pending';
                        ?>
                        <tr data-status="<?= $isReplied ? 'replied' : 'pending' ?>">
                            <td>
                                <span class="table-primary"><?= $h($row['name']) ?></span>
                                <span class="table-sub"><?= $h($row['email']) ?></span>
                            </td>
                            <td class="suggestion-copy"><?= $h($row['message']) ?></td>
                            <td class="order-date"><?= $h(date('d M Y, h:i A', strtotime($row['received_at']))) ?></td>
                            <td><span class="status-badge <?= $statusClass ?>"><?= $isReplied ? 'Replied' : 'Needs reply' ?></span></td>
                            <td>
                                <button class="suggestion-action" type="button"
                                    data-id="<?= (int) $row['id'] ?>"
                                    data-name="<?= $h($row['name']) ?>"
                                    data-email="<?= $h($row['email']) ?>"
                                    data-message="<?= $h($row['message']) ?>"
                                    data-date="<?= $h(date('d M Y, h:i A', strtotime($row['received_at']))) ?>"
                                    data-reply="<?= $h($row['reply_text'] ?? '') ?>">•••</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <tr id="suggestion-no-results" hidden>
                        <td colspan="5" class="empty-state">No suggestions match your search.</td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-state">No customer suggestions have arrived yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="order-footer">
        <p>Showing <strong id="suggestion-visible-count"><?= $allCount ?></strong> suggestions</p>
        <div class="pagination" aria-label="Suggestion pages">
            <button id="suggestion-prev" type="button" aria-label="Previous page">‹</button>
            <button id="suggestion-page" type="button" class="active" aria-current="page">1</button>
            <button id="suggestion-next" type="button" aria-label="Next page">›</button>
        </div>
    </div>
</section>

<div class="order-modal-backdrop" id="suggestion-modal" hidden>
    <section class="order-modal suggestion-modal" role="dialog" aria-modal="true" aria-labelledby="suggestion-modal-title">
        <div class="order-modal-header">
            <div>
                <span class="eyebrow">CUSTOMER SUGGESTION</span>
                <h2 id="suggestion-modal-title">Suggestion</h2>
            </div>
            <button class="modal-close" type="button" aria-label="Close suggestion">×</button>
        </div>
        <div class="order-modal-body">
            <div class="suggestion-modal-meta">
                <span id="suggestion-detail-email"></span>
                <span id="suggestion-detail-date"></span>
            </div>
            <blockquote class="suggestion-modal-copy" id="suggestion-detail-message"></blockquote>
            <form method="post" class="suggestion-reply-form">
                <input type="hidden" name="message_id" id="suggestion-message-id">
                <label for="suggestion-reply-text">Reply to customer</label>
                <textarea id="suggestion-reply-text" name="reply_text" maxlength="3000" required></textarea>
                <small><span id="suggestion-reply-count">0</span>/3000 characters</small>
                <div class="order-modal-footer">
                    <button class="admin-action modal-close-action" type="button">Cancel</button>
                    <button class="admin-submit suggestion-send" type="submit">Save reply</button>
                </div>
            </form>
        </div>
    </section>
</div>
<script>
const suggestionSearch = document.querySelector('#suggestion-search');
const suggestionFilter = document.querySelector('#suggestion-filter');
const suggestionRows = [...document.querySelectorAll('#suggestion-table-body tr[data-status]')];
const suggestionNoResults = document.querySelector('#suggestion-no-results');
const suggestionVisibleCount = document.querySelector('#suggestion-visible-count');
const suggestionModal = document.querySelector('#suggestion-modal');
const suggestionReply = document.querySelector('#suggestion-reply-text');
const suggestionReplyCount = document.querySelector('#suggestion-reply-count');

const suggestionPageSize = 6;
let suggestionPage = 1;

function matchedSuggestions() {
    const query = suggestionSearch.value.trim().toLowerCase();
    const filter = suggestionFilter.value;
    return suggestionRows.filter(row => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesFilter = filter === 'all' || row.dataset.status === filter;
        return matchesQuery && matchesFilter;
    });
}

function filterSuggestions() {
    const matched = matchedSuggestions();
    const pages = Math.max(1, Math.ceil(matched.length / suggestionPageSize));
    if (suggestionPage > pages) suggestionPage = pages;
    suggestionRows.forEach(row => { row.hidden = true; });
    matched.forEach((row, index) => {
        row.hidden = index < (suggestionPage - 1) * suggestionPageSize || index >= suggestionPage * suggestionPageSize;
    });
    if (suggestionNoResults) suggestionNoResults.hidden = matched.length !== 0;
    suggestionVisibleCount.textContent = matched.length;
    document.querySelector('#suggestion-page').textContent = suggestionPage + ' / ' + pages;
    document.querySelector('#suggestion-prev').disabled = suggestionPage <= 1;
    document.querySelector('#suggestion-next').disabled = suggestionPage >= pages;
}

suggestionSearch.addEventListener('input', () => { suggestionPage = 1; filterSuggestions(); });
suggestionFilter.addEventListener('change', () => { suggestionPage = 1; filterSuggestions(); });
document.querySelector('#suggestion-prev').addEventListener('click', () => { suggestionPage -= 1; filterSuggestions(); });
document.querySelector('#suggestion-next').addEventListener('click', () => { suggestionPage += 1; filterSuggestions(); });
filterSuggestions();
suggestionReply.addEventListener('input', () => {
    suggestionReplyCount.textContent = suggestionReply.value.length;
});

document.querySelectorAll('.suggestion-action').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelector('#suggestion-modal-title').textContent = button.dataset.name;
        document.querySelector('#suggestion-detail-email').textContent = button.dataset.email;
        document.querySelector('#suggestion-detail-date').textContent = button.dataset.date;
        document.querySelector('#suggestion-detail-message').textContent = button.dataset.message;
        document.querySelector('#suggestion-message-id').value = button.dataset.id;
        suggestionReply.value = button.dataset.reply;
        suggestionReplyCount.textContent = suggestionReply.value.length;
        suggestionModal.hidden = false;
        document.body.classList.add('order-modal-open');
        suggestionReply.focus();
    });
});

function closeSuggestionModal() {
    suggestionModal.hidden = true;
    document.body.classList.remove('order-modal-open');
}

suggestionModal.querySelector('.modal-close').addEventListener('click', closeSuggestionModal);
suggestionModal.querySelector('.modal-close-action').addEventListener('click', closeSuggestionModal);
suggestionModal.addEventListener('click', event => {
    if (event.target === suggestionModal) closeSuggestionModal();
});
</script>
    </div>
</section>
<?php include __DIR__ . '/includes/admin-footer.php'; ?>
