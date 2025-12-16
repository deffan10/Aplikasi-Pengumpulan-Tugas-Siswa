<?php
session_start();
require_once '../server/config.php';

// --- Security Checks ---
// Redirect to login if not logged in or not a guru
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}

// Ensure class_id is provided
if (!isset($_GET['class_id']) || empty($_GET['class_id'])) {
    header("location: index.php?status=error&msg=no_class_id");
    exit;
}

$class_id = $_GET['class_id'];
$teacher_id = $_SESSION['id'];

// Get meeting_id from URL if it exists
$meeting_id = isset($_GET['meeting_id']) ? (int)$_GET['meeting_id'] : null;

// Verify the class belongs to the teacher
$sql_verify = "SELECT class_name FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $class_id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);
    if (mysqli_stmt_num_rows($stmt_verify) == 0) {
        // Class doesn't exist or doesn't belong to the teacher
        header("location: index.php?status=error&msg=access_denied");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}
// --- End Security Checks ---
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buat Tugas Baru</title>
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
            <h2>Buat Tugas Baru</h2>
            <a href="detail_kelas.php?id=<?php echo $class_id; ?>" class="btn btn-secondary">Kembali ke Detail Kelas</a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="tugas_proses.php" method="post">
                    <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                    <?php if ($meeting_id): ?>
                        <input type="hidden" name="meeting_id" value="<?php echo $meeting_id; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="title">Judul Tugas</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi</label>
                        <textarea name="description" id="description" class="form-control" rows="5"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="due_date">Tenggat Waktu</label>
                        <input type="datetime-local" name="due_date" id="due_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="allowed_file_types">Tipe File yang Diizinkan (pisahkan dengan koma)</label>
                        <input type="text" name="allowed_file_types" id="allowed_file_types" class="form-control" value="pdf,doc,docx,jpg,png,zip">
                    </div>

                    <div class="form-group">
                        <label for="max_file_size_mb">Ukuran File Maksimal (MB)</label>
                        <input type="number" name="max_file_size_mb" id="max_file_size_mb" class="form-control" value="5" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Tugas</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
