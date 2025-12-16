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
$teacher_id = $_SESSION['id'];

// --- Validation and File Check ---
if (empty($class_id) || empty($title) || !isset($_FILES['material_file']) || $_FILES['material_file']['error'] != 0) {
    $redirect_url = "materi_form.php?class_id={$class_id}" . ($meeting_id ? "&meeting_id={$meeting_id}" : "");
    header("location: {$redirect_url}&status=error&msg=empty_or_file_error");
    exit;
}

// Verify class ownership
$sql_verify = "SELECT id FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $class_id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);
    if (mysqli_stmt_num_rows($stmt_verify) == 0) {
        header("location: index.php?status=error&msg=access_denied");
        exit;
    }
    mysqli_stmt_close($stmt_verify);
}

// --- File Handling ---
$upload_dir = "../uploads/materials/";
// Create directory if it doesn't exist
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$original_filename = basename($_FILES["material_file"]["name"]);
// Sanitize filename (basic)
$safe_filename = preg_replace("/[^a-zA-Z0-9-._]/", "_", $original_filename);
$target_file_path = $upload_dir . $safe_filename;

// To avoid overwriting, append a unique ID if file exists
$counter = 0;
while (file_exists($target_file_path)) {
    $filename_parts = pathinfo($safe_filename);
    $new_filename = $filename_parts['filename'] . '_' . time() . '.' . $filename_parts['extension'];
    $target_file_path = $upload_dir . $new_filename;
}

// Move the uploaded file
if (move_uploaded_file($_FILES["material_file"]["tmp_name"], $target_file_path)) {
    
    // --- Database Insertion ---
    $sql_insert = "INSERT INTO materials (class_id, meeting_id, title, description, file_path, file_name) VALUES (?, ?, ?, ?, ?, ?)";
    
    if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
        // We store the path relative from the root for the download link
        $db_file_path = "uploads/materials/" . basename($target_file_path);
        mysqli_stmt_bind_param($stmt_insert, "iissss", $class_id, $meeting_id, $title, $description, $db_file_path, $original_filename);

        if (mysqli_stmt_execute($stmt_insert)) {
            // Success
            header("location: detail_kelas.php?id={$class_id}&status=materi_sukses");
            exit;
        }
    }
}

// If we reach here, something went wrong
$redirect_url = "materi_form.php?class_id={$class_id}" . ($meeting_id ? "&meeting_id={$meeting_id}" : "");
error_log("File upload or DB insertion failed.");
header("location: {$redirect_url}&status=error&msg=upload_failed");
exit;

?>
