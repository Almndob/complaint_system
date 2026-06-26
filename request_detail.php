<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Details - Complaint and Request System</title>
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

        $user_id = $_SESSION["user_id"];
        $request_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
        $request_details = null;
        $request_updates = [];
        $request_attachments = [];

        if ($request_id > 0) {
            try {
                // Fetch request details
                $sql_request = "SELECT r.*, d.department_name, rt.request_type_name, u.full_name as submitted_by_name 
                                FROM requests r
                                JOIN departments d ON r.department_id = d.department_id
                                JOIN request_types rt ON r.request_type_id = rt.request_type_id
                                JOIN users u ON r.user_id = u.user_id
                                WHERE r.request_id = :request_id AND r.user_id = :user_id"; // Ensure user can only see their own requests
                $stmt_request = $pdo->prepare($sql_request);
                $stmt_request->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                $stmt_request->bindParam(":user_id", $user_id, PDO::PARAM_INT);
                $stmt_request->execute();
                $request_details = $stmt_request->fetch(PDO::FETCH_ASSOC);

                if ($request_details) {
                    // Fetch request updates/log
                    $sql_updates = "SELECT ru.*, u.full_name as updated_by_name 
                                    FROM request_updates ru
                                    JOIN users u ON ru.updated_by_user_id = u.user_id
                                    WHERE ru.request_id = :request_id ORDER BY ru.update_time DESC";
                    $stmt_updates = $pdo->prepare($sql_updates);
                    $stmt_updates->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                    $stmt_updates->execute();
                    $request_updates = $stmt_updates->fetchAll(PDO::FETCH_ASSOC);

                    // Fetch attachments
                    $sql_attachments = "SELECT * FROM attachments WHERE request_id = :request_id ORDER BY upload_date ASC";
                    $stmt_attachments = $pdo->prepare($sql_attachments);
                    $stmt_attachments->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                    $stmt_attachments->execute();
                    $request_attachments = $stmt_attachments->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    // Request not found or does not belong to the user
                    echo "<p>Request not found or you do not have permission to view it.</p>";
                    // Optionally redirect or show a more user-friendly message
                }

            } catch (PDOException $e) {
                error_log("Error fetching request details: " . $e->getMessage());
                echo "<p>Error loading request details. Please try again later.</p>";
            }
        } else {
            echo "<p>No request ID specified.</p>";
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
                    <li><a href="my_requests.php">My Requests</a></li>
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
                <li><a href="my_requests.php" class="active">My Requests</a></li> <!-- Mark My Requests as active -->
                <li><a href="#">Profile Settings</a></li> <!-- Placeholder -->
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <?php if ($request_details): ?>
                <div class="request-detail-header">
                    <h2>Request: <?php echo htmlspecialchars($request_details["request_code"]); ?></h2>
                    <span class="status-badge status-<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $request_details["status"]))); ?>">
                        <?php echo htmlspecialchars($request_details["status"]); ?>
                    </span>
                </div>
                <h3><?php echo htmlspecialchars($request_details["title"]); ?></h3>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($request_details["department_name"]); ?></p>
                <p><strong>Request Type:</strong> <?php echo htmlspecialchars($request_details["request_type_name"]); ?></p>
                <p><strong>Submitted By:</strong> <?php echo htmlspecialchars($request_details["submitted_by_name"]); ?></p>
                <p><strong>Submission Date:</strong> <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request_details["submission_date"]))); ?></p>
                <p><strong>Last Updated:</strong> <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request_details["last_update_date"]))); ?></p>
                
                <h4>Description:</h4>
                <div style="background-color:#f9f9f9; padding:15px; border-radius:4px; margin-bottom:20px; white-space: pre-wrap;">
                    <?php echo nl2br(htmlspecialchars($request_details["description"])); ?>
                </div>

                <?php if (!empty($request_attachments)): ?>
                    <h4>Attachments:</h4>
                    <ul>
                        <?php foreach ($request_attachments as $attachment): ?>
                            <li>
                                <a href="<?php echo htmlspecialchars(BASE_URL . str_replace("../", "/", $attachment["file_path_on_server"])); ?>" target="_blank">
                                    <?php echo htmlspecialchars($attachment["file_name_original"]); ?>
                                </a> 
                                (<?php echo round($attachment["file_size_bytes"] / 1024, 2); ?> KB)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <h4>Timeline / Log:</h4>
                <?php if (empty($request_updates)): ?>
                    <p>No updates have been logged for this request yet beyond submission.</p>
                <?php else: ?>
                    <ul class="timeline">
                        <?php foreach ($request_updates as $update): ?>
                            <li class="timeline-item">
                                <strong>Status: <?php echo htmlspecialchars($update["new_status"]); ?></strong>
                                <?php if($update["previous_status"]) { echo " (from ".phpspecialchars($update["previous_status"]).")"; } ?>
                                <div class="time">By: <?php echo htmlspecialchars($update["updated_by_name"]); ?> on <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($update["update_time"]))); ?></div>
                                <?php if (!empty($update["notes"])): ?>
                                    <p><strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($update["notes"])); ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                         <li class="timeline-item">
                            <strong>Status: Submitted</strong>
                            <div class="time">By: <?php echo htmlspecialchars($request_details["submitted_by_name"]); ?> on <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($request_details["submission_date"]))); ?></div>
                            <p>Request successfully submitted.</p>
                        </li>
                    </ul>
                <?php endif; ?>
                
                <div style="margin-top:30px;">
                    <a href="my_requests.php" class="btn btn-secondary">Back to My Requests</a>
                    <!-- <button class="btn">Contact Support Regarding This Request</button> --> <!-- Future feature -->
                </div>

            <?php elseif ($request_id > 0): ?>
                <p>The requested details could not be loaded. It might have been removed or you do not have permission to view it.</p>
                <a href="my_requests.php" class="btn btn-secondary">Back to My Requests</a>
            <?php else: ?>
                <p>Invalid request. Please select a request from your list.</p>
                 <a href="my_requests.php" class="btn btn-secondary">Back to My Requests</a>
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

