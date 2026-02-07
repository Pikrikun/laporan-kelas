<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$db = getDB();
$action = $_GET['action'] ?? 'view';
$message = '';

// Proses tambah pengeluaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'tambah') {
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $jumlah = $_POST['jumlah'];
    
    $stmt = $db->prepare("INSERT INTO pengeluaran (tanggal, keterangan, jumlah) VALUES (?, ?, ?)");
    if ($stmt->execute([$tanggal, $keterangan, $jumlah])) {
        $message = '<div class="alert alert-success">Pengeluaran berhasil ditambahkan!</div>';
    } else {
        $message = '<div class="alert alert-danger">Gagal menambahkan pengeluaran!</div>';
    }
}

// Proses hapus pengeluaran
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $db->prepare("DELETE FROM pengeluaran WHERE id = ?")->execute([$id]);
    $message = '<div class="alert alert-success">Pengeluaran berhasil dihapus!</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengeluaran Kas - Bendahara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 p-4">
                <h2><i class="bi bi-cash-coin"></i> Pengeluaran Kas</h2>
                
                <?php echo $message; ?>
                
                <?php if ($action == 'tambah'): ?>
                <!-- Form Tambah Pengeluaran -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Tambah Pengeluaran Baru</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tanggal" class="form-label">Tanggal</label>
                                    <input type="date" class="form-control" id="tanggal" 
                                           name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="jumlah" class="form-label">Jumlah (Rp)</label>
                                    <input type="number" class="form-control" id="jumlah" 
                                           name="jumlah" min="1000" step="1000" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan Pengeluaran</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" 
                                          rows="3" required placeholder="Contoh: Beli alat tulis kelas, konsumsi rapat, dll."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Pengeluaran
                            </button>
                            <a href="pengeluaran.php" class="btn btn-secondary">Batal</a>
                        </form>
                    </div>
                </div>
                
                <?php else: ?>
                <!-- Daftar Pengeluaran -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Daftar Pengeluaran Kas</h5>
                        <a href="pengeluaran.php?action=tambah" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-circle"></i> Tambah Pengeluaran
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th class="text-end">Jumlah</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $db->query("SELECT * FROM pengeluaran ORDER BY tanggal DESC");
                                    $pengeluaran = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    if (empty($pengeluaran)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center">Belum ada pengeluaran</td>
                                        </tr>
                                    <?php else: 
                                        $total = 0;
                                        foreach ($pengeluaran as $p): 
                                            $total += $p['jumlah'];
                                    ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($p['tanggal'])); ?></td>
                                            <td><?php echo htmlspecialchars($p['keterangan']); ?></td>
                                            <td class="text-end text-danger fw-bold">
                                                Rp <?php echo number_format($p['jumlah'], 0, ',', '.'); ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="pengeluaran.php?hapus=<?php echo $p['id']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('Hapus pengeluaran ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                        <tr class="table-dark">
                                            <td colspan="2" class="text-end"><strong>Total Pengeluaran:</strong></td>
                                            <td class="text-end text-white fw-bold">
                                                Rp <?php echo number_format($total, 0, ',', '.'); ?>
                                            </td>
                                            <td></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Info -->
                <div class="alert alert-info">
                    <h6><i class="bi bi-info-circle"></i> Catatan:</h6>
                    <ul class="mb-0">
                        <li>Setiap pengeluaran akan langsung muncul di halaman utama</li>
                        <li>Pastikan mengisi keterangan dengan jelas dan rinci</li>
                        <li>Hapus hanya untuk data yang salah input</li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>