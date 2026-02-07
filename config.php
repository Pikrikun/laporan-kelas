<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi database SQLite
define('DB_PATH', dirname(__FILE__) . '/kas.db');

// Inisialisasi database jika belum ada
if (!file_exists(DB_PATH)) {
    require_once 'init_db.php';
}

// Fungsi koneksi database
function getDB() {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $db;
    } catch(PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Fungsi redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'bendahara';
}

// Bulan dalam Bahasa Indonesia
$bulan_indonesia = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Bulan singkat
$bulan_singkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

?>

<style>
    @media (max-width: 768px) {
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            width: 250px;
            height: 100vh;
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .main-content {
            margin-left: 0 !important;
        }
        .navbar-toggler {
            display: block !important;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1050;
            background: white;
            border: 1px solid #ddd;
        }
        .menu-text {
            display: inline !important;
        }
        .table-responsive {
            font-size: 14px;
        }
    }
    
    @media (min-width: 769px) {
        .navbar-toggler {
            display: none !important;
        }
    }
</style>