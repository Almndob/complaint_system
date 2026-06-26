<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - Complaint and Request System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php 
        require_once 'php/config.php';
        // Check if the user is logged in, otherwise redirect to login page
        if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
            redirect(BASE_URL . "/login.php");
            exit;
        }
        // Redirect admin to admin dashboard if they land here
        if(isset($_SESSION["role_id"]) && $_SESSION["role_id"] == 5){ // Assuming 5 is Admin role_id
            redirect(BASE_URL . "/admin_dashboard.php"); // Placeholder for admin dashboard
            exit;
        }

        $user_id = $_SESSION["user_id"];
        $my_requests = [];
        $filter_status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        $filter_department = isset($_GET['department_id']) ? (int)$_GET['department_id'] : '';
        $search_keyword = isset($_GET['keyword']) ? sanitize_input($_GET['keyword']) : '';

        // Fetch departments for filter
        $departments = [];
        try {
            $stmt_dept = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name ASC");
            $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching departments: " . $e->getMessage());
        }

        try {
            $sql = "SELECT r.request_id, r.request_code, r.title, r.status, r.submission_date, d.department_name, rt.request_type_name 
                    FROM requests r
                    JOIN departments d ON r.department_id = d.department_id
                    JOIN request_types rt ON r.request_type_id = rt.request_type_id
                    WHERE r.user_id = :user_id";
            
            if (!empty($filter_status)) {
                $sql .= " AND r.status = :status";
            }
            if (!empty($filter_department)) {
                $sql .= " AND r.department_id = :department_id";
            }
            if (!empty($search_keyword)) {
                $sql .= " AND (r.title LIKE :keyword OR r.request_code LIKE :keyword OR rt.request_type_name LIKE :keyword)";
            }
            $sql .= " ORDER BY r.submission_date DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);

            if (!empty($filter_status)) {
                $stmt->bindParam(":status", $filter_status, PDO::PARAM_STR);
            }
            if (!empty($filter_department)) {
                $stmt->bindParam(":department_id", $filter_department, PDO::PARAM_INT);
            }
            if (!empty($search_keyword)) {
                $keyword_param = "%{$search_keyword}%";
                $stmt->bindParam(":keyword", $keyword_param, PDO::PARAM_STR);
            }

            $stmt->execute();
            $my_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Log error or display a message
            error_log("Error fetching user requests: " . $e->getMessage());
            echo "<p>Error loading your requests. Please try again later.</p>";
        }
    ?>
    <header>
        <div class="container">
            <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education </div>
            <nav>
                <ul>
                    <li><a href="user_dashboard.php">Dashboard</a></li>
                    <li><a href="submit_request.php">New Request</a></li>
                    <li><a href="my_requests.php" class="active">My Requests</a></li>
                    <li><a href="php/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="dashboard-container">
        <aside class="sidebar">
            <h3>Navigation</h3>
            <ul>
                <li><a href="user_dashboard.php">Overview</a></li>
                <li><a href="submit_request.php">Submit New Request/Complaint</a></li>
                <li><a href="my_requests.php" class="active">My Requests</a></li>
                <li><a href="#">Profile Settings</a></li> <!-- Placeholder -->
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>My Submitted Requests</h2>

            <form method="GET" action="my_requests.php" class="filter-form" style="margin-bottom: 20px; padding:15px; background-color:#f9f9f9; border-radius:5px;">
                <div style="display:flex; flex-wrap:wrap; gap:15px;">
                    <div class="form-group" style="flex:1;">
                        <label for="status_filter">Filter by Status:</label>
                        <select name="status" id="status_filter">
                            <option value="">All Statuses</option>
                            <option value="Submitted" <?php echo ($filter_status == 'Submitted') ? 'selected' : ''; ?>>Submitted</option>
                            <option value="In Process" <?php echo ($filter_status == 'In Process') ? 'selected' : ''; ?>>In Process</option>
                            <option value="Completed" <?php echo ($filter_status == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="Rejected" <?php echo ($filter_status == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="department_filter">Filter by Department:</label>
                        <select name="department_id" id="department_filter">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department_id']); ?>" <?php echo ($filter_department == $dept['department_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dept['department_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label for="keyword_search">Search by Keyword/ID:</label>
                        <input type="text" name="keyword" id="keyword_search" value="<?php echo htmlspecialchars($search_keyword); ?>" placeholder="Title, Request Code, Type...">
                    </div>
                    <div class="form-group" style="align-self:flex-end;">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </div>
            </form>

            <?php if (empty($my_requests)): ?>
                <p>You have not submitted any requests yet, or no requests match your filter criteria.</p>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Request Code</th>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Submitted On</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_requests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request["request_code"]); ?></td>
                                <td><?php echo htmlspecialchars($request["title"]); ?></td>
                                <td><?php echo htmlspecialchars($request["department_name"]); ?></td>
                                <td><?php echo htmlspecialchars($request["request_type_name"]); ?></td>
                                <td><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request["submission_date"]))); ?></td>
                                <td><span class="status-badge status-<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $request["status"]))); ?>"><?php echo htmlspecialchars($request["status"]); ?></span></td>
                                <td><a href="request_detail.php?id=<?php echo $request["request_id"]; ?>" class="btn btn-secondary" style="padding:5px 10px; font-size:0.9em;">View Details</a></td>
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

