<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Complaint and Request System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php 
        require_once 'php/config.php';
        // Check if the user is logged in, otherwise redirect to login page
        if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
            redirect(BASE_URL . "login.php");
            exit;
        }
        // Check if the role is a standard user role (not admin)
        // Assuming admin role_id is 5, adjust if different in your 'roles' table
        if(isset($_SESSION["role_id"]) && $_SESSION["role_id"] == 5){ 
            redirect(BASE_URL . "/admin_dashboard.php"); // Redirect admin to admin dashboard
            exit;
        }
    ?>
    <header>
        <div class="container">
                <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education /div>
            <nav>
                <ul>
                    <li><a href="user_dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="submit_request.php">New Request</a></li>
                    <li><a href="my_requests.php">My Requests</a></li>
                    <li><a href="track_request_public.php">track_request_public</a></li>
                    <li><a href="php/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="dashboard-container">
        <aside class="sidebar">
            <h3>Navigation</h3>
            <ul>
                <li><a href="user_dashboard.php" class="active">Overview</a></li>
                <li><a href="submit_request.php">Submit New Request/Complaint</a></li>
                <li><a href="my_requests.php">My Requests</a></li>
                <li><a href="#">Profile Settings</a></li> <!-- Placeholder -->
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <div class="welcome-banner">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>
                <p>Last Login: <?php echo isset($_SESSION["last_login_date"]) ? htmlspecialchars($_SESSION["last_login_date"]) : "N/A"; // This needs to be fetched or set correctly during login ?></p>
            </div>

            <h3>Quick Actions</h3>
            <div class="quick-actions">
                <a href="submit_request.php" class="btn">Submit New Complaint/Request</a>
                <a href="my_requests.php" class="btn btn-secondary">View My Requests</a>
            </div>

            <h3>Recent Activity</h3>
            <div class="recent-activity">
                <!-- This section will be populated by PHP later -->
                <p>You have no recent activity to display yet.</p>
                <!-- Example of how it might look with data:
                <table>
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>REQ001</td>
                            <td>Salary Loan</td>
                            <td><span class="status-badge status-in-process">In Process</span></td>
                            <td>2025-05-01</td>
                        </tr>
                        <tr>
                            <td>REQ002</td>
                            <td>Grade Appeal</td>
                            <td><span class="status-badge status-submitted">Submitted</span></td>
                            <td>2025-05-03</td>
                        </tr>
                    </tbody>
                </table>
                -->
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="copyright">
                <p>&copy; 2025 Complaint Management System. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>

