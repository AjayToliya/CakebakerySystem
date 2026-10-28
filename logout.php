<?php
session_start();
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['uid'], $_SESSION['uname']);
session_regenerate_id(true);
header('Location: home.php');
exit;
?>
