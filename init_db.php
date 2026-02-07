<?php
// File untuk inisialisasi database dan data awal
try {
    $db = new PDO('sqlite:kas.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Buat tabel users
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nim TEXT UNIQUE NOT NULL,
        nama TEXT NOT NULL,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'mahasiswa',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Buat tabel bulan_kas
    $db->exec("CREATE TABLE IF NOT EXISTS bulan_kas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        tahun INTEGER NOT NULL,
        bulan INTEGER NOT NULL,
        nama_bulan TEXT,
        UNIQUE(tahun, bulan)
    )");
    
    // Buat tabel pembayaran_kas
    $db->exec("CREATE TABLE IF NOT EXISTS pembayaran_kas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        bulan_kas_id INTEGER NOT NULL,
        minggu_1 INTEGER DEFAULT 0,
        minggu_2 INTEGER DEFAULT 0,
        minggu_3 INTEGER DEFAULT 0,
        minggu_4 INTEGER DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (bulan_kas_id) REFERENCES bulan_kas(id),
        UNIQUE(user_id, bulan_kas_id)
    )");
    
    // Buat tabel pengeluaran
    $db->exec("CREATE TABLE IF NOT EXISTS pengeluaran (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        tanggal DATE NOT NULL,
        keterangan TEXT NOT NULL,
        jumlah REAL NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Tambah admin default (bendahara)
    $password_hash = password_hash('bendahara123', PASSWORD_DEFAULT); // Password baru
    $db->exec("INSERT OR IGNORE INTO users (nim, nama, password, role) 
           VALUES ('BENDAHARA2024', 'Bendahara Kelas 2024', '$password_hash', 'bendahara')");
    
    // Tambah 28 mahasiswa
    $mahasiswa_contoh = [
        ['21101101', 'Purwa FIkri'],
        ['21101102', 'Budi Wijaya'],
        ['21101103', 'Citra Dewi'],
        ['21101104', 'Dian Pratama'],
        ['21101105', 'Eka Putri'],
        ['21101106', 'Fajar Ramadan'],
        ['21101107', 'Gita Ayu'],
        ['21101108', 'Hendra Kurnia'],
        ['21101109', 'Indra Maulana'],
        ['21101110', 'Joko Susilo'],
        ['21101111', 'Kartika Sari'],
        ['21101112', 'Lukman Hakim'],
        ['21101113', 'Mega Wati'],
        ['21101114', 'Nova Rianti'],
        ['21101115', 'Oki Setiawan'],
        ['21101116', 'Putri Andini'],
        ['21101117', 'Rizky Pratama'],
        ['21101118', 'Sari Dewi'],
        ['21101119', 'Tono Wijaya'],
        ['21101120', 'Umi Kulsum'],
        ['21101121', 'Vino Ginting'],
        ['21101122', 'Wulan Sari'],
        ['21101123', 'Yudi Hartono'],
        ['21101124', 'Zahra Fitri'],
        ['21101125', 'Andi Saputra'],
        ['21101126', 'Bella Nurul'],
        ['21101127', 'Candra Wijaya'],
        ['21101128', 'Dewi Anggraini']
    ];
    
    $stmt = $db->prepare("INSERT OR IGNORE INTO users (nim, nama, password, role) 
                         VALUES (?, ?, ?, 'mahasiswa')");
    
    foreach ($mahasiswa_contoh as $mhs) {
        $pass = password_hash('mhs123', PASSWORD_DEFAULT);
        $stmt->execute([$mhs[0], $mhs[1], $pass]);
    }
    
    // Tambah bulan kas contoh
    $current_year = date('Y');
    $current_month = date('n');
    
    for ($i = 1; $i <= $current_month; $i++) {
        $nama_bulan = $bulan_indonesia[$i] . ' ' . $current_year;
        $db->exec("INSERT OR IGNORE INTO bulan_kas (tahun, bulan, nama_bulan) 
                  VALUES ($current_year, $i, '$nama_bulan')");
    }
    
    echo "<h2>Database berhasil diinisialisasi!</h2>";
    echo "<p>Login sebagai:</p>";
    echo "<ul>";
    echo "<li><strong>Bendahara:</strong> NIM: HANYAADMIN | Password: admin123</li>";
    echo "<li><strong>Mahasiswa:</strong> NIM: 21101101 | Password: mhs123</li>";
    echo "</ul>";
    echo "<a href='index.php'>Kembali ke halaman utama</a>";
    
} catch(PDOException $e) {
    die("Error initializing database: " . $e->getMessage());
}
?>