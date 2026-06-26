<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Request Types - Admin Panel</title>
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

        // Fetch departments for dropdown
        $departments = [];
        try {
            $stmt_dept_fetch = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name ASC");
            $departments = $stmt_dept_fetch->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching departments for request types: " . $e->getMessage());
        }

        // Handle Add Request Type
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_request_type'])) {
            $rt_name = sanitize_input($_POST['request_type_name']);
            $rt_description = sanitize_input($_POST['request_type_description']);
            $rt_department_id = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;

            if (!empty($rt_name) && $rt_department_id > 0) {
                try {
                    // Check if request type already exists for this department
                    $check_sql = "SELECT request_type_id FROM request_types WHERE request_type_name = :request_type_name AND department_id = :department_id";
                    $check_stmt = $pdo->prepare($check_sql);
                    $check_stmt->bindParam(":request_type_name", $rt_name, PDO::PARAM_STR);
                    $check_stmt->bindParam(":department_id", $rt_department_id, PDO::PARAM_INT);
                    $check_stmt->execute();
                    if ($check_stmt->rowCount() > 0) {
                        $_SESSION['error_message'] = "This request type already exists for the selected department.";
                    } else {
                        $sql = "INSERT INTO request_types (request_type_name, description, department_id) VALUES (:request_type_name, :description, :department_id)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->bindParam(':request_type_name', $rt_name, PDO::PARAM_STR);
                        $stmt->bindParam(':description', $rt_description, PDO::PARAM_STR);
                        $stmt->bindParam(':department_id', $rt_department_id, PDO::PARAM_INT);
                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "Request type added successfully.";
                        } else {
                            $_SESSION['error_message'] = "Failed to add request type.";
                        }
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
                }
            } else {
                $_SESSION['error_message'] = "Request type name and department are required.";
            }
            redirect(BASE_URL . "/admin_manage_request_types.php");
            exit;
        }

        // Handle Delete Request Type
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_request_type'])) {
            $rt_id_to_delete = isset($_POST['request_type_id']) ? (int)$_POST['request_type_id'] : 0;
            if ($rt_id_to_delete > 0) {
                try {
                    // Check for dependencies (requests) before deleting
                    $check_reqs_sql = "SELECT COUNT(*) FROM requests WHERE request_type_id = :request_type_id";
                    $stmt_reqs = $pdo->prepare($check_reqs_sql);
                    $stmt_reqs->bindParam(':request_type_id', $rt_id_to_delete, PDO::PARAM_INT);
                    $stmt_reqs->execute();
                    $reqs_count = $stmt_reqs->fetchColumn();

                    if ($reqs_count > 0) {
                        $_SESSION['error_message'] = "Cannot delete request type. It is associated with existing requests.";
                    } else {
                        $sql_delete = "DELETE FROM request_types WHERE request_type_id = :request_type_id";
                        $stmt_delete = $pdo->prepare($sql_delete);
                        $stmt_delete->bindParam(':request_type_id', $rt_id_to_delete, PDO::PARAM_INT);
                        if ($stmt_delete->execute()) {
                            $_SESSION['success_message'] = "Request type deleted successfully.";
                        } else {
                            $_SESSION['error_message'] = "Failed to delete request type.";
                        }
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
                }
            }
            redirect(BASE_URL . "/admin_manage_request_types.php");
            exit;
        }

        // Fetch all request types with department names
        $request_types_list = [];
        try {
            $stmt_list = $pdo->query("SELECT rt.request_type_id, rt.request_type_name, rt.description, d.department_name 
                                       FROM request_types rt
                                       JOIN departments d ON rt.department_id = d.department_id
                                       ORDER BY d.department_name ASC, rt.request_type_name ASC");
            $request_types_list = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Admin Manage Request Types Error: " . $e->getMessage());
            echo "<p>Error loading request types list. Please try again later.</p>";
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
                    <li><a href="admin_manage_departments.php">Departments</a></li>
                    <li><a href="admin_manage_request_types.php" class="active">Request Types</a></li>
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
                <li><a href="admin_manage_departments.php">Manage Departments</a></li>
                <li><a href="admin_manage_request_types.php" class="active">Manage Request Types</a></li>
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>Manage Request Types</h2>
            <?php 
                if(isset($_SESSION["success_message"])){
                    echo '<div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">'.htmlspecialchars($_SESSION["success_message"])."</div>";
                    unset($_SESSION["success_message"]);
                }
                if(isset($_SESSION["error_message"])){
                    echo '<div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">'.phpspecialchars($_SESSION["error_message"])."</div>";
                    unset($_SESSION["error_message"]);
                }
            ?>

            <div class="auth-form-container" style="max-width: 700px; margin: 20px 0;">
                <h3>Add New Request Type</h3>
                <form method="POST" action="admin_manage_request_types.php">
                    <div class="form-group">
                        <label for="department_id_rt">Department</label>
                        <select id="department_id_rt" name="department_id" required>
                            <option value="" disabled selected>-- Select Department --</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department_id']); ?>"><?php echo htmlspecialchars($dept['department_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="request_type_name">Request Type Name</label>
                        <input type="text" id="request_type_name" name="request_type_name" required>
                    </div>
                    <div class="form-group">
                        <label for="request_type_description">Description (Optional)</label>
                        <textarea id="request_type_description" name="request_type_description" rows="3"></textarea>
                    </div>
                    <button type="submit" name="add_request_type" class="btn">Add Request Type</button>
                </form>
            </div>

            <h3>Existing Request Types</h3>
            <?php if (empty($request_types_list)): ?>
                <p>No request types found. Add one using the form above.</p>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Request Type Name</th>
                            <th>Department</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($request_types_list as $rt): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rt["request_type_id"]); ?></td>
                                <td><?php echo htmlspecialchars($rt["request_type_name"]); ?></td>
                                <td><?php echo htmlspecialchars($rt["department_name"]); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($rt["description"])); ?></td>
                                <td>
                                    <!-- Edit button can be added here later -->
                                    <form method="POST" action="admin_manage_request_types.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this request type? This action cannot be undone.');">
                                        <input type="hidden" name="request_type_id" value="<?php echo $rt['request_type_id']; ?>">
                                        <button type="submit" name="delete_request_type" class="btn btn-secondary" style="padding:5px 8px; font-size:0.8em; background-color:#e74c3c;">Delete</button>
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

