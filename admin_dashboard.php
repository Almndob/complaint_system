
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Complaint Management System</title>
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

        // Fetch stats for dashboard
        $stats = [
            'today_requests' => 0,
            'in_process' => 0,
            'completed' => 0,
            'rejected' => 0,
            'total_pending' => 0 // Submitted + In Process
        ];
        $recent_submissions = [];

        try {
            // Total requests today
            $stmt_today = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE DATE(submission_date) = CURDATE()");
            $stats['today_requests'] = $stmt_today->fetchColumn();

            // In Process requests
            $stmt_in_process = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE status = 'In Process'");
            $stats['in_process'] = $stmt_in_process->fetchColumn();

            // Completed requests
            $stmt_completed = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE status = 'Completed'");
            $stats['completed'] = $stmt_completed->fetchColumn();

            // Rejected requests
            $stmt_rejected = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE status = 'Rejected'");
            $stats['rejected'] = $stmt_rejected->fetchColumn();
            
            // Total Pending (Submitted or In Process)
            $stmt_pending = $pdo->query("SELECT COUNT(*) as count FROM requests WHERE status = 'Submitted' OR status = 'In Process'");
            $stats['total_pending'] = $stmt_pending->fetchColumn();

            // Recent 5 submissions
            $stmt_recent = $pdo->query("SELECT r.request_id, r.request_code, r.title, r.status, r.submission_date, u.full_name as user_name, d.department_name 
                                        FROM requests r 
                                        JOIN users u ON r.user_id = u.user_id 
                                        JOIN departments d ON r.department_id = d.department_id
                                        ORDER BY r.submission_date DESC LIMIT 5");
            $recent_submissions = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Admin Dashboard Error: " . $e->getMessage());
            // Display a friendly error message or handle appropriately
        }
    ?>
    <header>
        <div class="container">
             <img  src="images/logos.jpg" alt="">
            <div class="logo"> Ministry of Education - Admin
               
            </div>
            <nav>
                <ul>
                    <li><a href="admin_dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="admin_all_requests.php">All Requests</a></li>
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
                <li><a href="admin_dashboard.php" class="active">Overview</a></li>
                <li><a href="admin_all_requests.php">Manage All Requests</a></li>
                <li><a href="admin_manage_users.php">Manage Users</a></li>
                <li><a href="admin_manage_departments.php">Manage Departments</a></li>
                <li><a href="admin_manage_request_types.php">Manage Request Types</a></li>
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <div class="welcome-banner">
                <h2>Welcome, Admin <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>
                <p>This is the central control panel for managing the complaint and request system.</p>
            </div>

            <h3>System Overview</h3>
            <div class="stats-cards">
                <div class="stat-card">
                    <h4>Requests Today</h4>
                    <p class="stat-number"><?php echo $stats['today_requests']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Pending Requests</h4>
                    <p class="stat-number"><?php echo $stats['total_pending']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>In Process</h4>
                    <p class="stat-number"><?php echo $stats['in_process']; ?></p>
                </div>
                <div class="stat-card">
                    <h4>Completed</h4>
                    <p class="stat-number"><?php echo $stats['completed']; ?></p>
                </div>
                 <div class="stat-card">
                    <h4>Rejected</h4>
                    <p class="stat-number"><?php echo $stats['rejected']; ?></p>
                </div>
            </div>

            <h3>Recent Submissions (Last 5)</h3>
            <div class="recent-activity">
                <?php if (empty($recent_submissions)): ?>
                    <p>No recent submissions found.</p>
                <?php else: ?>
                    <table class="requests-table">
                        <thead>
                            <tr>
                                <th>Request Code</th>
                                <th>Title</th>
                                <th>User</th>
                                <th>Department</th>
                                <th>Submitted On</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_submissions as $request): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($request["request_code"]); ?></td>
                                    <td><?php echo htmlspecialchars($request["title"]); ?></td>
                                    <td><?php echo htmlspecialchars($request["user_name"]); ?></td>
                                    <td><?php echo htmlspecialchars($request["department_name"]); ?></td>
                                    <td><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request["submission_date"]))); ?></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $request["status"]))); ?>"><?php echo htmlspecialchars($request["status"]); ?></span></td>
                                    <td><a href="admin_request_detail.php?id=<?php echo $request["request_id"]; ?>" class="btn btn-secondary" style="padding:5px 10px; font-size:0.9em;">View/Process</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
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

