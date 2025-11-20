<?php
// config.php
session_start();

$host = 'localhost';
$db   = 'qr_dine';
$user = 'root';     // sesuaikan
$pass = '';         // sesuaikan

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('Koneksi gagal: ' . $conn->connect_error);
}

// fungsi helper untuk cek login admin
function require_admin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}
?>
