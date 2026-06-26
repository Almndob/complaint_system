<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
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

        // Handle user activation/deactivation
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_action'])) {
            $user_id_to_action = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
            $action = $_POST['user_action']; // 'activate' or 'deactivate'

            if ($user_id_to_action > 0 && ($action == 'activate' || $action == 'deactivate')) {
                $new_status = ($action == 'activate') ? 1 : 0;
                try {
                    $sql_update_user = "UPDATE users SET is_active = :is_active WHERE user_id = :user_id";
                    $stmt_update_user = $pdo->prepare($sql_update_user);
                    $stmt_update_user->bindParam(':is_active', $new_status, PDO::PARAM_INT);
                    $stmt_update_user->bindParam(':user_id', $user_id_to_action, PDO::PARAM_INT);
                    if ($stmt_update_user->execute()) {
                        $_SESSION['success_message'] = "User status updated successfully.";
                    } else {
                        $_SESSION['error_message'] = "Failed to update user status.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
                }
                redirect(BASE_URL . "/admin_manage_users.php");
                exit;
            }
        }

        $users_list = [];
        $filter_role = isset($_GET['role_id']) ? (int)$_GET['role_id'] : '';
        $filter_status_active = isset($_GET['is_active']) ? $_GET['is_active'] : ''; // '1' for active, '0' for inactive, '' for all
        $search_user = isset($_GET['search_user']) ? sanitize_input($_GET['search_user']) : '';

        // Fetch roles for filter
        $roles = [];
        try {
            $stmt_roles = $pdo->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");
            $roles = $stmt_roles->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching roles for admin user management: " . $e->getMessage());
        }

        try {
            $sql = "SELECT u.user_id, u.full_name, u.username, u.email, u.id_number, u.is_active, u.registration_date, r.role_name 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.role_id 
                    WHERE u.role_id != 5"; // Exclude other admins from this list for simplicity, or handle admin management separately
            
            $params = [];

            if (!empty($filter_role)) {
                $sql .= " AND u.role_id = :role_id";
                $params[':role_id'] = $filter_role;
            }
            if ($filter_status_active !== '') {
                $sql .= " AND u.is_active = :is_active";
                $params[':is_active'] = (int)$filter_status_active;
            }
            if (!empty($search_user)) {
                $sql .= " AND (u.full_name LIKE :search_user OR u.username LIKE :search_user OR u.email LIKE :search_user OR u.id_number LIKE :search_user)";
                $params[':search_user'] = "%{$search_user}%";
            }
            $sql .= " ORDER BY u.registration_date DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $users_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Admin Manage Users Error: " . $e->getMessage());
            echo "<p>Error loading users list. Please try again later.</p>";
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
                    <li><a href="admin_manage_users.php" class="active">Users</a></li>
                    <li><a href="admin_manage_departments.php">Departments</a></li>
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
                <li><a href="admin_manage_users.php" class="active">Manage Users</a></li>
                <li><a href="admin_manage_departments.php">Manage Departments</a></li>
                <li><a href="admin_manage_request_types.php">Manage Request Types</a></li>
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>Manage Users</h2>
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

            <form method="GET" action="admin_manage_users.php" class="filter-form" style="margin-bottom: 20px; padding:15px; background-color:#f9f9f9; border-radius:5px;">
                <div style="display:flex; flex-wrap:wrap; gap:15px;">
                    <div class="form-group" style="flex:1;">
                        <label for="role_filter">Filter by Role:</label>
                        <select name="role_id" id="role_filter">
                            <option value="">All Roles</option>
                            <?php foreach ($roles as $role_opt): if($role_opt['role_id'] == 5) continue; // Skip admin role in filter options ?>
                                <option value="<?php echo htmlspecialchars($role_opt['role_id']); ?>" <?php echo ($filter_role == $role_opt['role_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($role_opt['role_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="status_filter_active">Filter by Status:</label>
                        <select name="is_active" id="status_filter_active">
                            <option value="">All</option>
                            <option value="1" <?php echo ($filter_status_active === '1') ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo ($filter_status_active === '0') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label for="search_user_input">Search User:</label>
                        <input type="text" name="search_user" id="search_user_input" value="<?php echo htmlspecialchars($search_user); ?>" placeholder="Name, Username, Email, ID...">
                    </div>
                    <div class="form-group" style="align-self:flex-end;">
                        <button type="submit" class="btn">Filter Users</button>
                    </div>
                </div>
            </form>

            <?php if (empty($users_list)): ?>
                <p>No users found matching your criteria.</p>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>ID Number</th>
                            <th>Role</th>
                            <th>Registered On</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users_list as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user["full_name"]); ?></td>
                                <td><?php echo htmlspecialchars($user["username"]); ?></td>
                                <td><?php echo htmlspecialchars($user["email"]); ?></td>
                                <td><?php echo htmlspecialchars($user["id_number"]); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($user["role_name"])); ?></td>
                                <td><?php echo htmlspecialchars(date("Y-m-d", strtotime($user["registration_date"]))); ?></td>
                                <td>
                                    <?php if ($user["is_active"] == 1): ?>
                                        <span class="status-badge status-completed">Active</span>
                                    <?php else: ?>
                                        <span class="status-badge status-rejected">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="admin_manage_users.php" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <?php if ($user["is_active"] == 1): ?>
                                            <button type="submit" name="user_action" value="deactivate" class="btn btn-secondary" style="padding:5px 8px; font-size:0.8em; background-color:#e74c3c;">Deactivate</button>
                                        <?php else: ?>
                                            <button type="submit" name="user_action" value="activate" class="btn" style="padding:5px 8px; font-size:0.8em; background-color:#2ecc71;">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                    <!-- Add Edit/Delete buttons if needed, requires more logic -->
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

