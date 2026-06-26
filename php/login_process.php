<?php
require_once 'config.php';

$errors = [];
$username_email = $password = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sanitize and validate username/email
    if (empty(trim($_POST["username_email"]))) {
        $errors[] = "Please enter your username or email.";
    } else {
        $username_email = sanitize_input($_POST["username_email"]);
    }

    // Sanitize and validate password
    if (empty(trim($_POST["password"]))) {
        $errors[] = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    if (empty($errors)) {
        // Prepare a select statement
        // Check if input is email or username
        if (filter_var($username_email, FILTER_VALIDATE_EMAIL)) {
            $sql = "SELECT user_id, username, password_hash, role_id, full_name FROM users WHERE email = :username_email AND is_active = 1";
        } else {
            $sql = "SELECT user_id, username, password_hash, role_id, full_name FROM users WHERE username = :username_email AND is_active = 1";
        }

        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":username_email", $username_email, PDO::PARAM_STR);

            if ($stmt->execute()) {
                if ($stmt->rowCount() == 1) {
    //                    $row = $stmt->fetch();
    // var_dump($row); exit;
                    if ($row = $stmt->fetch()) {
                        $user_id = $row["user_id"];
                        $username = $row["username"];
                        $hashed_password = $row["password_hash"];
                        $role_id = $row["role_id"];
                        $full_name = $row["full_name"];

                        if (password_verify($password, $hashed_password)) {
                            // Password is correct, so start a new session
                            if (session_status() == PHP_SESSION_NONE) {
                                session_start();
                           // die("كلمة المرور غير صحيحة");
                            }
 

                            // Store data in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["user_id"] = $user_id;
                            $_SESSION["username"] = $username;
                            $_SESSION["role_id"] = $role_id;
                            $_SESSION["full_name"] = $full_name;

                            // Update last_login_date
                            $update_sql = "UPDATE users SET last_login_date = CURRENT_TIMESTAMP WHERE user_id = :user_id";
                            if($update_stmt = $pdo->prepare($update_sql)){
                                $update_stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
                                $update_stmt->execute();
                                unset($update_stmt);
                            }
                        // var_dump($role_id); exit;

                            // Redirect user to appropriate dashboard based on role
                            // For now, redirect to a generic user dashboard page, will refine later
                            if ($role_id == 5) { // Assuming 5 is Admin role_id, adjust as per your roles table
                                //   die("Redirecting to admin dashboard");
                                redirect(BASE_URL . "/admin_dashboard.php"); // Placeholder for admin dashboard
                            } else {
                                redirect(BASE_URL . "/user_dashboard.php"); // Placeholder for user dashboard
                            }
                        } else {
                            // Password is not valid
                            $errors[] = "Invalid username/email or password.";
                        }
                    }
                } else {
                    // No account found with that username/email or account is inactive
                    $errors[] = "Invalid username/email or password.";
                }
            } else {
                $errors[] = "Oops! Something went wrong. Please try again later.";
            }
            unset($stmt);
        }
    }

    if (!empty($errors)) {
        $_SESSION["login_errors"] = $errors;
        redirect(BASE_URL . "/login.php");
    }

    unset($pdo);
}
?>