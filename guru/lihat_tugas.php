<?php
session_start();
require_once '../server/config.php';

// --- Security Checks ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: index.php?status=error&msg=no_assignment");
    exit;
}

$assignment_id = $_GET['id'];
$teacher_id = $_SESSION['id'];

// 1. Verify teacher owns the class this assignment belongs to
$sql_verify = "
    SELECT a.title, a.class_id
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    WHERE a.id = ? AND c.teacher_id = ?
";
$assignment_info = null;
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $assignment_id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    $result = mysqli_stmt_get_result($stmt_verify);
    if (mysqli_num_rows($result) == 1) {
        $assignment_info = mysqli_fetch_assoc($result);
    } else {
        header("location: index.php?status=error&msg=access_denied");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// 2. Fetch all submissions for this assignment
$submissions = [];
$sql_submissions = "
    SELECT u.full_name, s.file_name, s.file_path, s.submitted_at
    FROM submissions s
    JOIN users u ON s.student_id = u.id
    WHERE s.assignment_id = ?
    ORDER BY s.submitted_at ASC
";
if($stmt_submissions = mysqli_prepare($conn, $sql_submissions)) {
    mysqli_stmt_bind_param($stmt_submissions, "i", $assignment_id);
    mysqli_stmt_execute($stmt_submissions);
    $result = mysqli_stmt_get_result($stmt_submissions);
    while($row = mysqli_fetch_assoc($result)) {
        $submissions[] = $row;
    }
    mysqli_stmt_close($stmt_submissions);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daftar Pengumpulan Tugas</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">Dashboard Guru</a>
        </div>
    </nav>

    <main class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3>Pengumpulan Tugas</h3>
                <h5><?php echo htmlspecialchars($assignment_info['title']); ?></h5>
            </div>
            <div>
                <a href="download_zip.php?id=<?php echo $assignment_id; ?>" class="btn btn-success">Download Semua (ZIP)</a>
                <a href="detail_kelas.php?id=<?php echo $assignment_info['class_id']; ?>" class="btn btn-secondary">Kembali ke Detail Kelas</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                Daftar Siswa yang Telah Mengumpulkan (<?php echo count($submissions); ?>)
            </div>
            <div class="card-body">
                <?php if (empty($submissions)): ?>
                    <p class="text-center">Belum ada siswa yang mengumpulkan tugas ini.</p>
                <?php else: ?>
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Nama Siswa</th>
                                <th>Waktu Pengumpulan</th>
                                <th>File</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($submissions as $submission): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($submission['full_name']); ?></td>
                                <td><?php echo date('d M Y, H:i:s', strtotime($submission['submitted_at'])); ?></td>
                                <td><?php echo htmlspecialchars($submission['file_name']); ?></td>
                                <td>
                                    <a href="../<?php echo htmlspecialchars($submission['file_path']); ?>" class="btn btn-primary btn-sm" download>Download</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
