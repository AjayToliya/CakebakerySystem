<?php

const BAKERY_PHONE = '+91 98765 43210';
const BAKERY_EMAIL = 'info@cakebakery.com';
const BAKERY_ADDRESS = '#890 Bakery Street, Mumbai, India';
const BAKERY_HOURS = 'Mon–Fri: 8am – 8pm, Sat: 9am – 4pm, Sun: Closed';

function bakery_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function bakery_csrf(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function bakery_csrf_ok(): bool
{
    $token = $_POST['csrf'] ?? '';

    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function bakery_safe_return(string $return, string $fallback = 'menu.php'): string
{
    $return = str_replace(["\r", "\n"], '', $return);
    if (!preg_match('#\A[a-z0-9][a-z0-9._?=&%-]*\z#i', $return) || str_contains($return, '..')) {
        return $fallback;
    }

    return $return;
}

function bakery_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function bakery_send_mail(string $to, string $subject, string $body): bool
{
    global $con;
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = "From: Sweet Cake <" . BAKERY_EMAIL . ">\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $sent = @mail($to, $subject, $body, $headers);
    if ($sent) {
        return true;
    }

    if ($con instanceof mysqli) {
        $log = $con->prepare('INSERT INTO mail_log (recipient, subject, body) VALUES (?, ?, ?)');
        if ($log) {
            $log->bind_param('sss', $to, $subject, $body);
            $log->execute();
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['mail_preview'] = 'Email could not be sent from this server. A copy was saved. To: ' . $to . '. Subject: ' . $subject;
    }

    return false;
}

function bakery_status_class(string $status): string
{
    return match ($status) {
        'Pending' => 'status-pending',
        'Preparing' => 'status-preparing',
        'Out for delivery' => 'status-delivery',
        'Completed', 'Published' => 'status-complete',
        'Cancelled' => 'status-cancelled',
        default => 'status-neutral',
    };
}

function bakery_save_image(array $image, string $relativeDirectory): array
{
    if (($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => '', 'error' => 'Choose a photo to print on this cake.'];
    }
    if (($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($image['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['path' => '', 'error' => 'Use a JPG, PNG, or WebP photo smaller than 5 MB.'];
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($image['tmp_name']);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedTypes[$mimeType])) {
        return ['path' => '', 'error' => 'Use a JPG, PNG, or WebP photo.'];
    }

    $directory = dirname(__DIR__) . '/' . $relativeDirectory;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return ['path' => '', 'error' => 'The photo could not be saved. Please try again.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file($image['tmp_name'], $directory . '/' . $filename)) {
        return ['path' => '', 'error' => 'The photo could not be saved. Please try again.'];
    }

    return ['path' => $relativeDirectory . '/' . $filename, 'error' => ''];
}
