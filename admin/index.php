<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$db = getDB();

// Hitung statistik berdasarkan data aktual
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'");
$total_mahasiswa = $stmt->fetchColumn();

$stmt = $db->query("SELECT SUM(jumlah) FROM pengeluaran");
$total_pengeluaran = $stmt->fetchColumn() ?: 0;

// Hitung total pemasukan aktual dari checklist
$stmt = $db->query("
    SELECT SUM(minggu_1 + minggu_2 + minggu_3 + minggu_4) as total_minggu 
    FROM pembayaran_kas
");
$total_minggu = $stmt->fetchColumn() ?: 0;
$total_pemasukan = $total_minggu * 5000;

$saldo = $total_pemasukan - $total_pengeluaran;

// Ambil bulan aktif
$current_year = date('Y');
$current_month = date('n');
$stmt = $db->prepare("SELECT * FROM bulan_kas WHERE tahun = ? AND bulan = ?");
$stmt->execute([$current_year, $current_month]);
$bulan_aktif = $stmt->fetch(PDO::FETCH_ASSOC);

// Hitung pembayaran bulan ini
$pembayaran_lunas = 0;
$pembayaran_sebagian = 0;
$pembayaran_belum = 0;

if ($bulan_aktif) {
    $stmt = $db->prepare("
        SELECT 
            SUM(minggu_1 + minggu_2 + minggu_3 + minggu_4) as total_minggu
        FROM pembayaran_kas 
        WHERE bulan_kas_id = ?
        GROUP BY user_id
    ");
    $stmt->execute([$bulan_aktif['id']]);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($results as $total) {
        if ($total == 4) $pembayaran_lunas++;
        elseif ($total > 0) $pembayaran_sebagian++;
        else $pembayaran_belum++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Bendahara - Kas Kelas</title>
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
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            border-left: 4px solid #3498db;
        }
        .sidebar .nav-link.active {
            background: #34495e;
            border-left: 4px solid #2ecc71;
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
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3 text-white">
                    <h4 class="mb-4">
                        <i class="bi bi-cash-stack"></i> Kas Kelas
                    </h4>
                    <div class="mb-4">
                        <div class="small">Bendahara</div>
                        <div class="fw-bold"><?php echo $_SESSION['nama']; ?></div>
                    </div>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link active" href="index.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="kas.php">
                        <i class="bi bi-calendar-check"></i> Kelola Kas
                    </a>
                    <a class="nav-link" href="pengeluaran.php">
                        <i class="bi bi-cash-coin"></i> Pengeluaran
                    </a>
                    <a class="nav-link" href="rekap.php">
                        <i class="bi bi-graph-up"></i> Rekapitulasi
                    </a>
                    <a class="nav-link" href="mahasiswa.php">
                        <i class="bi bi-people"></i> Mahasiswa
                    </a>
                    <a class="nav-link" href="../logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-speedometer2"></i> Dashboard Bendahara</h2>
                    <a href="../index.php" target="_blank" class="btn btn-outline-primary">
                        <i class="bi bi-eye"></i> Lihat Halaman Mahasiswa
                    </a>
                </div>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Mahasiswa</h6>
                                <h2><?php echo $total_mahasiswa; ?></h2>
                                <small class="opacity-75">Orang</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">Saldo Kas</h6>
                                <h2>Rp <?php echo number_format($saldo, 0, ',', '.'); ?></h2>
                                <small class="opacity-75">Saat ini</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <h6 class="card-title">Pengeluaran</h6>
                                <h2>Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?></h2>
                                <small class="opacity-75">Total keluar</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <h6 class="card-title">Bulan Aktif</h6>
                                <h2><?php echo date('F Y'); ?></h2>
                                <small class="opacity-75"><?php echo $bulan_aktif ? 'Aktif' : 'Belum dibuat'; ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Ringkasan Pembayaran -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-check-circle"></i> Ringkasan Pembayaran <?php echo date('F Y'); ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <div class="p-3 rounded bg-success text-white">
                                            <h3><?php echo $pembayaran_lunas; ?></h3>
                                            <p class="mb-0">Lunas</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 rounded bg-warning">
                                            <h3><?php echo $pembayaran_sebagian; ?></h3>
                                            <p class="mb-0">Sebagian</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 rounded bg-danger text-white">
                                            <h3><?php echo $pembayaran_belum; ?></h3>
                                            <p class="mb-0">Belum Bayar</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Aksi Cepat -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-lightning"></i> Aksi Cepat</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <a href="kas.php?action=kelola&bulan=<?php echo $current_month; ?>&tahun=<?php echo $current_year; ?>" 
                                   class="btn btn-primary w-100">
                                    <i class="bi bi-pencil-square"></i> Kelola Pembayaran
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="pengeluaran.php?action=tambah" class="btn btn-success w-100">
                                    <i class="bi bi-plus-circle"></i> Tambah Pengeluaran
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="mahasiswa.php?action=tambah" class="btn btn-info w-100">
                                    <i class="bi bi-person-plus"></i> Tambah Mahasiswa
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="rekap.php" class="btn btn-warning w-100">
                                    <i class="bi bi-printer"></i> Laporan Keuangan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Info -->
                <div class="mt-4 alert alert-info">
                    <h5><i class="bi bi-info-circle"></i> Informasi Sistem</h5>
                    <ul class="mb-0">
                        <li>Mahasiswa <strong>tidak perlu login</strong> untuk melihat transparansi kas</li>
                        <li>Halaman utama diperbarui secara real-time</li>
                        <li>Iuran kas: Rp 5.000 per minggu per mahasiswa</li>
                        <li>Setiap perubahan langsung terlihat di halaman utama</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>