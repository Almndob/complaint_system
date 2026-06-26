<?php
// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'php/config.php'; // Includes the database connection and helper functions

$errors = [];
$success = "";

// Retain form data on submission to improve user experience
$role = $_POST['role'] ?? '';
$full_name = $_POST['full_name'] ?? '';
$id_number = $_POST['id_number'] ?? '';
$email = $_POST['email'] ?? '';
$mobile = $_POST['mobile'] ?? '';
$username = $_POST['username'] ?? '';

// Process the form only when the final "Register" button is clicked
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // --- Server-Side Validation ---
    if (empty($role)) $errors[] = "Please select a role.";
    if (empty($full_name)) $errors[] = "Please enter your full name.";
    if (empty($id_number)) {
        $errors[] = "Please enter your ID Number.";
    } elseif (!preg_match('/^[0-9]{10}$/', $id_number)) {
        $errors[] = "ID Number must be 10 digits.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Please enter a valid email address.";
    if (empty($username)) $errors[] = "Please enter a username.";
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters long.";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match.";

    // --- Database Checks (only if validation passes) ---
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email OR username = :username");
        $stmt->execute(['email' => $email, 'username' => $username]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "This email or username is already registered.";
        }
    }

    // --- Data Insertion (only if all checks pass) ---
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $role_map = ['student' => 1, 'teacher' => 2, 'employee' => 3, 'guardian' => 4, 'admin' => 5];
        $role_id = $role_map[$role] ?? 0;

        if ($role_id > 0) {
            $sql = "INSERT INTO users (full_name, id_number, email, mobile, username, password_hash, role_id) 
                    VALUES (:full_name, :id_number, :email, :mobile, :username, :password_hash, :role_id)";
            $stmt = $pdo->prepare($sql);
            
            $params = [
                'full_name' => $full_name,
                'id_number' => $id_number,
                'email' => $email,
                'mobile' => $mobile,
                'username' => $username,
                'password_hash' => $hashed_password,
                'role_id' => $role_id
            ];

            if ($stmt->execute($params)) {
                // On success, redirect to the login page
                redirect('login.php'); // Using the function from config.php
            } else {
                $errors[] = "An error occurred during registration. Please try again.";
            }
        } else {
            $errors[] = "The selected role is invalid.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Complaint and Request System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-step { display: none; }
        .form-step.active { display: block; }
        .step-indicator { display: flex; justify-content: space-between; margin-bottom: 2rem; }
        .step-item { text-align: center; color: #ccc; flex: 1; }
        .step-item .step-number { border: 2px solid #ccc; border-radius: 50%; width: 30px; height: 30px; line-height: 26px; margin: 0 auto 5px; }
        .step-item.active { color: #007bff; }
        .step-item.active .step-number { border-color: #007bff; }
        .step-item.completed { color: #28a745; }
        .step-item.completed .step-number { border-color: #28a745; background-color: #28a745; color: white; }
    </style>
</head>
<body>
<header>
    <div class="container">
        <img src="images/logos.jpg" alt="Ministry of Education Logo">
        <div class="logo">Ministry of Education</div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php" class="active">Register</a></li>
                <li><a href="track_request_public.php">Track Request</a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
<section class="container">
    <div class="auth-form-container">
        <h2>Create Your Account</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err) echo "<p>$err</p>"; ?>
            </div>
        <?php endif; ?>

        <form id="registrationForm" method="POST" action="register.php" novalidate>
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step-item active" data-step="1"><div class="step-number">1</div><div>Role</div></div>
                <div class="step-item" data-step="2"><div class="step-number">2</div><div>Personal Info</div></div>
                <div class="step-item" data-step="3"><div class="step-number">3</div><div>Credentials</div></div>
            </div>

            <!-- Step 1: Select Role -->
            <div class="form-step active" id="step1">
                <div class="form-group">
                    <label for="role">Select Your Role</label>
                    <select id="role" name="role" required>
                        <option value="" disabled <?php if (empty($role)) echo 'selected'; ?>>-- Select --</option>
                        <option value="student" <?php if ($role == 'student') echo 'selected'; ?>>Student</option>
                        <option value="teacher" <?php if ($role == 'teacher') echo 'selected'; ?>>Teacher</option>
                        <option value="employee" <?php if ($role == 'employee') echo 'selected'; ?>>Employee</option>
                        <option value="guardian" <?php if ($role == 'guardian') echo 'selected'; ?>>Guardian</option>
                        <option value="admin" <?php if ($role == 'admin') echo 'selected'; ?>>Admin</option>
                    </select>
                </div>
                <div class="form-navigation"><button type="button" class="btn next-step">Next</button></div>
            </div>

            <!-- Step 2: Personal Info -->
            <div class="form-step" id="step2">
                <div class="form-group"><label for="full_name">Full Name</label><input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required></div>
                <div class="form-group"><label for="id_number">ID/Residence Number</label><input type="text" id="id_number" name="id_number" value="<?php echo htmlspecialchars($id_number); ?>" required pattern="\d{10}"></div>
                <div class="form-group"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required></div>
                <div class="form-group"><label for="mobile">Mobile Number (Optional)</label><input type="tel" id="mobile" name="mobile" value="<?php echo htmlspecialchars($mobile); ?>"></div>
                <div class="form-navigation"><button type="button" class="btn btn-secondary prev-step">Previous</button><button type="button" class="btn next-step">Next</button></div>
            </div>

            <!-- Step 3: Credentials -->
            <div class="form-step" id="step3">
                <div class="form-group"><label for="username">Username</label><input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required></div>
                <div class="form-group"><label for="password_reg">Password</label><input type="password" id="password_reg" name="password" required minlength="8"></div>
                <div class="form-group"><label for="confirm_password">Confirm Password</label><input type="password" id="confirm_password" name="confirm_password" required></div>
                <div class="form-navigation"><button type="button" class="btn btn-secondary prev-step">Previous</button><button type="submit" name="register" class="btn">Register</button></div>
            </div>
        </form>

        <div class="form-links"><p>Already have an account? <a href="login.php">Login here</a></p></div>
    </div>
</section>
</main>

<footer>
    <div class="container">
        <p>&copy; <?php echo date('Y'); ?> Complaint Management System. All Rights Reserved.</p>
    </div>
</footer>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const steps = Array.from(document.querySelectorAll(".form-step"));
    const stepIndicators = Array.from(document.querySelectorAll(".step-indicator .step-item"));
    let currentStep = 1;

    function showStep(stepNumber) {
        steps.forEach(step => step.classList.remove("active"));
        document.getElementById(`step${stepNumber}`).classList.add("active");
        stepIndicators.forEach((indicator, index) => {
            indicator.classList.remove("active", "completed");
            if (index + 1 < stepNumber) indicator.classList.add("completed");
            else if (index + 1 === stepNumber) indicator.classList.add("active");
        });
        currentStep = stepNumber;
    }

    function validateStep(stepNumber) {
        const currentStepFields = steps[stepNumber - 1].querySelectorAll("[required]");
        let isValid = true;
        for (const field of currentStepFields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                isValid = false;
                break; 
            }
        }
        return isValid;
    }

    document.querySelectorAll(".next-step").forEach(button => {
        button.addEventListener("click", () => {
            if (validateStep(currentStep) && currentStep < steps.length) {
                showStep(currentStep + 1);
            }
        });
    });

    document.querySelectorAll(".prev-step").forEach(button => {
        button.addEventListener("click", () => {
            if (currentStep > 1) showStep(currentStep - 1);
        });
    });

    <?php if (!empty($errors)): ?>
        showStep(3);
    <?php endif; ?>
});
</script>
</body>
</html>
