<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Request - Admin Panel</title>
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

        $admin_user_id = $_SESSION["user_id"];
        $request_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
        $request_details = null;
        $request_updates = [];
        $request_attachments = [];
        $message = "";

        // Handle status update POST request
        if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_status"])) {
            if ($request_id > 0) {
                $new_status = sanitize_input($_POST["new_status"]);
                $admin_notes = sanitize_input($_POST["admin_notes"]);
                $current_status_query = $pdo->prepare("SELECT status FROM requests WHERE request_id = :request_id");
                $current_status_query->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                $current_status_query->execute();
                $previous_status = $current_status_query->fetchColumn();

                if ($new_status && $previous_status !== $new_status) {
                    try {
                        $pdo->beginTransaction();
                        // Update request status
                        $sql_update = "UPDATE requests SET status = :new_status, last_update_date = CURRENT_TIMESTAMP WHERE request_id = :request_id";
                        $stmt_update = $pdo->prepare($sql_update);
                        $stmt_update->bindParam(":new_status", $new_status, PDO::PARAM_STR);
                        $stmt_update->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                        $stmt_update->execute();

                        // Log the update
                        $sql_log = "INSERT INTO request_updates (request_id, updated_by_user_id, previous_status, new_status, notes) VALUES (:request_id, :updated_by_user_id, :previous_status, :new_status, :notes)";
                        $stmt_log = $pdo->prepare($sql_log);
                        $stmt_log->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                        $stmt_log->bindParam(":updated_by_user_id", $admin_user_id, PDO::PARAM_INT);
                        $stmt_log->bindParam(":previous_status", $previous_status, PDO::PARAM_STR);
                        $stmt_log->bindParam(":new_status", $new_status, PDO::PARAM_STR);
                        $stmt_log->bindParam(":notes", $admin_notes, PDO::PARAM_STR);
                        $stmt_log->execute();

                        $pdo->commit();
                        $_SESSION["success_message"] = "Request status updated successfully.";
                    } catch (PDOException $e) {
                        $pdo->rollBack();
                        $_SESSION["error_message"] = "Error updating status: " . $e->getMessage();
                    }
                } elseif ($previous_status === $new_status && !empty($admin_notes)) {
                     // If only notes are added without status change, still log it.
                    try {
                        $sql_log_notes_only = "INSERT INTO request_updates (request_id, updated_by_user_id, new_status, notes) VALUES (:request_id, :updated_by_user_id, :current_status, :notes)";
                        $stmt_log_notes_only = $pdo->prepare($sql_log_notes_only);
                        $stmt_log_notes_only->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                        $stmt_log_notes_only->bindParam(":updated_by_user_id", $admin_user_id, PDO::PARAM_INT);
                        $stmt_log_notes_only->bindParam(":current_status", $previous_status, PDO::PARAM_STR);
                        $stmt_log_notes_only->bindParam(":notes", $admin_notes, PDO::PARAM_STR);
                        $stmt_log_notes_only->execute();
                         $_SESSION["success_message"] = "Admin notes added successfully.";
                    } catch (PDOException $e) {
                        $_SESSION["error_message"] = "Error adding notes: " . $e->getMessage();
                    }
                } else {
                    $_SESSION["error_message"] = "No changes detected or invalid status.";
                }
                redirect(BASE_URL . "/admin_request_detail.php?id=" . $request_id);
                exit;
            }
        }

        if ($request_id > 0) {
            try {
                // Fetch request details
                $sql_request = "SELECT r.*, d.department_name, rt.request_type_name, u.full_name as submitted_by_name, u.email as submitted_by_email, u.id_number as submitted_by_id_number 
                                FROM requests r
                                JOIN departments d ON r.department_id = d.department_id
                                JOIN request_types rt ON r.request_type_id = rt.request_type_id
                                JOIN users u ON r.user_id = u.user_id
                                WHERE r.request_id = :request_id";
                $stmt_request = $pdo->prepare($sql_request);
                $stmt_request->bindParam(":request_id", $request_id, PDO::PARAM_INT);
                $stmt_request->execute();
                $request_details = $stmt_request->fetch(PDO::FETCH_ASSOC);

                if ($request_details) {
                    // Fetch request updates/log
                    $sql_updates = "SELECT ru.*, u.full_name as updated_by_name 
                                    FROM request_updates ru
                                    LEFT JOIN users u ON ru.updated_by_user_id = u.user_id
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
                    $message = "<p>Request not found.</p>";
                }

            } catch (PDOException $e) {
                error_log("Admin Request Detail Error: " . $e->getMessage());
                $message = "<p>Error loading request details. Please try again later.</p>";
            }
        } else {
            $message = "<p>No request ID specified.</p>";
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
 <?php 
    if (isset($_SESSION["success_message"])) {
        echo '<div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">';
        echo htmlspecialchars($_SESSION["success_message"]);
        echo '</div>';
        unset($_SESSION["success_message"]);
    }

    if (isset($_SESSION["error_message"])) {
        echo '<div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">';
        echo htmlspecialchars($_SESSION["error_message"]);
        echo '</div>';
        unset($_SESSION["error_message"]);
    }

    echo $message; 
?>

            <?php if ($request_details): ?>
                <div class="request-detail-header">
    <h2>Request Details: <?php echo htmlspecialchars($request_details["request_code"]); ?></h2>
    <span class="status-badge status-<?php echo htmlspecialchars(strtolower(str_replace("-", "", $request_details["status"]))); ?>">
        <?php echo htmlspecialchars($request_details["status"]); ?>
    </span>
</div>

                
                <h3>Applicant Information</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($request_details["submitted_by_name"]); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($request_details["submitted_by_email"]); ?></p>
                <p><strong>ID Number:</strong> <?php echo htmlspecialchars($request_details["submitted_by_id_number"]); ?></p>
                
                <hr style="margin: 20px 0;">

                <h3>Request Information</h3>
                <p><strong>Title:</strong> <?php echo htmlspecialchars($request_details["title"]); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($request_details["department_name"]); ?></p>
                <p><strong>Request Type:</strong> <?php echo htmlspecialchars($request_details["request_type_name"]); ?></p>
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

                <hr style="margin: 20px 0;">

                <h3>Process Request</h3>
                <form action="admin_request_detail.php?id=<?php echo $request_id; ?>" method="POST">
                            <div class="form-group">
    <label for="new_status">Update Status:</label>
    <select name="new_status" id="new_status" required>
        <option value="Submitted" <?php echo ($request_details["status"] == "Submitted") ? 'selected' : ''; ?>>Submitted</option>
        <option value="In Process" <?php echo ($request_details["status"] == "In Process") ? 'selected' : ''; ?>>In Process</option>
        <option value="Completed" <?php echo ($request_details["status"] == "Completed") ? 'selected' : ''; ?>>Completed</option>
        <option value="Rejected" <?php echo ($request_details["status"] == "Rejected") ? 'selected' : ''; ?>>Rejected</option>
    </select>
</div>

                    <div class="form-group">
                        <label for="admin_notes">Administrator Notes (optional, will be visible to user if status changes):</label>
                        <textarea name="admin_notes" id="admin_notes" rows="4"></textarea>
                    </div>
                    <button type="submit" name="update_status" class="btn">Update Status & Add Notes</button>
                </form>

                <hr style="margin: 20px 0;">

                <h4>Timeline / Log:</h4>
                <?php if (empty($request_updates)): ?>
                    <p>No updates have been logged for this request yet beyond submission.</p>
                <?php else: ?>
                    <ul class="timeline">
                        <?php foreach ($request_updates as $update): ?>
                            <li class="timeline-item">
                                <strong>Status: <?php echo htmlspecialchars($update["new_status"]); ?></strong>
                                <?php if($update["previous_status"]) { echo " (from ".phpspecialchars($update["previous_status"]).")"; } ?>
                                <div class="time">By: <?php echo htmlspecialchars($update["updated_by_name"] ? $update["updated_by_name"] : "System"); ?> on <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($update["update_time"]))); ?></div>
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
                    <a href="admin_all_requests.php" class="btn btn-secondary">Back to All Requests</a>
                </div>

            <?php elseif ($request_id > 0 && empty($message)): ?>
                <p>The requested details could not be loaded. It might have been removed.</p>
                <a href="admin_all_requests.php" class="btn btn-secondary">Back to All Requests</a>
            <?php elseif(empty($message)): ?>
                <p>Invalid request. Please select a request from the list.</p>
                 <a href="admin_all_requests.php" class="btn btn-secondary">Back to All Requests</a>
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

