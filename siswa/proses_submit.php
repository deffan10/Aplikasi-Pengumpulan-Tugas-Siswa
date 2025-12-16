<?php
session_start();
require_once '../server/config.php';

// --- Security and Setup ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: index.php");
    exit;
}
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'siswa') {
    header("location: ../login.php");
    exit;
}

// --- Input Retrieval ---
$assignment_id = $_POST['assignment_id'];
$student_id = $_SESSION['id'];

// --- Validation ---
if (empty($assignment_id) || !isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] != 0) {
    header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=file_error");
    exit;
}

// 1. Verify access and get assignment details (due_date, file rules, class_id)
$sql_verify = "
    SELECT a.due_date, a.allowed_file_types, a.max_file_size_mb, a.class_id
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    JOIN enrollments e ON c.id = e.class_id
    WHERE a.id = ? AND e.student_id = ?
";
$assignment_rules = null;
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $assignment_id, $student_id);
    mysqli_stmt_execute($stmt_verify);
    $result = mysqli_stmt_get_result($stmt_verify);
    if (mysqli_num_rows($result) == 1) {
        $assignment_rules = mysqli_fetch_assoc($result);
    } else {
        header("location: index.php?status=error&msg=not_allowed");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// 2. Check due date
if (strtotime($assignment_rules['due_date']) < time()) {
    header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=past_due");
    exit;
}

// 3. Check for previous submission
$sql_check = "SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?";
if ($stmt_check = mysqli_prepare($conn, $sql_check)) {
    mysqli_stmt_bind_param($stmt_check, "ii", $assignment_id, $student_id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=already_submitted");
        exit;
    }
    mysqli_stmt_close($stmt_check);
}

$original_filename = basename($_FILES["submission_file"]["name"]);
$file_size_mb = $_FILES["submission_file"]["size"] / 1024 / 1024;
$file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
$allowed_exts = explode(',', $assignment_rules['allowed_file_types']);
$allowed_exts = array_map('trim', $allowed_exts);


// 4. Validate file size and type
if ($file_size_mb > $assignment_rules['max_file_size_mb']) {
    header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=size_exceeded");
    exit;
}
if (!in_array($file_ext, $allowed_exts)) {
    header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=type_not_allowed");
    exit;
}

// --- File Handling ---
$class_id = $assignment_rules['class_id'];
$upload_dir = "../uploads/submissions/{$class_id}/{$assignment_id}/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Sanitize and create a unique filename to prevent conflicts
$safe_student_id = preg_replace("/[^a-zA-Z0-9-]/", "_", $_SESSION['username']);
$safe_filename = $safe_student_id . '_' . time() . '_' . preg_replace("/[^a-zA-Z0-9-._]/", "_", $original_filename);
$target_file_path = $upload_dir . $safe_filename;

// --- Move file and insert into DB ---
if (move_uploaded_file($_FILES["submission_file"]["tmp_name"], $target_file_path)) {
    $db_file_path = "uploads/submissions/{$class_id}/{$assignment_id}/" . $safe_filename;
    $sql_insert = "INSERT INTO submissions (assignment_id, student_id, file_path, file_name) VALUES (?, ?, ?, ?)";
    
    if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
        mysqli_stmt_bind_param($stmt_insert, "iiss", $assignment_id, $student_id, $db_file_path, $original_filename);
        if (mysqli_stmt_execute($stmt_insert)) {
            header("location: tugas_submit.php?id={$assignment_id}&status=success");
            exit;
        }
    }
}

// Fallback error
header("location: tugas_submit.php?id={$assignment_id}&status=error&msg=unknown");
exit;
?>
