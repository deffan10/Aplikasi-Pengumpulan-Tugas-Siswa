<?php
session_start();
require_once '../server/config.php';

// --- Security & Initialization ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: index.php?status=error&msg=no_class_id");
    exit;
}

$class_id = $_GET['id'];
$teacher_id = $_SESSION['id'];
$class_details = null;

// Fetch class details and verify ownership
$sql_class = "SELECT class_name, class_code, semester, academic_year FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_class = mysqli_prepare($conn, $sql_class)) {
    mysqli_stmt_bind_param($stmt_class, "ii", $class_id, $teacher_id);
    mysqli_stmt_execute($stmt_class);
    $result_class = mysqli_stmt_get_result($stmt_class);
    if (mysqli_num_rows($result_class) == 1) {
        $class_details = mysqli_fetch_assoc($result_class);
    } else {
        header("location: index.php?status=error&msg=access_denied");
        exit;
    }
    mysqli_stmt_close($stmt_class);
}

// Handle form submission for creating a new meeting
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_meeting'])) {
    $title = trim($_POST['title']);
    $meeting_number = trim($_POST['meeting_number']);
    $description = trim($_POST['description']);

    if (!empty($title) && !empty($meeting_number)) {
        $sql_insert_meeting = "INSERT INTO meetings (class_id, meeting_number, title, description) VALUES (?, ?, ?, ?)";
        if ($stmt_insert = mysqli_prepare($conn, $sql_insert_meeting)) {
            mysqli_stmt_bind_param($stmt_insert, "iiss", $class_id, $meeting_number, $title, $description);
            mysqli_stmt_execute($stmt_insert);
            mysqli_stmt_close($stmt_insert);
            // Redirect to the same page to prevent form resubmission
            header("location: detail_kelas.php?id=" . $class_id);
            exit;
        }
    }
}

// Fetch all meetings, materials, and assignments for the class
$meetings = [];
$materials = [];
$assignments = [];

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
$sql_materials = "SELECT id, title, file_name, file_path, meeting_id FROM materials WHERE class_id = ? ORDER BY uploaded_at DESC";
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
$sql_assignments = "SELECT id, title, due_date, meeting_id FROM assignments WHERE class_id = ? ORDER BY due_date DESC";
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Detail Kelas - <?php echo htmlspecialchars($class_details['class_name']); ?></title>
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
                <h2><?php echo htmlspecialchars($class_details['class_name']); ?></h2>
                <p class="text-muted"><?php echo htmlspecialchars($class_details['class_code']); ?></p>
            </div>
            <a href="index.php" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>

        <!-- Create New Meeting Form (in an accordion) -->
        <div class="accordion mb-4" id="accordionNewMeeting">
            <div class="card">
                <div class="card-header" id="headingOne">
                    <h2 class="mb-0">
                        <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#collapseNewMeeting">
                            + Tambah Pertemuan Baru
                        </button>
                    </h2>
                </div>
                <div id="collapseNewMeeting" class="collapse" data-parent="#accordionNewMeeting">
                    <div class="card-body">
                        <form action="detail_kelas.php?id=<?php echo $class_id; ?>" method="post">
                            <input type="hidden" name="create_meeting" value="1">
                            <div class="form-row">
                                <div class="form-group col-md-2">
                                    <label for="meeting_number">Pertemuan Ke-</label>
                                    <input type="number" name="meeting_number" class="form-control" required>
                                </div>
                                <div class="form-group col-md-10">
                                    <label for="title">Judul Pertemuan</label>
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="description">Deskripsi Singkat</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Pertemuan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Meetings List -->
        <?php if (empty($meetings)): ?>
            <p class="text-center">Belum ada pertemuan untuk kelas ini. Silakan buat pertemuan baru.</p>
        <?php else: ?>
            <?php foreach ($meetings as $meeting_id => $meeting): ?>
            <div class="card mb-3">
                <div class="card-header">
                    <h5>Pertemuan <?php echo htmlspecialchars($meeting['meeting_number']); ?>: <?php echo htmlspecialchars($meeting['title']); ?></h5>
                    <p class="mb-0"><small><?php echo htmlspecialchars($meeting['description']); ?></small></p>
                </div>
                <div class="card-body">
                    <h6>Materi Ajar</h6>
                    <?php if (empty($materials[$meeting_id])): ?>
                        <p>Belum ada materi.</p>
                    <?php else: ?>
                        <ul><?php foreach ($materials[$meeting_id] as $material) echo '<li>' . htmlspecialchars($material['title']) . ' (<a href="../' . htmlspecialchars($material['file_path']) . '" download>Download</a>)</li>'; ?></ul>
                    <?php endif; ?>
                    <hr>
                    <h6>Tugas</h6>
                    <?php if (empty($assignments[$meeting_id])): ?>
                        <p>Belum ada tugas.</p>
                    <?php else: ?>
                        <ul><?php foreach ($assignments[$meeting_id] as $assignment) echo '<li>' . htmlspecialchars($assignment['title']) . ' (<a href="lihat_tugas.php?id='.$assignment['id'].'">Lihat</a>)</li>'; ?></ul>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-right">
                    <a href="materi_form.php?class_id=<?php echo $class_id; ?>&meeting_id=<?php echo $meeting_id; ?>" class="btn btn-sm btn-outline-primary">+ Materi</a>
                    <a href="tugas_form.php?class_id=<?php echo $class_id; ?>&meeting_id=<?php echo $meeting_id; ?>" class="btn btn-sm btn-outline-primary">+ Tugas</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- General Section -->
        <div class="card mb-3">
            <div class="card-header bg-light"><h5>Umum (Tidak terikat pertemuan)</h5></div>
            <div class="card-body">
                <h6>Materi Ajar</h6>
                <?php if (empty($materials['general'])): ?>
                    <p>Belum ada materi.</p>
                <?php else: ?>
                    <ul><?php foreach ($materials['general'] as $material) echo '<li>' . htmlspecialchars($material['title']) . ' (<a href="../' . htmlspecialchars($material['file_path']) . '" download>Download</a>)</li>'; ?></ul>
                <?php endif; ?>
                <hr>
                <h6>Tugas</h6>
                 <?php if (empty($assignments['general'])): ?>
                    <p>Belum ada tugas.</p>
                <?php else: ?>
                    <ul><?php foreach ($assignments['general'] as $assignment) echo '<li>' . htmlspecialchars($assignment['title']) . ' (<a href="lihat_tugas.php?id='.$assignment['id'].'">Lihat</a>)</li>'; ?></ul>
                <?php endif; ?>
            </div>
             <div class="card-footer text-right">
                <a href="materi_form.php?class_id=<?php echo $class_id; ?>" class="btn btn-sm btn-outline-secondary">+ Materi Umum</a>
                <a href="tugas_form.php?class_id=<?php echo $class_id; ?>" class="btn btn-sm btn-outline-secondary">+ Tugas Umum</a>
            </div>
        </div>

    </main>

    <script src="../assets/js/jquery-3.3.1.slim.min.js"></script>
    <script src="../assets/js/popper.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
</body>
</html>