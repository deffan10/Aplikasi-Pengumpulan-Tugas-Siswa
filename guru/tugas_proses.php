<?php
session_start();
require_once '../server/config.php';

// --- Security and Setup ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: index.php");
    exit;
}

if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}

// --- Input Retrieval ---
$class_id = $_POST['class_id'];
$meeting_id = isset($_POST['meeting_id']) ? (int)$_POST['meeting_id'] : null;
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$due_date = $_POST['due_date'];
$allowed_file_types = trim($_POST['allowed_file_types']);
$max_file_size_mb = $_POST['max_file_size_mb'];
$teacher_id = $_SESSION['id'];

// --- Validation ---
if (empty($class_id) || empty($title) || empty($due_date) || empty($max_file_size_mb)) {
    $redirect_url = "tugas_form.php?class_id={$class_id}" . ($meeting_id ? "&meeting_id={$meeting_id}" : "");
    header("location: {$redirect_url}&status=error&msg=empty_fields");
    exit;
}

// Verify class ownership for security
$sql_verify = "SELECT id FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $class_id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);
    if (mysqli_stmt_num_rows($stmt_verify) == 0) {
        // Attempt to create assignment in a class not owned by the teacher
        header("location: index.php?status=error&msg=access_denied");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// --- Database Insertion ---
$sql_insert = "INSERT INTO assignments (class_id, meeting_id, title, description, due_date, allowed_file_types, max_file_size_mb) VALUES (?, ?, ?, ?, ?, ?, ?)";

if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
    mysqli_stmt_bind_param($stmt_insert, "iissssi", $class_id, $meeting_id, $title, $description, $due_date, $allowed_file_types, $max_file_size_mb);

    if (mysqli_stmt_execute($stmt_insert)) {
        // Success
        header("location: detail_kelas.php?id={$class_id}&status=tugas_sukses");
        exit;
    } else {
        // DB Error
        $redirect_url = "tugas_form.php?class_id={$class_id}" . ($meeting_id ? "&meeting_id={$meeting_id}" : "");
        error_log("SQL Error: " . mysqli_error($conn));
        header("location: {$redirect_url}&status=error&msg=db_error");
        exit;
    }
    mysqli_stmt_close($stmt_insert);
}

mysqli_close($conn);

?>
