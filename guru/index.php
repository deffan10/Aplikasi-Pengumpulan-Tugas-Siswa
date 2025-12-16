<?php
session_start();
require_once '../server/config.php';

// Redirect to login if not logged in or not a guru
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}

// Fetch classes for the current teacher with student and assignment counts
$teacher_id = $_SESSION['id'];
$classes = [];
$sql = "
    SELECT
        c.id,
        c.class_name,
        c.class_code,
        c.semester,
        c.academic_year,
        COUNT(DISTINCT e.student_id) AS student_count,
        COUNT(DISTINCT a.id) AS assignment_count
    FROM
        classes c
    LEFT JOIN
        enrollments e ON c.id = e.class_id
    LEFT JOIN
        assignments a ON c.id = a.class_id
    WHERE
        c.teacher_id = ?
    GROUP BY
        c.id, c.class_name, c.class_code, c.semester, c.academic_year
    ORDER BY
        c.created_at DESC
";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $teacher_id);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $classes[] = $row;
        }
    } else {
        echo "Error executing statement: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
} else {
    echo "Error preparing statement: " . mysqli_error($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Guru - Manajemen Kelas</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="#">Dashboard Guru</a>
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
            <h2>Manajemen Kelas</h2>
            <a href="kelas_form.php" class="btn btn-primary">Buat Kelas Baru</a>
        </div>

        <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
            <div class="alert alert-success">Kelas baru berhasil dibuat!</div>
        <?php endif; ?>
        <?php if(isset($_GET['status']) && $_GET['status'] == 'error'): ?>
            <div class="alert alert-danger">Terjadi kesalahan saat membuat kelas.</div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">Daftar Kelas Anda</div>
            <div class="card-body">
                <?php if (empty($classes)): ?>
                    <p class="text-center">Anda belum memiliki kelas. Silakan buat kelas baru.</p>
                <?php else: ?>
                    <table class="table table-bordered table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Kelas</th>
                                <th>Siswa</th>
                                <th>Tugas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td>
                                        <b><?php echo htmlspecialchars($class['class_name']); ?></b><br>
                                        <small class="text-muted">
                                            Kode: <?php echo htmlspecialchars($class['class_code']); ?> | 
                                            <?php echo htmlspecialchars($class['semester']); ?> - 
                                            <?php echo htmlspecialchars($class['academic_year']); ?>
                                        </small>
                                    </td>
                                    <td><?php echo $class['student_count']; ?></td>
                                    <td><?php echo $class['assignment_count']; ?></td>
                                    <td>
                                        <a href="detail_kelas.php?id=<?php echo $class['id']; ?>" class="btn btn-sm btn-info">Lihat Detail</a>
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