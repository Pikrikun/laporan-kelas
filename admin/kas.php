<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$db = getDB();
$action = $_GET['action'] ?? 'view';
$bulan = $_GET['bulan'] ?? date('n');
$tahun = $_GET['tahun'] ?? date('Y');
$message = '';

// Proses update pembayaran (AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_pembayaran'])) {
    $user_id = $_POST['user_id'];
    $bulan_kas_id = $_POST['bulan_kas_id'];
    $minggu = $_POST['minggu'];
    $status = $_POST['status'];
    
    // Cek apakah sudah ada data
    $stmt = $db->prepare("SELECT id FROM pembayaran_kas WHERE user_id = ? AND bulan_kas_id = ?");
    $stmt->execute([$user_id, $bulan_kas_id]);
    
    if ($stmt->fetch()) {
        // Update
        $sql = "UPDATE pembayaran_kas SET $minggu = ? WHERE user_id = ? AND bulan_kas_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$status, $user_id, $bulan_kas_id]);
    } else {
        // Insert baru
        $sql = "INSERT INTO pembayaran_kas (user_id, bulan_kas_id, $minggu) VALUES (?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->execute([$user_id, $bulan_kas_id, $status]);
    }
    
    echo json_encode(['success' => true]);
    exit();
}

// Ambil data bulan kas
$stmt = $db->prepare("SELECT * FROM bulan_kas WHERE tahun = ? AND bulan = ?");
$stmt->execute([$tahun, $bulan]);
$bulan_kas = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika bulan kas belum ada, buat baru
if (!$bulan_kas && $action == 'kelola') {
    $nama_bulan = $bulan_indonesia[$bulan] . ' ' . $tahun;
    $stmt = $db->prepare("INSERT INTO bulan_kas (tahun, bulan, nama_bulan) VALUES (?, ?, ?)");
    $stmt->execute([$tahun, $bulan, $nama_bulan]);
    
    $stmt = $db->prepare("SELECT * FROM bulan_kas WHERE tahun = ? AND bulan = ?");
    $stmt->execute([$tahun, $bulan]);
    $bulan_kas = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kas - Bendahara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .checklist-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .checklist-btn.paid {
            background-color: #28a745;
            color: white;
            border-color: #28a745;
        }
        .checklist-btn.unpaid {
            background-color: #fff;
            color: #666;
        }
        .checklist-btn:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 p-4">
                <h2><i class="bi bi-calendar-check"></i> Kelola Pembayaran Kas</h2>
                
                <?php echo $message; ?>
                
                <!-- Pilih Bulan -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Pilih Bulan</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="action" value="kelola">
                            <div class="col-md-4">
                                <select name="tahun" class="form-select" onchange="this.form.submit()">
                                    <?php for ($i = date('Y')-1; $i <= date('Y')+1; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $tahun ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="bulan" class="form-select" onchange="this.form.submit()">
                                    <?php foreach ($bulan_indonesia as $num => $nama): ?>
                                    <option value="<?php echo $num; ?>" <?php echo $num == $bulan ? 'selected' : ''; ?>>
                                        <?php echo $nama; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <a href="index.php" class="btn btn-secondary">Kembali</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if ($bulan_kas): ?>
                <!-- Tabel Pembayaran -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Daftar Pembayaran - <?php echo $bulan_kas['nama_bulan']; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>NIM</th>
                                        <th>Nama</th>
                                        <th class="text-center">Minggu 1<br><small>Rp 5.000</small></th>
                                        <th class="text-center">Minggu 2<br><small>Rp 5.000</small></th>
                                        <th class="text-center">Minggu 3<br><small>Rp 5.000</small></th>
                                        <th class="text-center">Minggu 4<br><small>Rp 5.000</small></th>
                                        <th class="text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Ambil semua mahasiswa
                                    $stmt = $db->query("SELECT id, nim, nama FROM users WHERE role = 'mahasiswa' ORDER BY nim");
                                    $mahasiswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    $total_minggu_1 = 0;
                                    $total_minggu_2 = 0;
                                    $total_minggu_3 = 0;
                                    $total_minggu_4 = 0;
                                    
                                    foreach ($mahasiswa as $mhs):
                                        // Ambil data pembayaran
                                        $stmt = $db->prepare("SELECT * FROM pembayaran_kas WHERE user_id = ? AND bulan_kas_id = ?");
                                        $stmt->execute([$mhs['id'], $bulan_kas['id']]);
                                        $pembayaran = $stmt->fetch(PDO::FETCH_ASSOC);
                                        
                                        $minggu_1 = $pembayaran ? $pembayaran['minggu_1'] : 0;
                                        $minggu_2 = $pembayaran ? $pembayaran['minggu_2'] : 0;
                                        $minggu_3 = $pembayaran ? $pembayaran['minggu_3'] : 0;
                                        $minggu_4 = $pembayaran ? $pembayaran['minggu_4'] : 0;
                                        
                                        $total_mhs = $minggu_1 + $minggu_2 + $minggu_3 + $minggu_4;
                                        $total_bayar = $total_mhs * 5000;
                                        
                                        $total_minggu_1 += $minggu_1;
                                        $total_minggu_2 += $minggu_2;
                                        $total_minggu_3 += $minggu_3;
                                        $total_minggu_4 += $minggu_4;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($mhs['nim']); ?></td>
                                        <td><?php echo htmlspecialchars($mhs['nama']); ?></td>
                                        <td class="text-center">
                                            <div class="checklist-btn <?php echo $minggu_1 ? 'paid' : 'unpaid'; ?>" 
                                                 onclick="togglePayment(<?php echo $mhs['id']; ?>, 'minggu_1', <?php echo $minggu_1 ? 0 : 1; ?>)">
                                                <?php echo $minggu_1 ? '✓' : '×'; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="checklist-btn <?php echo $minggu_2 ? 'paid' : 'unpaid'; ?>" 
                                                 onclick="togglePayment(<?php echo $mhs['id']; ?>, 'minggu_2', <?php echo $minggu_2 ? 0 : 1; ?>)">
                                                <?php echo $minggu_2 ? '✓' : '×'; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="checklist-btn <?php echo $minggu_3 ? 'paid' : 'unpaid'; ?>" 
                                                 onclick="togglePayment(<?php echo $mhs['id']; ?>, 'minggu_3', <?php echo $minggu_3 ? 0 : 1; ?>)">
                                                <?php echo $minggu_3 ? '✓' : '×'; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="checklist-btn <?php echo $minggu_4 ? 'paid' : 'unpaid'; ?>" 
                                                 onclick="togglePayment(<?php echo $mhs['id']; ?>, 'minggu_4', <?php echo $minggu_4 ? 0 : 1; ?>)">
                                                <?php echo $minggu_4 ? '✓' : '×'; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?php echo $total_mhs == 4 ? 'bg-success' : ($total_mhs > 0 ? 'bg-warning' : 'bg-danger'); ?>">
                                                Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Total -->
                                    <tr class="table-dark">
                                        <td colspan="2" class="text-end"><strong>TOTAL:</strong></td>
                                        <td class="text-center">
                                            <strong><?php echo $total_minggu_1; ?> orang</strong><br>
                                            <small>Rp <?php echo number_format($total_minggu_1 * 5000, 0, ',', '.'); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <strong><?php echo $total_minggu_2; ?> orang</strong><br>
                                            <small>Rp <?php echo number_format($total_minggu_2 * 5000, 0, ',', '.'); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <strong><?php echo $total_minggu_3; ?> orang</strong><br>
                                            <small>Rp <?php echo number_format($total_minggu_3 * 5000, 0, ',', '.'); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <strong><?php echo $total_minggu_4; ?> orang</strong><br>
                                            <small>Rp <?php echo number_format($total_minggu_4 * 5000, 0, ',', '.'); ?></small>
                                        </td>
                                        <td class="text-center text-white">
                                            <h5 class="mb-0">
                                                Rp <?php echo number_format(($total_minggu_1 + $total_minggu_2 + $total_minggu_3 + $total_minggu_4) * 5000, 0, ',', '.'); ?>
                                            </h5>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Bulan Kas Belum Dibuat</h5>
                    <p>Silakan pilih bulan di atas untuk mulai mengelola pembayaran.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function togglePayment(userId, minggu, status) {
            const formData = new FormData();
            formData.append('update_pembayaran', '1');
            formData.append('user_id', userId);
            formData.append('bulan_kas_id', <?php echo $bulan_kas ? $bulan_kas['id'] : 0; ?>);
            formData.append('minggu', minggu);
            formData.append('status', status);
            
            fetch('kas.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Refresh halaman setelah update
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menyimpan data.');
            });
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>