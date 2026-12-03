<?php
// Change these values if your MySQL account uses a different username/password.
$con = new mysqli('localhost', 'root', '', 'cakeweb_db');
if ($con->connect_error) {
    http_response_code(500);
    exit('Database connection failed. Import database/cakeweb_db.sql and check includes/dbconnection.php.');
}
$con->set_charset('utf8mb4');
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/schema.php';
bakery_ensure_schema($con);
?>
