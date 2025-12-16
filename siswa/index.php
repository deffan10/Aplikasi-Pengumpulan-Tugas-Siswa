<?php
session_start();
require_once '../server/config.php';

// Redirect to login if not logged in or not a siswa
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'siswa') {
    header("location: ../login.php");
    exit;
}

$student_id = $_SESSION['id'];

// Fetch enrolled classes
$enrolled_classes = [];
$sql_enrolled = "SELECT c.id, c.class_name, c.class_code FROM classes c JOIN enrollments e ON c.id = e.class_id WHERE e.student_id = ?";
if ($stmt_enrolled = mysqli_prepare($conn, $sql_enrolled)) {
    mysqli_stmt_bind_param($stmt_enrolled, "i", $student_id);
    mysqli_stmt_execute($stmt_enrolled);
    $result = mysqli_stmt_get_result($stmt_enrolled);
    while ($row = mysqli_fetch_assoc($result)) {
        $enrolled_classes[] = $row;
    }
    mysqli_stmt_close($stmt_enrolled);
}
$enrolled_class_ids = array_column($enrolled_classes, 'id');

// Fetch available classes (not enrolled)
$available_classes = [];
$sql_available = "SELECT id, class_name, class_code FROM classes";
if(!empty($enrolled_class_ids)) {
    $placeholders = implode(',', array_fill(0, count($enrolled_class_ids), '?'));
    $sql_available .= " WHERE id NOT IN ($placeholders)";
}

if ($stmt_available = mysqli_prepare($conn, $sql_available)) {
    if(!empty($enrolled_class_ids)) {
        // Dynamically bind parameters
        $types = str_repeat('i', count($enrolled_class_ids));
        mysqli_stmt_bind_param($stmt_available, $types, ...$enrolled_class_ids);
    }
    mysqli_stmt_execute($stmt_available);
    $result = mysqli_stmt_get_result($stmt_available);
    while ($row = mysqli_fetch_assoc($result)) {
        $available_classes[] = $row;
    }
    mysqli_stmt_close($stmt_available);
}

// Fetch pending assignments (not submitted, not past due)
$pending_assignments = [];
if (!empty($enrolled_class_ids)) {
    $sql_pending = "
        SELECT a.id, a.title, a.due_date, c.class_name
        FROM assignments a
        JOIN classes c ON a.class_id = c.id
        WHERE a.class_id IN (" . implode(',', $enrolled_class_ids) . ")
          AND a.due_date > NOW()
          AND NOT EXISTS (
              SELECT 1 FROM submissions s
              WHERE s.assignment_id = a.id AND s.user_id = ?
          )
        ORDER BY a.due_date ASC
    ";
    if ($stmt_pending = mysqli_prepare($conn, $sql_pending)) {
        mysqli_stmt_bind_param($stmt_pending, "i", $student_id);
        mysqli_stmt_execute($stmt_pending);
        $result = mysqli_stmt_get_result($stmt_pending);
        while ($row = mysqli_fetch_assoc($result)) {
            $pending_assignments[] = $row;
        }
        mysqli_stmt_close($stmt_pending);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Siswa</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
        <?php if(isset($_GET['status']) && $_GET['status'] == 'enrolled'): ?>
            <div class="alert alert-success">Anda berhasil mendaftar ke kelas!</div>
        <?php endif; ?>

        <!-- Pending Assignments Reminder -->
        <div class="card mb-4 border-warning">
            <div class="card-header bg-warning text-dark">
                <h4><i class="fas fa-bell"></i> Pengingat Tugas</h4>
            </div>
            <div class="card-body">
                <?php if (empty($pending_assignments)): ?>
                    <div class="alert alert-success mb-0">
                        <h5 class="alert-heading">Kerja Bagus!</h5>
                        <p>Tidak ada tugas yang perlu dikerjakan dalam waktu dekat. Tetap semangat!</p>
                    </div>
                <?php else: ?>
                    <p>Anda memiliki <strong><?php echo count($pending_assignments); ?></strong> tugas yang belum dikumpulkan. Segera kumpulkan sebelum tenggat!</p>
                    <ul class="list-group">
                        <?php foreach($pending_assignments as $assignment): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <b><?php echo htmlspecialchars($assignment['title']); ?></b>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($assignment['class_name']); ?> | Tenggat: <?php echo date('D, d M Y, H:i', strtotime($assignment['due_date'])); ?>
                                    </small>
                                </div>
                                <a href="tugas_submit.php?id=<?php echo $assignment['id']; ?>" class="btn btn-warning btn-sm">Kumpulkan</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Classes -->
        <div class="card mb-4">
            <div class="card-header">
                <h4>Kelas Saya</h4>
            </div>
            <div class="card-body">
                <?php if (empty($enrolled_classes)): ?>
                    <p>Anda belum mendaftar di kelas manapun.</p>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach($enrolled_classes as $class): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <b><?php echo htmlspecialchars($class['class_name']); ?></b>
                                    <small class="text-muted">(<?php echo htmlspecialchars($class['class_code']); ?>)</small>
                                </div>
                                <a href="kelas_detail.php?id=<?php echo $class['id']; ?>" class="btn btn-primary btn-sm">Masuk Kelas</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Available Classes -->
        <div class="card">
            <div class="card-header">
                <h4>Kelas Tersedia</h4>
            </div>
            <div class="card-body">
                 <?php if (empty($available_classes)): ?>
                    <p>Tidak ada kelas lain yang tersedia saat ini.</p>
                <?php else: ?>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Kelas</th>
                                <th>Kode Kelas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($available_classes as $class): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($class['class_code']); ?></td>
                                    <td>
                                        <a href="proses_enroll.php?class_id=<?php echo $class['id']; ?>" class="btn btn-success btn-sm">Ikuti Kelas</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="../assets/js/jquery-3.3.1.slim.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>