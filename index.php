<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smti_e_arsip');

$conn = null;

function initDatabase() {
    global $conn;
    
    $conn_temp = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    
    if (!$conn_temp) {
        die("Koneksi gagal: " . mysqli_connect_error());
    }
    
    $create_db = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    mysqli_query($conn_temp, $create_db);
    mysqli_close($conn_temp);
    
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if (!$conn) {
        die("Koneksi ke database gagal: " . mysqli_connect_error());
    }
    
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            nama_lengkap VARCHAR(100) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS kategori (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_kategori VARCHAR(100) NOT NULL,
            deskripsi TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS dokumen (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_dokumen VARCHAR(255) NOT NULL,
            nomor_surat VARCHAR(100),
            asal_dokumen VARCHAR(100),
            tanggal_dokumen DATE NOT NULL,
            jenis_dokumen VARCHAR(50),
            kategori_id INT,
            deskripsi TEXT,
            nama_file VARCHAR(255) NOT NULL,
            ukuran_file INT,
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        )"
    ];
    
    foreach ($tables as $table_query) {
        mysqli_query($conn, $table_query);
    }
    
    $check_admin = mysqli_query($conn, "SELECT * FROM users WHERE username = 'admin'");
    if (mysqli_num_rows($check_admin) == 0) {
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('admin', '$admin_pass', 'Administrator', 'admin')");
    }
    
    $check_kategori = mysqli_query($conn, "SELECT * FROM kategori");
    if (mysqli_num_rows($check_kategori) == 0) {
        $kategori_default = [
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('Surat Masuk', 'Dokumen surat yang masuk')",
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('Surat Keluar', 'Dokumen surat yang keluar')",
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('SK (Surat Keputusan)', 'Surat Keputusan resmi')",
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('Laporan', 'Dokumen laporan')",
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('Lainnya', 'Dokumen lainnya')"
        ];
        
        foreach ($kategori_default as $kat) {
            mysqli_query($conn, $kat);
        }
    }
}

initDatabase();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ?page=login');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ?page=dashboard');
        exit;
    }
}

$page = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? '';

if ($action === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    
    if ($user = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            header('Location: ?page=dashboard');
            exit;
        }
    }
    
    $error_login = "Username atau password salah!";
}

if ($action === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    
    $nama_dokumen = mysqli_real_escape_string($conn, $_POST['nama_dokumen']);
    $nomor_surat = mysqli_real_escape_string($conn, $_POST['nomor_surat']);
    $asal_dokumen = mysqli_real_escape_string($conn, $_POST['asal_dokumen']);
    $tanggal_dokumen = mysqli_real_escape_string($conn, $_POST['tanggal_dokumen']);
    $jenis_dokumen = mysqli_real_escape_string($conn, $_POST['jenis_dokumen']);
    $kategori_id = intval($_POST['kategori_id']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    if (isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] === 0) {
        $file = $_FILES['file_dokumen'];
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'];
        $filename = $file['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '_' . $filename;
            $upload_path = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $ukuran_file = $file['size'];
                $user_id = $_SESSION['user_id'];
                
                $query = "INSERT INTO dokumen (nama_dokumen, nomor_surat, asal_dokumen, tanggal_dokumen, jenis_dokumen, kategori_id, deskripsi, nama_file, ukuran_file, uploaded_by) 
                          VALUES ('$nama_dokumen', '$nomor_surat', '$asal_dokumen', '$tanggal_dokumen', '$jenis_dokumen', $kategori_id, '$deskripsi', '$new_filename', $ukuran_file, $user_id)";
                
                if (mysqli_query($conn, $query)) {
                    $success_msg = "Dokumen berhasil diupload!";
                }
            }
        } else {
            $error_msg = "Format file tidak didukung!";
        }
    }
}

if ($action === 'add_kategori' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $query = "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('$nama_kategori', '$deskripsi')";
    if (mysqli_query($conn, $query)) {
        $success_msg = "Kategori berhasil ditambahkan!";
    }
}

if ($action === 'add_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    $query = "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$username', '$password', '$nama_lengkap', '$role')";
    if (mysqli_query($conn, $query)) {
        $success_msg = "User berhasil ditambahkan!";
    } else {
        $error_msg = "Username sudah digunakan!";
    }
}

if ($action === 'delete_user' && isset($_GET['id'])) {
    requireAdmin();
    $id = intval($_GET['id']);
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $id");
    }
    header('Location: ?page=users');
    exit;
}

if ($action === 'delete_dokumen' && isset($_GET['id'])) {
    requireLogin();
    $id = intval($_GET['id']);
    
    $query = "SELECT nama_file FROM dokumen WHERE id = $id";
    if (!isAdmin()) {
        $query .= " AND uploaded_by = " . $_SESSION['user_id'];
    }
    
    $result = mysqli_query($conn, $query);
    if ($row = mysqli_fetch_assoc($result)) {
        $file_path = 'uploads/' . $row['nama_file'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        mysqli_query($conn, "DELETE FROM dokumen WHERE id = $id");
    }
    
    header('Location: ?page=arsip');
    exit;
}

if ($action === 'download' && isset($_GET['id'])) {
    requireLogin();
    $id = intval($_GET['id']);
    
    $query = "SELECT nama_file, nama_dokumen FROM dokumen WHERE id = $id";
    $result = mysqli_query($conn, $query);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $file_path = 'uploads/' . $row['nama_file'];
        if (file_exists($file_path)) {
            $ext = pathinfo($row['nama_file'], PATHINFO_EXTENSION);
            $download_name = $row['nama_dokumen'];
            
            if ($ext) {
                $ext_with_dot = '.' . $ext;
                $name_lower = strtolower($download_name);
                $ext_lower = strtolower($ext_with_dot);
                
                if (substr($name_lower, -strlen($ext_lower)) !== $ext_lower) {
                    $download_name .= $ext_with_dot;
                }
            }
            
            $mime_type = mime_content_type($file_path);
            header('Content-Type: ' . $mime_type);
            header('Content-Disposition: attachment; filename="' . $download_name . '"');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit;
        }
    }
}

if ($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $user_id = $_SESSION['user_id'];
    $query = "SELECT password FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);
    
    if (password_verify($old_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password = '$hashed' WHERE id = $user_id");
            $success_msg = "Password berhasil diubah!";
        } else {
            $error_msg = "Password baru tidak cocok!";
        }
    } else {
        $error_msg = "Password lama salah!";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Arsip Dokumen - SMK SMTI Makassar</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php if ($page === 'login' && !isLoggedIn()): ?>
    <div class="login-container">
        <div class="login-box">
            <h1>E-Arsip Dokumen</h1>
            <h2>SMK SMTI Makassar</h2>
            <?php if (isset($error_login)): ?>
                <div class="alert error"><?= $error_login ?></div>
            <?php endif; ?>
            <form method="POST" action="?action=login">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-primary">Login</button>
            </form>
            <p class="login-info">Default: username: <strong>admin</strong>, password: <strong>admin123</strong></p>
        </div>
    </div>

<?php else: 
    requireLogin(); 
?>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2>E-Arsip SMK SMTI</h2>
        </div>
        <div class="user-info">
            <p><strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong></p>
            <p class="role"><?= ucfirst($_SESSION['role']) ?></p>
        </div>
        <nav class="sidebar-nav">
            <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="?page=arsip" class="<?= $page === 'arsip' ? 'active' : '' ?>">Arsip Dokumen</a>
            <a href="?page=upload" class="<?= $page === 'upload' ? 'active' : '' ?>">Upload Dokumen</a>
            <?php if (isAdmin()): ?>
                <a href="?page=kategori" class="<?= $page === 'kategori' ? 'active' : '' ?>">Kategori</a>
                <a href="?page=users" class="<?= $page === 'users' ? 'active' : '' ?>">Manajemen User</a>
            <?php endif; ?>
            <a href="?page=profile" class="<?= $page === 'profile' ? 'active' : '' ?>">Profil & Password</a>
            <a href="?action=logout" class="logout">Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <?php if (isset($success_msg)): ?>
            <div class="alert success"><?= $success_msg ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_msg)): ?>
            <div class="alert error"><?= $error_msg ?></div>
        <?php endif; ?>

        <?php if ($page === 'dashboard'): ?>
            <h1>Dashboard</h1>
            
            <?php
            $total_dokumen = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM dokumen"))['total'];
            $total_kategori = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kategori"))['total'];
            $total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
            ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $total_dokumen ?></h3>
                    <p>Total Dokumen</p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_kategori ?></h3>
                    <p>Kategori</p>
                </div>
                <div class="stat-card">
                    <h3><?= $total_users ?></h3>
                    <p>User</p>
                </div>
            </div>
            
            <h2>Dokumen Terbaru</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Dokumen</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Diupload Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT d.*, k.nama_kategori, u.nama_lengkap 
                                  FROM dokumen d 
                                  LEFT JOIN kategori k ON d.kategori_id = k.id 
                                  LEFT JOIN users u ON d.uploaded_by = u.id 
                                  ORDER BY d.created_at DESC LIMIT 5";
                        $result = mysqli_query($conn, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_dokumen']) ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_dokumen'])) ?></td>
                            <td><?= htmlspecialchars($row['nama_lengkap'] ?? '-') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($page === 'arsip'): ?>
            <h1>Arsip Dokumen</h1>
            
            <div class="filter-box">
                <form method="GET" action="" class="filter-form">
                    <input type="hidden" name="page" value="arsip">
                    <input type="text" name="search" placeholder="Cari dokumen..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    <select name="kategori">
                        <option value="">Semua Kategori</option>
                        <?php
                        $kat_result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
                        while ($kat = mysqli_fetch_assoc($kat_result)):
                        ?>
                        <option value="<?= $kat['id'] ?>" <?= (isset($_GET['kategori']) && $_GET['kategori'] == $kat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="date" name="tanggal_dari" value="<?= htmlspecialchars($_GET['tanggal_dari'] ?? '') ?>">
                    <input type="date" name="tanggal_sampai" value="<?= htmlspecialchars($_GET['tanggal_sampai'] ?? '') ?>">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="?page=arsip" class="btn-secondary">Reset</a>
                </form>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Dokumen</th>
                            <th>Nomor Surat</th>
                            <th>Asal</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Ukuran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $where = ["1=1"];
                        
                        if (!empty($_GET['search'])) {
                            $search = mysqli_real_escape_string($conn, $_GET['search']);
                            $where[] = "(d.nama_dokumen LIKE '%$search%' OR d.nomor_surat LIKE '%$search%' OR d.asal_dokumen LIKE '%$search%')";
                        }
                        
                        if (!empty($_GET['kategori'])) {
                            $kategori_filter = intval($_GET['kategori']);
                            $where[] = "d.kategori_id = $kategori_filter";
                        }
                        
                        if (!empty($_GET['tanggal_dari'])) {
                            $tanggal_dari = mysqli_real_escape_string($conn, $_GET['tanggal_dari']);
                            $where[] = "d.tanggal_dokumen >= '$tanggal_dari'";
                        }
                        
                        if (!empty($_GET['tanggal_sampai'])) {
                            $tanggal_sampai = mysqli_real_escape_string($conn, $_GET['tanggal_sampai']);
                            $where[] = "d.tanggal_dokumen <= '$tanggal_sampai'";
                        }
                        
                        $where_clause = implode(" AND ", $where);
                        
                        $query = "SELECT d.*, k.nama_kategori 
                                  FROM dokumen d 
                                  LEFT JOIN kategori k ON d.kategori_id = k.id 
                                  WHERE $where_clause
                                  ORDER BY d.created_at DESC";
                        $result = mysqli_query($conn, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_dokumen']) ?></td>
                            <td><?= htmlspecialchars($row['nomor_surat'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['asal_dokumen'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_dokumen'])) ?></td>
                            <td><?= number_format($row['ukuran_file'] / 1024, 2) ?> KB</td>
                            <td class="action-buttons">
                                <a href="?action=download&id=<?= $row['id'] ?>" class="btn-small btn-success">Download</a>
                                <?php if (isAdmin() || $row['uploaded_by'] == $_SESSION['user_id']): ?>
                                    <a href="?action=delete_dokumen&id=<?= $row['id'] ?>" class="btn-small btn-danger" onclick="return confirm('Yakin hapus dokumen ini?')">Hapus</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($page === 'upload'): ?>
            <h1>Upload Dokumen</h1>
            
            <div class="form-container">
                <form method="POST" action="?action=upload" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Nama Dokumen *</label>
                        <input type="text" name="nama_dokumen" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nomor Surat</label>
                            <input type="text" name="nomor_surat">
                        </div>
                        <div class="form-group">
                            <label>Asal Dokumen</label>
                            <input type="text" name="asal_dokumen">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tanggal Dokumen *</label>
                            <input type="date" name="tanggal_dokumen" required>
                        </div>
                        <div class="form-group">
                            <label>Jenis Dokumen</label>
                            <input type="text" name="jenis_dokumen" placeholder="Surat, Laporan, dll">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori *</label>
                        <select name="kategori_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php
                            $kat_result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
                            while ($kat = mysqli_fetch_assoc($kat_result)):
                            ?>
                            <option value="<?= $kat['id'] ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>File Dokumen * (PDF, DOC, DOCX, JPG, PNG, XLS, XLSX)</label>
                        <input type="file" name="file_dokumen" required>
                        <small>Maksimal ukuran file yang diizinkan tergantung konfigurasi server</small>
                    </div>
                    
                    <button type="submit" class="btn-primary">Upload Dokumen</button>
                    <a href="?page=arsip" class="btn-secondary">Batal</a>
                </form>
            </div>

        <?php elseif ($page === 'kategori'): 
            requireAdmin();
        ?>
            <h1>Manajemen Kategori</h1>
            
            <div class="action-bar">
                <button onclick="toggleForm('form-kategori')" class="btn-primary">+ Tambah Kategori</button>
            </div>
            
            <div id="form-kategori" class="form-container" style="display: none;">
                <h3>Tambah Kategori Baru</h3>
                <form method="POST" action="?action=add_kategori">
                    <div class="form-group">
                        <label>Nama Kategori *</label>
                        <input type="text" name="nama_kategori" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Simpan</button>
                    <button type="button" onclick="toggleForm('form-kategori')" class="btn-secondary">Batal</button>
                </form>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Jumlah Dokumen</th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT k.*, COUNT(d.id) as jumlah_dokumen 
                                  FROM kategori k 
                                  LEFT JOIN dokumen d ON k.id = d.kategori_id 
                                  GROUP BY k.id 
                                  ORDER BY k.nama_kategori";
                        $result = mysqli_query($conn, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)):
                        ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                            <td><?= htmlspecialchars($row['deskripsi'] ?? '-') ?></td>
                            <td><?= $row['jumlah_dokumen'] ?> dokumen</td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($page === 'users'): 
            requireAdmin();
        ?>
            <h1>Manajemen User</h1>
            
            <div class="action-bar">
                <button onclick="toggleForm('form-user')" class="btn-primary">+ Tambah User</button>
            </div>
            
            <div id="form-user" class="form-container" style="display: none;">
                <h3>Tambah User Baru</h3>
                <form method="POST" action="?action=add_user">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required>
                    </div>
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Simpan</button>
                    <button type="button" onclick="toggleForm('form-user')" class="btn-secondary">Batal</button>
                </form>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Terdaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT * FROM users ORDER BY id";
                        $result = mysqli_query($conn, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)):
                        ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td><span class="badge badge-<?= $row['role'] ?>"><?= ucfirst($row['role']) ?></span></td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                    <a href="?action=delete_user&id=<?= $row['id'] ?>" class="btn-small btn-danger" onclick="return confirm('Yakin hapus user ini?')">Hapus</a>
                                <?php else: ?>
                                    <span class="text-muted">Anda</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($page === 'profile'): ?>
            <h1>Profil & Ubah Password</h1>
            
            <div class="form-container">
                <h3>Informasi Profil</h3>
                <div class="profile-info">
                    <p><strong>Username:</strong> <?= htmlspecialchars($_SESSION['username']) ?></p>
                    <p><strong>Nama Lengkap:</strong> <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></p>
                    <p><strong>Role:</strong> <?= ucfirst($_SESSION['role']) ?></p>
                </div>
                
                <hr>
                
                <h3>Ubah Password</h3>
                <form method="POST" action="?action=change_password">
                    <div class="form-group">
                        <label>Password Lama *</label>
                        <input type="password" name="old_password" required>
                    </div>
                    <div class="form-group">
                        <label>Password Baru *</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password Baru *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" class="btn-primary">Ubah Password</button>
                </form>
            </div>

        <?php endif; ?>
    </div>

<?php endif; ?>

<script src="assets/js/script.js"></script>
</body>
</html>
