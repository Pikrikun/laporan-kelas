<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$db = getDB();

// Hitung statistik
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

// Ambil data pengeluaran per bulan
$stmt = $db->query("
    SELECT 
        strftime('%Y', tanggal) as tahun,
        strftime('%m', tanggal) as bulan,
        SUM(jumlah) as total
    FROM pengeluaran 
    GROUP BY strftime('%Y', tanggal), strftime('%m', tanggal)
    ORDER BY tahun DESC, bulan DESC
");
$pengeluaran_per_bulan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data pemasukan per bulan
$stmt = $db->query("
    SELECT 
        bk.tahun,
        bk.bulan,
        bk.nama_bulan,
        SUM(pk.minggu_1 + pk.minggu_2 + pk.minggu_3 + pk.minggu_4) * 5000 as total_pemasukan
    FROM pembayaran_kas pk
    JOIN bulan_kas bk ON pk.bulan_kas_id = bk.id
    GROUP BY bk.tahun, bk.bulan, bk.nama_bulan
    ORDER BY bk.tahun DESC, bk.bulan DESC
");
$pemasukan_per_bulan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gabungkan data untuk chart
$chart_data = [];
$current_year = date('Y');

for ($i = 1; $i <= 12; $i++) {
    $month_key = $i < 10 ? "0$i" : "$i";
    $chart_data[$month_key] = [
        'bulan' => $bulan_singkat[$i],
        'pemasukan' => 0,
        'pengeluaran' => 0,
        'saldo' => 0
    ];
}

// Isi data pemasukan
foreach ($pemasukan_per_bulan as $data) {
    if ($data['tahun'] == $current_year) {
        $month_key = $data['bulan'] < 10 ? "0{$data['bulan']}" : "{$data['bulan']}";
        $chart_data[$month_key]['pemasukan'] = $data['total_pemasukan'] ?: 0;
    }
}

// Isi data pengeluaran
foreach ($pengeluaran_per_bulan as $data) {
    if ($data['tahun'] == $current_year) {
        $chart_data[$data['bulan']]['pengeluaran'] = $data['total'] ?: 0;
        $chart_data[$data['bulan']]['saldo'] = 
            $chart_data[$data['bulan']]['pemasukan'] - $data['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Kas - Bendahara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @media print {
            .no-print, .sidebar, .navbar-toggler {
                display: none !important;
            }
            .col-md-9, .col-lg-10 {
                flex: 0 0 100%;
                max-width: 100%;
            }
            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }
            .table {
                font-size: 12px;
            }
            h2, h3, h4, h5, h6 {
                page-break-after: avoid;
            }
            .table-dark {
                background-color: #343a40 !important;
                -webkit-print-color-adjust: exact;
            }
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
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
        @media (max-width: 768px) {
            .menu-text {
                display: inline;
            }
            .sidebar {
                position: fixed;
                z-index: 1000;
                width: 250px;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .navbar-toggler {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Toggle Button for Mobile -->
    <button class="navbar-toggler position-fixed d-md-none bg-white" type="button" data-bs-toggle="collapse" 
            data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" 
            aria-label="Toggle navigation" style="top: 10px; left: 10px; z-index: 1050; padding: 5px 10px;">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 pt-3 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <h2><i class="bi bi-graph-up"></i> Rekapitulasi Kas</h2>
                    <div>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="bi bi-printer"></i> Cetak Laporan
                        </button>
                        <a href="index.php" class="btn btn-secondary">Kembali</a>
                    </div>
                </div>
                
                <!-- Kop Surat untuk Cetak -->
                <div class="text-center mb-4 d-none d-print-block">
                    <h3>LAPORAN KEUANGAN KAS KELAS</h3>
                    <h5>Periode: <?php echo date('F Y'); ?></h5>
                    <hr>
                </div>
                
                <!-- Ringkasan Keuangan -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6>Total Pemasukan Aktual</h6>
                                <h3>Rp <?php echo number_format($total_pemasukan, 0, ',', '.'); ?></h3>
                                <small>Berdasarkan <?php echo $total_minggu; ?> checklist × Rp 5.000</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <h6>Total Pengeluaran</h6>
                                <h3>Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?></h3>
                                <small>Total semua pengeluaran</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h6>Saldo Kas</h6>
                                <h3>Rp <?php echo number_format($saldo, 0, ',', '.'); ?></h3>
                                <small>Saldo aktual saat ini</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Grafik Pemasukan dan Pengeluaran -->
                <div class="card mb-4 no-print">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Grafik Pemasukan vs Pengeluaran Tahun <?php echo $current_year; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="pemasukanPengeluaranChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Grafik Saldo -->
                <div class="card mb-4 no-print">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Grafik Saldo Kas Tahun <?php echo $current_year; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="saldoChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Detail Pemasukan per Bulan -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-table"></i> Detail Pemasukan per Bulan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tahun</th>
                                        <th>Bulan</th>
                                        <th class="text-end">Total Checklist</th>
                                        <th class="text-end">Total Pemasukan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pemasukan_per_bulan)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center">Belum ada data pemasukan</td>
                                        </tr>
                                    <?php else: 
                                        $total_checklist_all = 0;
                                        $total_pemasukan_all = 0;
                                        foreach ($pemasukan_per_bulan as $data): 
                                            $total_checklist = ($data['total_pemasukan'] ?: 0) / 5000;
                                            $total_checklist_all += $total_checklist;
                                            $total_pemasukan_all += ($data['total_pemasukan'] ?: 0);
                                    ?>
                                        <tr>
                                            <td><?php echo $data['tahun']; ?></td>
                                            <td><?php echo $data['nama_bulan']; ?></td>
                                            <td class="text-end"><?php echo number_format($total_checklist, 0, ',', '.'); ?></td>
                                            <td class="text-end text-success fw-bold">
                                                Rp <?php echo number_format($data['total_pemasukan'], 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                        <tr class="table-dark">
                                            <td colspan="2" class="text-end"><strong>Total Keseluruhan:</strong></td>
                                            <td class="text-end text-white fw-bold">
                                                <?php echo number_format($total_checklist_all, 0, ',', '.'); ?>
                                            </td>
                                            <td class="text-end text-white fw-bold">
                                                Rp <?php echo number_format($total_pemasukan_all, 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Detail Pengeluaran per Bulan -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-table"></i> Detail Pengeluaran per Bulan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Bulan</th>
                                        <th>Tahun</th>
                                        <th class="text-end">Total Pengeluaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pengeluaran_per_bulan)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center">Belum ada data pengeluaran</td>
                                        </tr>
                                    <?php else: 
                                        foreach ($pengeluaran_per_bulan as $data): 
                                            $nama_bulan = $bulan_indonesia[(int)$data['bulan']];
                                    ?>
                                        <tr>
                                            <td><?php echo $nama_bulan; ?></td>
                                            <td><?php echo $data['tahun']; ?></td>
                                            <td class="text-end text-danger fw-bold">
                                                Rp <?php echo number_format($data['total'], 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                        <tr class="table-dark">
                                            <td colspan="2" class="text-end"><strong>Total Keseluruhan:</strong></td>
                                            <td class="text-end text-white fw-bold">
                                                Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Ringkasan Akhir -->
                <div class="card bg-light">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-file-text"></i> Ringkasan Keuangan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Pemasukan:</h6>
                                <ul>
                                    <li>Total Checklist: <?php echo number_format($total_minggu, 0, ',', '.'); ?></li>
                                    <li>Tarif per Checklist: Rp 5.000</li>
                                    <li>Total Pemasukan: <strong>Rp <?php echo number_format($total_pemasukan, 0, ',', '.'); ?></strong></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Pengeluaran:</h6>
                                <ul>
                                    <li>Total Transaksi: <?php echo count($pengeluaran_per_bulan); ?> bulan</li>
                                    <li>Total Pengeluaran: <strong>Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?></strong></li>
                                </ul>
                            </div>
                        </div>
                        <hr>
                        <div class="text-center">
                            <h4 class="text-primary">
                                SALDO AKHIR: Rp <?php echo number_format($saldo, 0, ',', '.'); ?>
                            </h4>
                            <p class="text-muted">Per <?php echo date('d F Y H:i:s'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Tombol Cetak -->
                <div class="mt-4 text-center no-print">
                    <button onclick="window.print()" class="btn btn-primary btn-lg">
                        <i class="bi bi-printer"></i> Cetak Laporan Lengkap
                    </button>
                    <a href="index.php" class="btn btn-secondary btn-lg">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data untuk chart pemasukan vs pengeluaran
        const bulanLabels = [
            <?php 
            $labels = [];
            foreach ($chart_data as $data) {
                $labels[] = "'{$data['bulan']}'";
            }
            echo implode(', ', $labels);
            ?>
        ];
        
        const pemasukanData = [
            <?php 
            $data_pemasukan = [];
            foreach ($chart_data as $data) {
                $data_pemasukan[] = $data['pemasukan'];
            }
            echo implode(', ', $data_pemasukan);
            ?>
        ];
        
        const pengeluaranData = [
            <?php 
            $data_pengeluaran = [];
            foreach ($chart_data as $data) {
                $data_pengeluaran[] = $data['pengeluaran'];
            }
            echo implode(', ', $data_pengeluaran);
            ?>
        ];
        
        const saldoData = [
            <?php 
            $data_saldo = [];
            foreach ($chart_data as $data) {
                $data_saldo[] = $data['saldo'];
            }
            echo implode(', ', $data_saldo);
            ?>
        ];
        
        // Chart Pemasukan vs Pengeluaran
        const ctx1 = document.getElementById('pemasukanPengeluaranChart').getContext('2d');
        const pemasukanPengeluaranChart = new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: bulanLabels,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: pemasukanData,
                        backgroundColor: 'rgba(40, 167, 69, 0.5)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Pengeluaran',
                        data: pengeluaranData,
                        backgroundColor: 'rgba(220, 53, 69, 0.5)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // Chart Saldo
        const ctx2 = document.getElementById('saldoChart').getContext('2d');
        const saldoChart = new Chart(ctx2, {
            type: 'line',
            data: {
                labels: bulanLabels,
                datasets: [{
                    label: 'Saldo Kas',
                    data: saldoData,
                    backgroundColor: 'rgba(23, 162, 184, 0.2)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Saldo: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
        
        // Sidebar mobile toggle
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.querySelector('.sidebar');
            const toggler = document.querySelector('.navbar-toggler');
            
            toggler.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggler = toggler.contains(event.target);
                
                if (!isClickInsideSidebar && !isClickOnToggler && window.innerWidth < 768) {
                    sidebar.classList.remove('show');
                }
            });
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>