<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: public/dashboard.php');
    exit;
}
header('Location: public/index.php');
exit;