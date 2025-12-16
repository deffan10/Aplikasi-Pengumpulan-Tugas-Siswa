<?php
session_start();
require_once '../server/config.php';

// --- Security Checks ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'siswa') {
    header("location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: index.php?status=error&msg=no_assignment");
    exit;
}

$assignment_id = $_GET['id'];
$student_id = $_SESSION['id'];
$assignment_details = null;

// Verify student is enrolled in the class this assignment belongs to
$sql_verify = "
    SELECT a.id, a.title, a.description, a.due_date, a.allowed_file_types, a.max_file_size_mb, c.id as class_id
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    JOIN enrollments e ON c.id = e.class_id
    WHERE a.id = ? AND e.student_id = ?
";

if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $assignment_id, $student_id);
    mysqli_stmt_execute($stmt_verify);
    $result_verify = mysqli_stmt_get_result($stmt_verify);
    if (mysqli_num_rows($result_verify) == 1) {
        $assignment_details = mysqli_fetch_assoc($result_verify);
    } else {
        // Assignment not found or student not enrolled in its class
        header("location: index.php?status=error&msg=not_allowed");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// Fetch previous submission
$submission = null;
$sql_submission = "SELECT file_name, submitted_at FROM submissions WHERE assignment_id = ? AND student_id = ?";
if($stmt_submission = mysqli_prepare($conn, $sql_submission)) {
    mysqli_stmt_bind_param($stmt_submission, "ii", $assignment_id, $student_id);
    mysqli_stmt_execute($stmt_submission);
    $result = mysqli_stmt_get_result($stmt_submission);
    if(mysqli_num_rows($result) == 1) {
        $submission = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt_submission);
}

$is_past_due = strtotime($assignment_details['due_date']) < time();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kumpul Tugas</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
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
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php">Riwayat Pengumpulan</a>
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

    <main class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><?php echo htmlspecialchars($assignment_details['title']); ?></h3>
            <a href="kelas_detail.php?id=<?php echo $assignment_details['class_id']; ?>" class="btn btn-secondary">Kembali ke Detail Kelas</a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">Detail Tugas</div>
            <div class="card-body">
                <p><strong>Tenggat Waktu:</strong> <?php echo date('d M Y, H:i', strtotime($assignment_details['due_date'])); ?></p>
                <p><strong>Deskripsi:</strong><br><?php echo nl2br(htmlspecialchars($assignment_details['description'])); ?></p>
                <p><strong>Tipe File:</strong> <?php echo htmlspecialchars($assignment_details['allowed_file_types']); ?></p>
                <p><strong>Ukuran Maks:</strong> <?php echo htmlspecialchars($assignment_details['max_file_size_mb']); ?> MB</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Status Pengumpulan</div>
            <div class="card-body">
                <?php if ($submission): ?>
                    <div class="alert alert-success">
                        <h4 class="alert-heading">Anda Sudah Mengumpulkan!</h4>
                        <p>File: <strong><?php echo htmlspecialchars($submission['file_name']); ?></strong></p>
                        <p>Waktu: <?php echo date('d M Y, H:i', strtotime($submission['submitted_at'])); ?></p>
                        <hr>
                        <p class="mb-0">Saat ini, pembaruan tugas belum didukung. Hubungi guru Anda jika perlu mengganti file.</p>
                    </div>
                <?php elseif ($is_past_due): ?>
                    <div class="alert alert-danger">
                        Waktu pengumpulan untuk tugas ini telah berakhir.
                    </div>
                <?php else: ?>
                    <form action="proses_submit.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
                        <div class="form-group">
                            <label for="submission_file">Pilih File Tugas</label>
                            <input type="file" name="submission_file" id="submission_file" class="form-control-file" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Kumpulkan Tugas</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="../assets/js/jquery-3.3.1.slim.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
