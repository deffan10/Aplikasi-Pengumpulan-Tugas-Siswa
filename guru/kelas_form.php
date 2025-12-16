<?php
session_start();

// Redirect to login if not logged in or not a guru
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buat Kelas Baru</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">Dashboard Guru</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <span class="navbar-text">
                            Halo, <b><?php echo htmlspecialchars($_SESSION["full_name"]); ?></b>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a href="../logout.php" class="btn btn-danger ml-2">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Buat Kelas Baru</h2>
            <a href="index.php" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="kelas_proses.php" method="post">
                    <div class="form-group">
                        <label for="class_name">Nama Kelas</label>
                        <input type="text" name="class_name" id="class_name" class="form-control" placeholder="Contoh: Fisika Kelas X" required>
                    </div>
                    <div class="form-group">
                        <label for="class_code">Kode Kelas</label>
                        <input type="text" name="class_code" id="class_code" class="form-control" placeholder="Contoh: FIS-X-01 (Harus unik)" required>
                    </div>
                    <div class="form-group">
                        <label for="semester">Semester</label>
                        <input type="text" name="semester" id="semester" class="form-control" placeholder="Contoh: Ganjil" required>
                    </div>
                    <div class="form-group">
                        <label for="academic_year">Tahun Akademik</label>
                        <input type="text" name="academic_year" id="academic_year" class="form-control" placeholder="Contoh: 2023/2024" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
