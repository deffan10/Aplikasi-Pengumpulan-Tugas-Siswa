<?php
session_start();
require_once '../server/config.php';

// Redirect to login if not logged in or not a guru
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("location: ../login.php");
    exit;
}

// Process only post data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Retrieve form data
    $class_name = trim($_POST['class_name']);
    $class_code = trim($_POST['class_code']);
    $semester = trim($_POST['semester']);
    $academic_year = trim($_POST['academic_year']);
    $teacher_id = $_SESSION['id'];

    // --- Validation ---
    // Check for empty fields
    if (empty($class_name) || empty($class_code) || empty($semester) || empty($academic_year)) {
        header("location: kelas_form.php?status=error&msg=empty");
        exit;
    }

    // Check if class code is unique
    $sql_check = "SELECT id FROM classes WHERE class_code = ?";
    if ($stmt_check = mysqli_prepare($conn, $sql_check)) {
        mysqli_stmt_bind_param($stmt_check, "s", $class_code);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        
        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            // Class code already exists
            header("location: kelas_form.php?status=error&msg=code_exists");
            exit;
        }
        mysqli_stmt_close($stmt_check);
    }

    // --- Insertion ---
    $sql_insert = "INSERT INTO classes (class_name, class_code, teacher_id, semester, academic_year) VALUES (?, ?, ?, ?, ?)";

    if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
        mysqli_stmt_bind_param($stmt_insert, "ssiss", $class_name, $class_code, $teacher_id, $semester, $academic_year);

        if (mysqli_stmt_execute($stmt_insert)) {
            // Success, redirect to dashboard
            header("location: index.php?status=success");
            exit;
        } else {
            // Insertion failed
            error_log("SQL Error: " . mysqli_error($conn));
            header("location: kelas_form.php?status=error&msg=db_error");
            exit;
        }
        mysqli_stmt_close($stmt_insert);
    }
    
    mysqli_close($conn);

} else {
    // If not a POST request, redirect to dashboard
    header("location: index.php");
    exit;
}
?>