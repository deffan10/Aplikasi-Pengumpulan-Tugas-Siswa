<?php
// Initialize the session
session_start();
 
// Check if the user is logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    
    // Check the user's role
    $role = $_SESSION["role"];

    // Redirect based on role
    if ($role == 'admin') {
        header("location: admin/index.php");
    } elseif ($role == 'guru') {
        header("location: guru/index.php");
    } elseif ($role == 'siswa') {
        header("location: siswa/index.php");
    } else {
        // If role is not set or unknown, logout for safety
        header("location: logout.php");
    }
    exit;

} else {
    // If not logged in, redirect to login page
    header("location: login.php");
    exit;
}
?>