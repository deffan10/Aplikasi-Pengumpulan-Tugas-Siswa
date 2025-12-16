<?php
session_start();
require_once '../server/config.php';

// --- Security & Initialization ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'siswa') {
    header("location: ../login.php");
    exit;
}
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: index.php?status=error&msg=no_class");
    exit;
}

$class_id = $_GET['id'];
$student_id = $_SESSION['id'];
$class_details = null;

// Verify student is enrolled in this class
$sql_verify = "SELECT c.class_name, c.class_code FROM classes c JOIN enrollments e ON c.id = e.class_id WHERE e.student_id = ? AND e.class_id = ?";
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $student_id, $class_id);
    mysqli_stmt_execute($stmt_verify);
    $result_verify = mysqli_stmt_get_result($stmt_verify);
    if (mysqli_num_rows($result_verify) == 1) {
        $class_details = mysqli_fetch_assoc($result_verify);
    } else {
        header("location: index.php?status=error&msg=not_enrolled");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// Fetch all meetings, materials, assignments, and submissions for the class
$meetings = [];
$materials = [];
$assignments = [];
$submissions = [];

// Fetch meetings
$sql_meetings = "SELECT id, meeting_number, title, description FROM meetings WHERE class_id = ? ORDER BY meeting_number ASC";
if ($stmt = mysqli_prepare($conn, $sql_meetings)) {
    mysqli_stmt_bind_param($stmt, "i", $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $meetings[$row['id']] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Fetch materials and group by meeting_id
$sql_materials = "SELECT title, file_path, meeting_id FROM materials WHERE class_id = ? ORDER BY uploaded_at DESC";
if ($stmt = mysqli_prepare($conn, $sql_materials)) {
    mysqli_stmt_bind_param($stmt, "i", $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $key = $row['meeting_id'] ?? 'general';
        $materials[$key][] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Fetch assignments and group by meeting_id
$sql_assignments = "SELECT id, title, description, due_date, meeting_id FROM assignments WHERE class_id = ? ORDER BY due_date ASC";
if ($stmt = mysqli_prepare($conn, $sql_assignments)) {
    mysqli_stmt_bind_param($stmt, "i", $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $key = $row['meeting_id'] ?? 'general';
        $assignments[$key][] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Fetch student's submissions for this class to mark completed assignments
$sql_submissions = "SELECT assignment_id FROM submissions WHERE student_id = ? AND assignment_id IN (SELECT id FROM assignments WHERE class_id = ?)";
if ($stmt = mysqli_prepare($conn, $sql_submissions)) {
    mysqli_stmt_bind_param($stmt, "ii", $student_id, $class_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $submissions[$row['assignment_id']] = true;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Detail Kelas: <?php echo htmlspecialchars($class_details['class_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">Dashboard Siswa</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" href="riwayat.php">Riwayat Pengumpulan</a></li></ul>
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item"><span class="navbar-text">Halo, <b><?php echo htmlspecialchars($_SESSION["full_name"]); ?></b></span></li>
                    <li class="nav-item ml-2"><a href="../logout.php" class="btn btn-danger">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><?php echo htmlspecialchars($class_details['class_name']); ?></h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($class_details['class_code']); ?></p>
            </div>
            <a href="index.php" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>

        <div class="accordion" id="accordionMeetings">
            <!-- Loop through meetings -->
            <?php foreach ($meetings as $meeting_id => $meeting): ?>
                <div class="card">
                    <div class="card-header" id="heading<?php echo $meeting_id; ?>">
                        <h2 class="mb-0">
                            <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#collapse<?php echo $meeting_id; ?>">
                                Pertemuan <?php echo htmlspecialchars($meeting['meeting_number']); ?>: <?php echo htmlspecialchars($meeting['title']); ?>
                            </button>
                        </h2>
                    </div>
                    <div id="collapse<?php echo $meeting_id; ?>" class="collapse" data-parent="#accordionMeetings">
                        <div class="card-body">
                            <p><?php echo nl2br(htmlspecialchars($meeting['description'])); ?></p>
                            <hr>
                            <h5>Materi Ajar</h5>
                            <?php if (empty($materials[$meeting_id])): ?>
                                <p class="text-muted">Belum ada materi untuk pertemuan ini.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                <?php foreach ($materials[$meeting_id] as $material): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($material['title']); ?>
                                        <a href="../<?php echo htmlspecialchars($material['file_path']); ?>" class="btn btn-sm btn-success" download>Download</a>
                                    </li>
                                <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <h5 class="mt-4">Tugas</h5>
                            <?php if (empty($assignments[$meeting_id])): ?>
                                <p class="text-muted">Belum ada tugas untuk pertemuan ini.</p>
                            <?php else: ?>
                                <div class="list-group">
                                <?php foreach ($assignments[$meeting_id] as $assignment): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($assignment['title']); ?></h6>
                                            <small>Tenggat: <?php echo date('d M Y', strtotime($assignment['due_date'])); ?></small>
                                        </div>
                                        <p class="mb-1 small"><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                                        <?php if (isset($submissions[$assignment['id']])): ?>
                                            <span class="badge badge-success mt-2">Sudah Dikumpulkan</span>
                                        <?php else: ?>
                                            <a href="tugas_submit.php?id=<?php echo $assignment['id']; ?>" class="btn btn-primary btn-sm mt-2">Kumpulkan Tugas</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script src="../assets/js/jquery-3.3.1.slim.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>