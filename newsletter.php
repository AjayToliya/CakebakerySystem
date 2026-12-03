<?php
session_start();
require __DIR__ . '/includes/dbconnection.php';

$return = bakery_safe_return($_POST['return'] ?? 'home.php', 'home.php');
$separator = str_contains($return, '?') ? '&' : '?';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !bakery_csrf_ok()) {
    header('Location: ' . $return . $separator . 'newsletter=invalid');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    header('Location: ' . $return . $separator . 'newsletter=invalid');
    exit;
}

$statement = $con->prepare(
    'INSERT INTO subscribers (email) VALUES (?)
     ON DUPLICATE KEY UPDATE email = email'
);
$statement->bind_param('s', $email);
$statement->execute();

header('Location: ' . $return . $separator . 'newsletter=ok');
exit;
