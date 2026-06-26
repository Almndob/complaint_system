<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Requests - Admin Panel</title>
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

        $all_requests = [];
        $filter_status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        $filter_department = isset($_GET['department_id']) ? (int)$_GET['department_id'] : '';
        $filter_user = isset($_GET['user_name']) ? sanitize_input($_GET['user_name']) : ''; // Search by user name
        $search_keyword = isset($_GET['keyword']) ? sanitize_input($_GET['keyword']) : ''; // General keyword search

        // Fetch departments for filter
        $departments = [];
        try {
            $stmt_dept = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name ASC");
            $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching departments for admin: " . $e->getMessage());
        }

        try {
            $sql = "SELECT r.request_id, r.request_code, r.title, r.status, r.submission_date, 
                           d.department_name, rt.request_type_name, u.full_name as user_full_name, u.username as user_username
                    FROM requests r
                    JOIN users u ON r.user_id = u.user_id
                    JOIN departments d ON r.department_id = d.department_id
                    JOIN request_types rt ON r.request_type_id = rt.request_type_id
                    WHERE 1=1"; // Start with a true condition to append filters
            
            $params = [];

            if (!empty($filter_status)) {
                $sql .= " AND r.status = :status";
                $params[":status"] = $filter_status;
            }
            if (!empty($filter_department)) {
                $sql .= " AND r.department_id = :department_id";
                $params[":department_id"] = $filter_department;
            }
            if (!empty($filter_user)) {
                $sql .= " AND (u.full_name LIKE :user_name OR u.username LIKE :user_name)";
                $params[":user_name"] = "%{$filter_user}%";
            }
            if (!empty($search_keyword)) {
                $sql .= " AND (r.title LIKE :keyword OR r.request_code LIKE :keyword OR rt.request_type_name LIKE :keyword OR r.description LIKE :keyword)";
                $params[":keyword"] = "%{$search_keyword}%";
            }
            $sql .= " ORDER BY r.submission_date DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $all_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Admin All Requests Error: " . $e->getMessage());
            echo "<p>Error loading requests. Please try again later.</p>";
        }
    ?>
    <header>
        <div class="container">
            <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education - Admin</div>
            <nav>
                <ul>
                    <li><a href="admin_dashboard.php">Dashboard</a></li>
                    <li><a href="admin_all_requests.php" class="active">All Requests</a></li>
                    <li><a href="admin_manage_users.php">Users</a></li>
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
                <li><a href="admin_all_requests.php" class="active">Manage All Requests</a></li>
                <li><a href="admin_manage_users.php">Manage Users</a></li>
                <li><a href="admin_manage_departments.php">Manage Departments</a></li>
                <li><a href="admin_manage_request_types.php">Manage Request Types</a></li>
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>All Submitted Requests</h2>

            <form method="GET" action="admin_all_requests.php" class="filter-form" style="margin-bottom: 20px; padding:15px; background-color:#f9f9f9; border-radius:5px;">
                <div style="display:flex; flex-wrap:wrap; gap:15px;">
                    <div class="form-group" style="flex:1;">
                        <label for="status_filter">Status:</label>
                        <select name="status" id="status_filter">
                            <option value="">All</option>
                            <option value="Submitted" <?php echo ($filter_status == 'Submitted') ? 'selected' : ''; ?>>Submitted</option>
                            <option value="In Process" <?php echo ($filter_status == 'In Process') ? 'selected' : ''; ?>>In Process</option>
                            <option value="Completed" <?php echo ($filter_status == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="Rejected" <?php echo ($filter_status == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="department_filter">Department:</label>
                        <select name="department_id" id="department_filter">
                            <option value="">All</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department_id']); ?>" <?php echo ($filter_department == $dept['department_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dept['department_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="user_filter">User (Name/Username):</label>
                        <input type="text" name="user_name" id="user_filter" value="<?php echo htmlspecialchars($filter_user); ?>">
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label for="keyword_search">Keyword Search:</label>
                        <input type="text" name="keyword" id="keyword_search" value="<?php echo htmlspecialchars($search_keyword); ?>" placeholder="Title, Code, Type, Desc...">
                    </div>
                    <div class="form-group" style="align-self:flex-end;">
                        <button type="submit" class="btn">Filter Requests</button>
                    </div>
                </div>
            </form>

            <?php if (empty($all_requests)): ?>
                <p>No requests found matching your criteria.</p>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Req. Code</th>
                            <th>Title</th>
                            <th>User</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_requests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request["request_code"]); ?></td>
                                <td><?php echo htmlspecialchars($request["title"]); ?></td>
                                <td><?php echo htmlspecialchars($request["user_full_name"]); ?> (<?php echo htmlspecialchars($request["user_username"]); ?>)</td>
                                <td><?php echo htmlspecialchars($request["department_name"]); ?></td>
                                <td><?php echo htmlspecialchars($request["request_type_name"]); ?></td>
                                <td><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request["submission_date"]))); ?></td>
                                <td><span class="status-badge status-<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $request["status"]))); ?>"><?php echo htmlspecialchars($request["status"]); ?></span></td>
                                <td><a href="admin_request_detail.php?id=<?php echo $request["request_id"]; ?>" class="btn btn-secondary" style="padding:5px 10px; font-size:0.9em;">View/Process</a></td>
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

