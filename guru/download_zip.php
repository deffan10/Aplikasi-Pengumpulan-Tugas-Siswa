<?php
session_start();
require_once '../server/config.php';

// --- Security & Initialization ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'guru') {
    header("HTTP/1.1 403 Forbidden");
    exit("You are not authorized to access this page.");
}
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit("Assignment ID is missing.");
}

$assignment_id = $_GET['id'];
$teacher_id = $_SESSION['id'];

// 1. Verify teacher owns the class this assignment belongs to & get assignment title
$sql_verify = "
    SELECT a.title
    FROM assignments a
    JOIN classes c ON a.class_id = c.id
    WHERE a.id = ? AND c.teacher_id = ?
";
$assignment_info = null;
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $assignment_id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    $result = mysqli_stmt_get_result($stmt_verify);
    if (mysqli_num_rows($result) == 1) {
        $assignment_info = mysqli_fetch_assoc($result);
    } else {
        header("HTTP/1.1 403 Forbidden");
        exit("Access denied to this assignment.");
    }
    mysqli_stmt_close($stmt_verify);
} else {
    header("HTTP/1.1 500 Internal Server Error");
    exit("Database query failed.");
}

// 2. Fetch all submission file paths for this assignment
$submissions = [];
$sql_submissions = "
    SELECT u.full_name, s.file_path, s.file_name
    FROM submissions s
    JOIN users u ON s.student_id = u.id
    WHERE s.assignment_id = ?
";
if($stmt_submissions = mysqli_prepare($conn, $sql_submissions)) {
    mysqli_stmt_bind_param($stmt_submissions, "i", $assignment_id);
    mysqli_stmt_execute($stmt_submissions);
    $result = mysqli_stmt_get_result($stmt_submissions);
    while($row = mysqli_fetch_assoc($result)) {
        $submissions[] = $row;
    }
    mysqli_stmt_close($stmt_submissions);
}

if (empty($submissions)) {
    // Redirect back with a message if no submissions
    header("location: lihat_tugas.php?id=" . $assignment_id . "&status=no_files");
    exit;
}

// --- ZIP Creation ---
$zip = new ZipArchive();
$zip_filename = sys_get_temp_dir() . '/assignment_' . $assignment_id . '_' . time() . '.zip';

if ($zip->open($zip_filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
    exit("Cannot open <$zip_filename>\n");
}

// Add files to the zip
foreach ($submissions as $submission) {
    $file_to_add = realpath('../' . $submission['file_path']);
    if ($file_to_add && file_exists($file_to_add)) {
        // Sanitize student name for the filename
        $safe_student_name = preg_replace('/[^a-zA-Z0-9-_\]/', '', str_replace(' ', '_', $submission['full_name']));
        $new_filename = $safe_student_name . '_' . $submission['file_name'];
        $zip->addFile($file_to_add, $new_filename);
    }
}

$zip->close();

// --- HTTP Headers for Download ---
$download_filename = preg_replace('/[^a-zA-Z0-9-_\]/', '', str_replace(' ', '_', $assignment_info['title'])) . '.zip';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $download_filename . '"');
header('Content-Length: ' . filesize($zip_filename));
header('Pragma: no-cache');
header('Expires: 0');

// Send the file and delete it
readfile($zip_filename);
unlink($zip_filename);

exit;
?>