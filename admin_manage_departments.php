<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Departments - Admin Panel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php 
        require_once 'php/config.php';
        // Check if the user is logged in and is an admin
        if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["role_id"]) || $_SESSION["role_id"] != 5){ // Assuming 5 is Admin role_id
            redirect(BASE_URL . "/login.php");
            exit;
        }

        // Handle Add Department
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_department'])) {
            $dept_name = sanitize_input($_POST['department_name']);
            $dept_description = sanitize_input($_POST['department_description']);

            if (!empty($dept_name)) {
                try {
                    // Check if department already exists
                    $check_sql = "SELECT department_id FROM departments WHERE department_name = :department_name";
                    $check_stmt = $pdo->prepare($check_sql);
                    $check_stmt->bindParam(":department_name", $dept_name, PDO::PARAM_STR);
                    $check_stmt->execute();
                    if ($check_stmt->rowCount() > 0) {
                        $_SESSION['error_message'] = "Department with this name already exists.";
                    } else {
                        $sql = "INSERT INTO departments (department_name, description) VALUES (:department_name, :description)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->bindParam(':department_name', $dept_name, PDO::PARAM_STR);
                        $stmt->bindParam(':description', $dept_description, PDO::PARAM_STR);
                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "Department added successfully.";
                        } else {
                            $_SESSION['error_message'] = "Failed to add department.";
                        }
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error_message'] = "Department name cannot be empty.";
            }
            redirect(BASE_URL . "/admin_manage_departments.php");
            exit;
        }
        
        // Handle Delete Department
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_department'])) {
            $dept_id_to_delete = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;
            if ($dept_id_to_delete > 0) {
                try {
                    // Check for dependencies (request_types, requests) before deleting
                    $check_req_types_sql = "SELECT COUNT(*) FROM request_types WHERE department_id = :department_id";
                    $stmt_req_types = $pdo->prepare($check_req_types_sql);
                    $stmt_req_types->bindParam(':department_id', $dept_id_to_delete, PDO::PARAM_INT);
                    $stmt_req_types->execute();
                    $req_types_count = $stmt_req_types->fetchColumn();

                    $check_reqs_sql = "SELECT COUNT(*) FROM requests WHERE department_id = :department_id";
                    $stmt_reqs = $pdo->prepare($check_reqs_sql);
                    $stmt_reqs->bindParam(':department_id', $dept_id_to_delete, PDO::PARAM_INT);
                    $stmt_reqs->execute();
                    $reqs_count = $stmt_reqs->fetchColumn();

                    if ($req_types_count > 0 || $reqs_count > 0) {
                        $_SESSION['error_message'] = "Cannot delete department. It is associated with request types or requests.";
                    } else {
                        $sql_delete = "DELETE FROM departments WHERE department_id = :department_id";
                        $stmt_delete = $pdo->prepare($sql_delete);
                        $stmt_delete->bindParam(':department_id', $dept_id_to_delete, PDO::PARAM_INT);
                        if ($stmt_delete->execute()) {
                            $_SESSION['success_message'] = "Department deleted successfully.";
                        } else {
                            $_SESSION['error_message'] = "Failed to delete department.";
                        }
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
                }
            }
            redirect(BASE_URL . "/admin_manage_departments.php");
            exit;
        }

        // Fetch all departments
        $departments_list = [];
        try {
            $stmt_list = $pdo->query("SELECT department_id, department_name, description FROM departments ORDER BY department_name ASC");
            $departments_list = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Admin Manage Departments Error: " . $e->getMessage());
            echo "<p>Error loading departments list. Please try again later.</p>";
        }
    ?>
    <header>
        <div class="container">
            <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education  - Admin</div>
            <nav>
                <ul>
                    <li><a href="admin_dashboard.php">Dashboard</a></li>
                    <li><a href="admin_all_requests.php">All Requests</a></li>
                    <li><a href="admin_manage_users.php">Users</a></li>
                    <li><a href="admin_manage_departments.php" class="active">Departments</a></li>
                    <li><a href="admin_manage_request_types.php">Request Types</a></li>
                    <li><a href="php/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="dashboard-container">
        <aside class="sidebar">
            <h3>Admin Menu</h3>
            <ul>
                <li><a href="admin_dashboard.php">Overview</a></li>
                <li><a href="admin_all_requests.php">Manage All Requests</a></li>
                <li><a href="admin_manage_users.php">Manage Users</a></li>
                <li><a href="admin_manage_departments.php" class="active">Manage Departments</a></li>
                <li><a href="admin_manage_request_types.php">Manage Request Types</a></li>
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>Manage Departments</h2>
            <?php 
                if(isset($_SESSION["success_message"])){
                    echo '<div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">'.phpspecialchars($_SESSION["success_message"])."</div>";
                    unset($_SESSION["success_message"]);
                }
                if(isset($_SESSION["error_message"])){
                    echo '<div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">'.phpspecialchars($_SESSION["error_message"])."</div>";
                    unset($_SESSION["error_message"]);
                }
            ?>

            <div class="auth-form-container" style="max-width: 700px; margin: 20px 0;">
                <h3>Add New Department</h3>
                <form method="POST" action="admin_manage_departments.php">
                    <div class="form-group">
                        <label for="department_name">Department Name</label>
                        <input type="text" id="department_name" name="department_name" required>
                    </div>
                    <div class="form-group">
                        <label for="department_description">Description (Optional)</label>
                        <textarea id="department_description" name="department_description" rows="3"></textarea>
                    </div>
                    <button type="submit" name="add_department" class="btn">Add Department</button>
                </form>
            </div>

            <h3>Existing Departments</h3>
            <?php if (empty($departments_list)): ?>
                <p>No departments found. Add one using the form above.</p>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments_list as $dept): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dept["department_id"]); ?></td>
                                <td><?php echo htmlspecialchars($dept["department_name"]); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($dept["description"])); ?></td>
                                <td>
                                    <!-- Edit button can be added here later -->
                                    <form method="POST" action="admin_manage_departments.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this department? This action cannot be undone.');">
                                        <input type="hidden" name="department_id" value="<?php echo $dept['department_id']; ?>">
                                        <button type="submit" name="delete_department" class="btn btn-secondary" style="padding:5px 8px; font-size:0.8em; background-color:#e74c3c;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="copyright">
                <p>&copy; <?php echo date("Y"); ?> Complaint Management System. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>

