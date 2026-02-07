<?php
// Tentukan halaman aktif berdasarkan nama file
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidebar Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #2c3e50;
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            border-left: 4px solid transparent;
            text-decoration: none;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            border-left: 4px solid #3498db;
            color: white;
        }
        .sidebar .nav-link.active {
            background: #34495e;
            border-left: 4px solid #2ecc71;
            color: white;
        }
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="col-md-3 col-lg-2 sidebar p-0">
        <div class="p-3 text-white">
            <h4 class="mb-4">
                <i class="bi bi-cash-stack"></i> Kas Kelas
            </h4>
            <div class="mb-4">
                <div class="small">Bendahara</div>
                <div class="fw-bold"><?php echo isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Admin'; ?></div>
            </div>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="index.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link <?php echo ($current_page == 'kas.php') ? 'active' : ''; ?>" href="kas.php">
                <i class="bi bi-calendar-check"></i> Kelola Kas
            </a>
            <a class="nav-link <?php echo ($current_page == 'pengeluaran.php') ? 'active' : ''; ?>" href="pengeluaran.php">
                <i class="bi bi-cash-coin"></i> Pengeluaran
            </a>
            <a class="nav-link <?php echo ($current_page == 'rekap.php') ? 'active' : ''; ?>" href="rekap.php">
                <i class="bi bi-graph-up"></i> Rekapitulasi
            </a>
            <a class="nav-link <?php echo ($current_page == 'mahasiswa.php') ? 'active' : ''; ?>" href="mahasiswa.php">
                <i class="bi bi-people"></i> Mahasiswa
            </a>
            <a class="nav-link" href="../index.php" target="_blank">
                <i class="bi bi-eye"></i> Lihat Publik
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>