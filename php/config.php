<?php
// Database Configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Replace with your database username
define('DB_PASSWORD', ''); // Replace with your database password
define('DB_NAME', 'complaint_system_db'); // Replace with your database name

// Attempt to connect to MySQL database
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e){
    // Log error to a file or display a generic error message
    // For development, you can display the error, but for production, log it.
    error_log("ERROR: Could not connect. " . $e->getMessage());
    die("ERROR: Could not connect to the database. Please try again later."); // Generic message for users
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Base URL - useful for redirects and links
// Detect if HTTPS is used
// $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
// // Get the host name
// $host = $_SERVER['HTTP_HOST'];
// // Get the current script's directory, then go up one level for the project root
// $script_dir = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
// $project_root_path = rtrim(dirname($script_dir), '/\\'); // Remove trailing slash if present

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];

// أضف المنفذ إذا لم يكن 80 أو 443
if ($_SERVER['SERVER_PORT'] != 80 && $_SERVER['SERVER_PORT'] != 443) {
    if (strpos($host, ':') === false) {
        $host .= ':' . $_SERVER['SERVER_PORT'];
    }
}

// تحديد مجلد المشروع بناءً على مكان config.php
$project_root_path = '/complaint_system'; // ثبّته يدوياً بدل الاعتماد على dirname()

define('BASE_URL', $protocol . $host . $project_root_path);


// إعادة التوجيه الآمن
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Password Hashing Options
define('PASSWORD_COST', 12); // Cost factor for bcrypt

?>

