<?php
require_once 'config.php';

$errors = [];
$role = $full_name = $id_number = $email = $mobile = $username = $password = $confirm_password = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    var_dump($_POST);

    // Sanitize and validate role
    if (empty(trim($_POST["role"]))) {
        $errors[] = "Please select a role.";
    } else {
        $role_name_map = ['student' => 1, 'teacher' => 2, 'employee' => 3, 'guardian' => 4]; // Assuming these IDs exist in 'roles' table
        $selected_role_name = sanitize_input($_POST["role"]);
        if (array_key_exists($selected_role_name, $role_name_map)){
            $role_id = $role_name_map[$selected_role_name];
        } else {
            $errors[] = "Invalid role selected.";
        }
        // A more robust way would be to query the DB for role_id based on role_name
        // For now, using a map for simplicity, assuming roles table is pre-populated with these IDs.
        // Example: SELECT role_id FROM roles WHERE role_name = :role_name
    }

    // Sanitize and validate full name
    if (empty(trim($_POST["full_name"]))) {
        $errors[] = "Please enter your full name.";
    } else {
        $full_name = sanitize_input($_POST["full_name"]);
    }

    // Sanitize and validate ID number
    if (empty(trim($_POST["id_number"]))) {
        $errors[] = "Please enter your ID or Residence Number.";
    } else {
        $id_number = sanitize_input($_POST["id_number"]);
        // Check if ID number already exists
        $sql_check_id = "SELECT user_id FROM users WHERE id_number = :id_number";
        if($stmt_check_id = $pdo->prepare($sql_check_id)){
            $stmt_check_id->bindParam(":id_number", $id_number, PDO::PARAM_STR);
            if($stmt_check_id->execute()){
                if($stmt_check_id->rowCount() == 1){
                    $errors[] = "This ID number is already registered.";
                }
            } else{
                $errors[] = "Oops! Something went wrong checking ID number. Please try again later.";
            }
            unset($stmt_check_id);
        }
    }

    // Sanitize and validate email
    if (empty(trim($_POST["email"]))) {
        $errors[] = "Please enter your email address.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        $email = sanitize_input($_POST["email"]);
        // Check if email already exists
        $sql_check_email = "SELECT user_id FROM users WHERE email = :email";
        if($stmt_check_email = $pdo->prepare($sql_check_email)){
            $stmt_check_email->bindParam(":email", $email, PDO::PARAM_STR);
            if($stmt_check_email->execute()){
                if($stmt_check_email->rowCount() == 1){
                    $errors[] = "This email address is already registered.";
                }
            } else{
                $errors[] = "Oops! Something went wrong checking email. Please try again later.";
            }
            unset($stmt_check_email);
        }
    }

    // Sanitize mobile (optional)
    $mobile = sanitize_input($_POST["mobile"]);

    // Sanitize and validate username
    if (empty(trim($_POST["username"]))) {
        $errors[] = "Please enter a username.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{5,20}$/', trim($_POST["username"]))) {
        $errors[] = "Username must be 5-20 characters and can only contain letters, numbers, and underscores.";
    } else {
        $username = sanitize_input($_POST["username"]);
        // Check if username already exists
        $sql_check_username = "SELECT user_id FROM users WHERE username = :username";
        if($stmt_check_username = $pdo->prepare($sql_check_username)){
            $stmt_check_username->bindParam(":username", $username, PDO::PARAM_STR);
            if($stmt_check_username->execute()){
                if($stmt_check_username->rowCount() == 1){
                    $errors[] = "This username is already taken.";
                }
            } else{
                $errors[] = "Oops! Something went wrong checking username. Please try again later.";
            }
            unset($stmt_check_username);
        }
    }

    // Validate password
    if (empty(trim($_POST["password"]))) {
        $errors[] = "Please enter a password.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $errors[] = "Password must have at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validate confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $errors[] = "Please confirm your password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($errors) && ($password != $confirm_password)) {
            $errors[] = "Passwords do not match.";
        }
    }

    // Check input errors before inserting in database
    if (empty($errors)) {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);

        // Prepare an insert statement
        $sql = "INSERT INTO users (full_name, id_number, email, mobile, username, password_hash, role_id) VALUES (:full_name, :id_number, :email, :mobile, :username, :password_hash, :role_id)";

        if ($stmt = $pdo->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(":full_name", $full_name, PDO::PARAM_STR);
            $stmt->bindParam(":id_number", $id_number, PDO::PARAM_STR);
            $stmt->bindParam(":email", $email, PDO::PARAM_STR);
            $stmt->bindParam(":mobile", $mobile, PDO::PARAM_STR);
            $stmt->bindParam(":username", $username, PDO::PARAM_STR);
            $stmt->bindParam(":password_hash", $hashed_password, PDO::PARAM_STR);
            $stmt->bindParam(":role_id", $role_id, PDO::PARAM_INT);

            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                // Redirect to login page
                $_SESSION['success_message'] = "Registration successful! You can now login.";
                redirect(BASE_URL . "/login.php");
            } else {
                $errors[] = "Something went wrong. Please try again later.";
            }
            unset($stmt);
        }
    }



    // If there are errors, store them in session and redirect back to registration page
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        // Store submitted values to repopulate the form (optional, but good UX)
        $_SESSION['form_data'] = $_POST;
        redirect(BASE_URL . "/register.php");
    }

    // Close connection
    unset($pdo);
}
?>
