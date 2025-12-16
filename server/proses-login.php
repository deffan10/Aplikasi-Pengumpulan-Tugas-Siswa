<?php
session_start();
require_once 'config.php';

// Ensure the script is accessed via a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        header("location: ../login.php?error=1"); // Empty fields
        exit;
    }

    // Use prepared statements for security
    $sql = "SELECT id, username, password, full_name, role FROM users WHERE username = ?";

    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $param_username);
        $param_username = $username;

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) == 1) {
                mysqli_stmt_bind_result($stmt, $id, $username, $hashed_password, $full_name, $role);
                
                if (mysqli_stmt_fetch($stmt)) {
                    // Verify the password against the stored hash
                    if (password_verify($password, $hashed_password)) {
                        
                        // Password is correct, start a new session
                        session_regenerate_id(true);
                        
                        // Store data in session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $id;
                        $_SESSION["username"] = $username;
                        $_SESSION["full_name"] = $full_name;
                        $_SESSION["role"] = $role;
                        
                        // Redirect user based on their role
                        switch ($role) {
                            case 'admin':
                                header("location: ../admin/index.php");
                                break;
                            case 'guru':
                                header("location: ../guru/index.php");
                                break;
                            case 'siswa':
                                header("location: ../siswa/index.php");
                                break;
                            default:
                                // Should not happen if data is consistent
                                header("location: ../login.php?error=3"); // Unknown role
                                break;
                        }
                        exit;

                    } else {
                        // Password is not valid
                        header("location: ../login.php?error=1");
                        exit;
                    }
                }
            } else {
                // Username doesn't exist
                header("location: ../login.php?error=1");
                exit;
            }
        } else {
            // SQL execution error
            error_log("Execute failed: " . mysqli_error($conn));
            header("location: ../login.php?error=4"); // System error
            exit;
        }

        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($conn);

} else {
    // Redirect to login if not a POST request
    header("location: ../login.php");
    exit;
}
?>
