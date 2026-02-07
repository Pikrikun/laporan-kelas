<?php 
require_once 'config.php';

// Ambil parameter bulan dan tahun dari URL
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

// Validasi bulan
if ($bulan < 0 || $bulan > 12) $bulan = date('n');
if ($tahun < 2023 || $tahun > date('Y') + 1) $tahun = date('Y');

// Fungsi hitung saldo kas
function hitungSaldoKas() {
    $db = getDB();
    
    // Hitung total pembayaran aktual dari checklist
    $stmt = $db->query("
        SELECT SUM(minggu_1 + minggu_2 + minggu_3 + minggu_4) as total_minggu 
        FROM pembayaran_kas
    ");
    $total_minggu = $stmt->fetchColumn() ?: 0;
    $total_pemasukan = $total_minggu * 5000;
    
    // Hitung total pengeluaran
    $stmt = $db->query("SELECT SUM(jumlah) as total_pengeluaran FROM pengeluaran");
    $total_pengeluaran = $stmt->fetchColumn() ?: 0;
    
    // Saldo = Pemasukan Aktual - Pengeluaran
    return $total_pemasukan - $total_pengeluaran;
}

// Koneksi database
$db = getDB();

// Hitung saldo
$saldo = hitungSaldoKas();

// Hitung total mahasiswa
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'");
$total_mhs = $stmt->fetchColumn();

// Hitung total pengeluaran untuk footer
$stmt = $db->query("SELECT SUM(jumlah) FROM pengeluaran");
$total_keluar = $stmt->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kas Kelas - Transparansi Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { 
            background-color: #f8f9fa; 
            padding-top: 20px;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }
        .card-header {
            border-radius: 10px 10px 0 0 !important;
        }
        .status-paid { color: #28a745; }
        .status-unpaid { color: #dc3545; }
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        .login-btn {
            position: absolute;
            top: 20px;
            right: 20px;
        }
        .filter-card {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header dengan Filter -->
        <div class="header text-center position-relative">
            <a href="login.php" class="btn btn-light login-btn">
                <i class="bi bi-box-arrow-in-right"></i> Login Bendahara
            </a>
            <h1><i class="bi bi-cash-stack"></i> SISTEM KAS KELAS</h1>
            <p class="lead">Transparansi Keuangan Kelas - Semua Mahasiswa Bisa Lihat</p>
            
            <!-- Filter Bulan -->
            <div class="row justify-content-center mt-3">
                <div class="col-md-8">
                    <div class="card filter-card">
                        <div class="card-body py-2">
                            <form method="GET" class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label text-white small mb-1">Tahun</label>
                                    <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <?php for ($i = date('Y')-1; $i <= date('Y')+1; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $i == $tahun ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label text-white small mb-1">Bulan</label>
                                    <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="0">Semua Bulan</option>
                                        <?php foreach ($bulan_indonesia as $num => $nama): ?>
                                        <option value="<?php echo $num; ?>" <?php echo $num == $bulan ? 'selected' : ''; ?>>
                                            <?php echo $nama; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <?php if ($bulan != date('n') || $tahun != date('Y')): ?>
                                    <a href="index.php" class="btn btn-warning btn-sm w-100 mt-2">
                                        <i class="bi bi-calendar-week"></i> Bulan Ini
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistik Kas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h5><i class="bi bi-people"></i> Total Mahasiswa</h5>
                        <h2><?php echo $total_mhs; ?></h2>
                        <p class="mb-0">Anggota kelas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h5><i class="bi bi-cash-coin"></i> Saldo Kas</h5>
                        <h2>Rp <?php echo number_format($saldo, 0, ',', '.'); ?></h2>
                        <p class="mb-0">Saldo aktual</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h5><i class="bi bi-calendar-month"></i> Periode</h5>
                        <?php if ($bulan == 0): ?>
                            <h2>Semua Bulan</h2>
                            <p class="mb-0">Tahun: <?php echo $tahun; ?></p>
                        <?php else: ?>
                            <h2><?php echo $bulan_indonesia[$bulan]; ?> <?php echo $tahun; ?></h2>
                            <p class="mb-0">Iuran: Rp 5.000/minggu</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Checklist Pembayaran -->
        <div class="card mb-4">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="bi bi-check2-circle"></i> 
                    Status Pembayaran Kas 
                    <?php if ($bulan == 0): ?>
                        Tahun <?php echo $tahun; ?>
                    <?php else: ?>
                        <?php echo $bulan_indonesia[$bulan]; ?> <?php echo $tahun; ?>
                    <?php endif; ?>
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <?php if ($bulan != 0): ?>
                                    <th class="text-center">Minggu 1</th>
                                    <th class="text-center">Minggu 2</th>
                                    <th class="text-center">Minggu 3</th>
                                    <th class="text-center">Minggu 4</th>
                                <?php else: ?>
                                    <th colspan="4" class="text-center">Total Pembayaran</th>
                                <?php endif; ?>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Ambil semua mahasiswa
                            $stmt = $db->query("SELECT u.id, u.nim, u.nama FROM users u WHERE u.role = 'mahasiswa' ORDER BY u.nim");
                            $mahasiswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            $no = 1;
                            foreach ($mahasiswa as $mhs):
                                // Untuk filter semua bulan
                                if ($bulan == 0) {
                                    // Total semua bulan dalam tahun yang dipilih
                                    $stmt = $db->prepare("
                                        SELECT SUM(pk.minggu_1 + pk.minggu_2 + pk.minggu_3 + pk.minggu_4) as total_minggu
                                        FROM pembayaran_kas pk
                                        JOIN bulan_kas bk ON pk.bulan_kas_id = bk.id
                                        WHERE pk.user_id = ? AND bk.tahun = ?
                                    ");
                                    $stmt->execute([$mhs['id'], $tahun]);
                                    $total_minggu = $stmt->fetchColumn() ?: 0;
                                    
                                    $total_bayar = $total_minggu * 5000;
                                    $status = 'Total';
                                    
                                } else {
                                    // Ambil bulan kas yang dipilih
                                    $stmt = $db->prepare("SELECT id FROM bulan_kas WHERE tahun = ? AND bulan = ?");
                                    $stmt->execute([$tahun, $bulan]);
                                    $bulan_kas = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    $pembayaran = null;
                                    if ($bulan_kas) {
                                        $stmt = $db->prepare("SELECT * FROM pembayaran_kas WHERE user_id = ? AND bulan_kas_id = ?");
                                        $stmt->execute([$mhs['id'], $bulan_kas['id']]);
                                        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);
                                    }
                                    
                                    $minggu_1 = $pembayaran ? $pembayaran['minggu_1'] : 0;
                                    $minggu_2 = $pembayaran ? $pembayaran['minggu_2'] : 0;
                                    $minggu_3 = $pembayaran ? $pembayaran['minggu_3'] : 0;
                                    $minggu_4 = $pembayaran ? $pembayaran['minggu_4'] : 0;
                                    
                                    $total_minggu = $minggu_1 + $minggu_2 + $minggu_3 + $minggu_4;
                                    $total_bayar = $total_minggu * 5000;
                                    $status = $total_minggu == 4 ? 'Lunas' : ($total_minggu > 0 ? 'Sebagian' : 'Belum Bayar');
                                }
                                
                                $status_class = '';
                                if ($bulan != 0) {
                                    $status_class = $total_minggu == 4 ? 'bg-success' : ($total_minggu > 0 ? 'bg-warning' : 'bg-danger');
                                } else {
                                    $status_class = 'bg-info';
                                }
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($mhs['nim']); ?></td>
                                <td><?php echo htmlspecialchars($mhs['nama']); ?></td>
                                
                                <?php if ($bulan == 0): ?>
                                    <td colspan="4" class="text-center">
                                        <span class="badge bg-info">
                                            <?php echo $total_minggu; ?> minggu
                                            (Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?>)
                                        </span>
                                    </td>
                                <?php else: ?>
                                    <td class="text-center"><?php echo $minggu_1 ? '✅' : '❌'; ?></td>
                                    <td class="text-center"><?php echo $minggu_2 ? '✅' : '❌'; ?></td>
                                    <td class="text-center"><?php echo $minggu_3 ? '✅' : '❌'; ?></td>
                                    <td class="text-center"><?php echo $minggu_4 ? '✅' : '❌'; ?></td>
                                <?php endif; ?>
                                
                                <td class="text-center">
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo $status; ?>
                                        <?php if ($bulan != 0 && $total_minggu > 0): ?>
                                            (Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?>)
                                        <?php endif; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Keterangan:</strong> 
                    <?php if ($bulan == 0): ?>
                        Menampilkan total pembayaran semua bulan tahun <?php echo $tahun; ?>. Pilih bulan spesifik untuk melihat detail per minggu.
                    <?php else: ?>
                        ✅ = Sudah bayar (Rp 5.000), ❌ = Belum bayar
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Riwayat Pengeluaran -->
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h4 class="mb-0"><i class="bi bi-receipt"></i> Riwayat Pengeluaran Kas</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan Pengeluaran</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $db->query("SELECT * FROM pengeluaran ORDER BY tanggal DESC LIMIT 15");
                            $pengeluaran = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (empty($pengeluaran)):
                            ?>
                            <tr>
                                <td colspan="3" class="text-center">Belum ada pengeluaran</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($pengeluaran as $p): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($p['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($p['keterangan']); ?></td>
                                    <td class="text-end text-danger fw-bold">
                                        Rp <?php echo number_format($p['jumlah'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-dark">
                                <td colspan="2" class="text-end"><strong>Total Pengeluaran:</strong></td>
                                <td class="text-end text-white fw-bold">
                                    Rp <?php echo number_format($total_keluar, 0, ',', '.'); ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-4 text-center text-muted">
            <p>Sistem Transparansi Kas Kelas &copy; <?php echo date('Y'); ?></p>
            <p class="small">Data diperbarui otomatis oleh bendahara</p>
            <p class="small">Saldo dihitung berdasarkan: (Total Checklist × Rp 5.000) - Total Pengeluaran</p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto refresh setiap 30 detik
        setTimeout(function(){
            location.reload();
        }, 30000);
    </script>
</body>
</html>