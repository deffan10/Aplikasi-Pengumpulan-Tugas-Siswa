<?php
session_start();
include '../server/config.php';

// Cek jika pengguna tidak login atau bukan siswa, redirect ke halaman login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

$student_id = $_SESSION['user_id'];

// Ambil riwayat pengumpulan tugas untuk siswa yang login
$sql = "SELECT 
            sub.submission_date, 
            sub.file_path, 
            sub.grade,
            a.title AS assignment_title,
            c.name AS class_name
        FROM submissions sub
        JOIN assignments a ON sub.assignment_id = a.id
        JOIN classes c ON a.class_id = c.id
        WHERE sub.user_id = ?
        ORDER BY sub.submission_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$submissions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

<?php
$page_title = 'Riwayat Pengumpulan';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <title><?php echo $page_title; ?> - Kumpul Tugas</title>
  </head>
  <body>

    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">Dashboard Siswa</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item active">
                        <a class="nav-link" href="riwayat.php">Riwayat Pengumpulan <span class="sr-only">(current)</span></a>
                    </li>
                </ul>
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <span class="navbar-text">Halo, <b><?php echo htmlspecialchars($_SESSION["full_name"]); ?></b></span>
                    </li>
                    <li class="nav-item ml-2">
                        <a href="../logout.php" class="btn btn-danger">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-12">
            <h2 class="mb-4">Riwayat Pengumpulan Tugas</h2>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="thead-dark">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Tanggal Pengumpulan</th>
                                    <th scope="col">Mata Pelajaran</th>
                                    <th scope="col">Nama Tugas</th>
                                    <th scope="col">File Terkirim</th>
                                    <th scope="col">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($submissions) > 0): ?>
                                    <?php $i = 1; foreach ($submissions as $submission): ?>
                                        <tr>
                                            <th scope="row"><?php echo $i++; ?></th>
                                            <td><?php echo date('d F Y, H:i', strtotime($submission['submission_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($submission['class_name']); ?></td>
                                            <td><?php echo htmlspecialchars($submission['assignment_title']); ?></td>
                                            <td>
                                                <a href="../<?php echo htmlspecialchars($submission['file_path']); ?>" target="_blank" class="btn btn-sm btn-info">
                                                    Lihat File
                                                </a>
                                            </td>
                                            <td>
                                                <?php if ($submission['grade'] !== null): ?>
                                                    <span class="badge badge-success"><?php echo htmlspecialchars($submission['grade']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Belum Dinilai</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Anda belum pernah mengumpulkan tugas.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/jquery-3.3.1.slim.min.js"></script>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
