<?php
require_once '../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$db = getDB();
$action = $_GET['action'] ?? 'view';
$message = '';

// Proses tambah mahasiswa
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'tambah') {
    $nim = $_POST['nim'];
    $nama = $_POST['nama'];
    $password = password_hash('mhs123', PASSWORD_DEFAULT);
    
    try {
        $stmt = $db->prepare("INSERT INTO users (nim, nama, password, role) VALUES (?, ?, ?, 'mahasiswa')");
        $stmt->execute([$nim, $nama, $password]);
        $message = '<div class="alert alert-success">Mahasiswa berhasil ditambahkan!</div>';
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">NIM sudah terdaftar!</div>';
    }
}

// Proses hapus mahasiswa
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $db->prepare("DELETE FROM users WHERE id = ? AND role = 'mahasiswa'")->execute([$id]);
    $message = '<div class="alert alert-success">Mahasiswa berhasil dihapus!</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa - Bendahara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 p-4">
                <h2><i class="bi bi-people"></i> Data Mahasiswa</h2>
                
                <?php echo $message; ?>
                
                <?php if ($action == 'tambah'): ?>
                <!-- Form Tambah Mahasiswa -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Tambah Mahasiswa Baru</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nim" class="form-label">NIM</label>
                                    <input type="text" class="form-control" id="nim" 
                                           name="nim" required placeholder="Contoh: 21101129">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="nama" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama" 
                                           name="nama" required placeholder="Nama mahasiswa">
                                </div>
                            </div>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Password default: <strong>mhs123</strong> (bisa diganti oleh mahasiswa jika diperlukan)
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Mahasiswa
                            </button>
                            <a href="mahasiswa.php" class="btn btn-secondary">Batal</a>
                        </form>
                    </div>
                </div>
                
                <?php else: ?>
                <!-- Daftar Mahasiswa -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Daftar Mahasiswa (<?php 
                            $stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'");
                            echo $stmt->fetchColumn();
                        ?> orang)</h5>
                        <a href="mahasiswa.php?action=tambah" class="btn btn-success btn-sm">
                            <i class="bi bi-person-plus"></i> Tambah Mahasiswa
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>NIM</th>
                                        <th>Nama</th>
                                        <th>Tanggal Daftar</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $db->query("SELECT * FROM users WHERE role = 'mahasiswa' ORDER BY nim");
                                    $mahasiswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    if (empty($mahasiswa)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center">Belum ada data mahasiswa</td>
                                        </tr>
                                    <?php else: 
                                        $no = 1;
                                        foreach ($mahasiswa as $mhs): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($mhs['nim']); ?></td>
                                            <td><?php echo htmlspecialchars($mhs['nama']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($mhs['created_at'])); ?></td>
                                            <td class="text-center">
                                                <a href="mahasiswa.php?hapus=<?php echo $mhs['id']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('Hapus mahasiswa <?php echo $mhs['nama']; ?>?')">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Info -->
                <div class="alert alert-info">
                    <h6><i class="bi bi-info-circle"></i> Informasi:</h6>
                    <ul class="mb-0">
                        <li>Total 28 mahasiswa untuk satu kelas</li>
                        <li>Mahasiswa tidak perlu login untuk melihat transparansi kas</li>
                        <li>Password default untuk semua mahasiswa: <strong>mhs123</strong></li>
                        <li>Hapus hanya untuk mahasiswa yang sudah tidak aktif</li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>