<?php
session_start();
require_once '../server/config.php';

// --- Security and Setup ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'siswa') {
    header("location: ../login.php");
    exit;
}

if (!isset($_GET['class_id']) || empty($_GET['class_id'])) {
    header("location: index.php?status=error&msg=no_class");
    exit;
}

$class_id = $_GET['class_id'];
$student_id = $_SESSION['id'];

// --- Validation ---
// Check if already enrolled
$sql_check = "SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?";
if ($stmt_check = mysqli_prepare($conn, $sql_check)) {
    mysqli_stmt_bind_param($stmt_check, "ii", $student_id, $class_id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        // Already enrolled
        header("location: index.php?status=error&msg=already_enrolled");
        exit;
    }
    mysqli_stmt_close($stmt_check);
}

// --- Database Insertion ---
$sql_insert = "INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)";

if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
    mysqli_stmt_bind_param($stmt_insert, "ii", $student_id, $class_id);

    if (mysqli_stmt_execute($stmt_insert)) {
        // Success
        header("location: index.php?status=enrolled");
        exit;
    } else {
        // DB Error
        error_log("SQL Error: " . mysqli_error($conn));
        header("location: index.php?status=error&msg=db_error");
        exit;
    }
    mysqli_stmt_close($stmt_insert);
}

mysqli_close($conn);
?>
