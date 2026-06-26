<?php
require_once 'config.php';

// Check if the user is logged in, otherwise redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    redirect(BASE_URL . "/login.php");
    exit;
}

// Redirect admin to admin dashboard if they land here by mistake
if (isset($_SESSION["role_id"]) && $_SESSION["role_id"] == 5) { // Assuming 5 is Admin role_id
    redirect(BASE_URL . "/admin_dashboard.php");
    exit;
}

$errors = [];
$department_id = $request_type_id = $title = $description = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["user_id"];
    $user_id_number = ""; // Will fetch this to create request_code

    // Fetch user's ID number for request_code
    try {
        $stmt_user = $pdo->prepare("SELECT id_number FROM users WHERE user_id = :user_id");
        $stmt_user->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        $stmt_user->execute();
        if ($row = $stmt_user->fetch()) {
            $user_id_number = $row["id_number"];
        } else {
            $errors[] = "User not found. Cannot create request code.";
        }
        unset($stmt_user);
    } catch (PDOException $e) {
        $errors[] = "Error fetching user details: " . $e->getMessage();
    }


    // Validate Department ID
    if (empty(trim($_POST["department_id"]))) {
        $errors[] = "Please select a department.";
    } else {
        $department_id = (int)sanitize_input($_POST["department_id"]);
        // Further validation: check if department_id exists in 'departments' table
    }

    // Validate Request Type ID
    if (empty(trim($_POST["request_type_id"]))) {
        $errors[] = "Please select a request type.";
    } else {
        $request_type_id = (int)sanitize_input($_POST["request_type_id"]);
        // Further validation: check if request_type_id exists and belongs to the selected department_id
    }

    // Validate Title
    if (empty(trim($_POST["title"]))) {
        $errors[] = "Please enter a title for your request.";
    } else {
        $title = sanitize_input($_POST["title"]);
    }

    // Validate Description
    if (empty(trim($_POST["description"]))) {
        $errors[] = "Please provide a detailed description.";
    } else {
        $description = sanitize_input($_POST["description"]);
    }

    // Handle file uploads
    $uploaded_files_paths = [];
    $allowed_mime_types = [ 'image/jpeg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_file_size = 5 * 1024 * 1024; // 5MB

    if (isset($_FILES["attachments"])) {
        $attachments = $_FILES["attachments"];
        $num_files = count($attachments["name"]);

        for ($i = 0; $i < $num_files; $i++) {
            if ($attachments["error"][$i] == UPLOAD_ERR_OK) {
                $file_tmp_name = $attachments["tmp_name"][$i];
                $file_name_original = $attachments["name"][$i];
                $file_size = $attachments["size"][$i];
                $file_mime_type = mime_content_type($file_tmp_name);

                if (!in_array($file_mime_type, $allowed_mime_types)) {
                    $errors[] = "File type not allowed for " . htmlspecialchars($file_name_original) . ". Allowed types: JPG, PNG, PDF, DOC, DOCX.";
                    continue;
                }
                if ($file_size > $max_file_size) {
                    $errors[] = "File " . htmlspecialchars($file_name_original) . " exceeds the maximum size of 5MB.";
                    continue;
                }

                // Sanitize filename and create a unique name
                $file_extension = pathinfo($file_name_original, PATHINFO_EXTENSION);
                $safe_original_name_stem = preg_replace("/[^a-zA-Z0-9_.-]/", "_", pathinfo($file_name_original, PATHINFO_FILENAME));
                $unique_file_name = uniqid("attachment_", true) . "." . $file_extension;
                $upload_path = "../uploads/" . $unique_file_name; // Relative to current script in php/ folder

                if (move_uploaded_file($file_tmp_name, $upload_path)) {
                    $uploaded_files_paths[] = [
                        'original_name' => $file_name_original,
                        'server_path' => $upload_path, // Store path relative to project root or absolute
                        'mime_type' => $file_mime_type,
                        'size' => $file_size
                    ];
                } else {
                    $errors[] = "Failed to upload file: " . htmlspecialchars($file_name_original);
                }
            } elseif ($attachments["error"][$i] != UPLOAD_ERR_NO_FILE) {
                $errors[] = "Error uploading file " . htmlspecialchars($attachments["name"][$i]) . ": Error code " . $attachments["error"][$i];
            }
        }
    }

    if (empty($errors)) {
        // Generate request_code (e.g., UserIDNumber-Timestamp or a more robust unique ID)
        // For now, using user's ID number and a short unique string.
        $request_code = $user_id_number . "-" . strtoupper(substr(uniqid(), -5));

        try {
            $pdo->beginTransaction();

            $sql_insert_request = "INSERT INTO requests (user_id, request_code, department_id, request_type_id, title, description, status) VALUES (:user_id, :request_code, :department_id, :request_type_id, :title, :description, 'Submitted')";
            $stmt_insert_request = $pdo->prepare($sql_insert_request);

            $stmt_insert_request->bindParam(":user_id", $user_id, PDO::PARAM_INT);
            $stmt_insert_request->bindParam(":request_code", $request_code, PDO::PARAM_STR);
            $stmt_insert_request->bindParam(":department_id", $department_id, PDO::PARAM_INT);
            $stmt_insert_request->bindParam(":request_type_id", $request_type_id, PDO::PARAM_INT);
            $stmt_insert_request->bindParam(":title", $title, PDO::PARAM_STR);
            $stmt_insert_request->bindParam(":description", $description, PDO::PARAM_STR);

            if ($stmt_insert_request->execute()) {
                $last_request_id = $pdo->lastInsertId();

                // Insert attachments if any
                if (!empty($uploaded_files_paths)) {
                    $sql_insert_attachment = "INSERT INTO attachments (request_id, file_name_original, file_path_on_server, file_mime_type, file_size_bytes) VALUES (:request_id, :file_name_original, :file_path_on_server, :file_mime_type, :file_size_bytes)";
                    $stmt_insert_attachment = $pdo->prepare($sql_insert_attachment);

                    foreach ($uploaded_files_paths as $file_info) {
                        $stmt_insert_attachment->bindParam(":request_id", $last_request_id, PDO::PARAM_INT);
                        $stmt_insert_attachment->bindParam(":file_name_original", $file_info['original_name'], PDO::PARAM_STR);
                        $stmt_insert_attachment->bindParam(":file_path_on_server", $file_info['server_path'], PDO::PARAM_STR);
                        $stmt_insert_attachment->bindParam(":file_mime_type", $file_info['mime_type'], PDO::PARAM_STR);
                        $stmt_insert_attachment->bindParam(":file_size_bytes", $file_info['size'], PDO::PARAM_INT);
                        if(!$stmt_insert_attachment->execute()){
                            // Rollback if attachment insert fails
                            $pdo->rollBack();
                            $errors[] = "Failed to save attachment: " . htmlspecialchars($file_info['original_name']);
                            // Optionally delete already uploaded files for this request
                            foreach($uploaded_files_paths as $f_info_del) { if(file_exists($f_info_del['server_path'])) unlink($f_info_del['server_path']); }
                            break; // Exit loop
                        }
                    }
                    unset($stmt_insert_attachment);
                }
                
                if (empty($errors)) { // If no errors during attachment insertion
                    $pdo->commit();
                    $_SESSION["request_success"] = "Your request has been submitted successfully!";
                    $_SESSION["request_code_display"] = $request_code;
                } // else errors already populated and transaction rolled back

            } else {
                $pdo->rollBack();
                $errors[] = "Failed to submit your request. Please try again.";
                // Delete any uploaded files if DB insert failed
                foreach($uploaded_files_paths as $f_info_del) { if(file_exists($f_info_del['server_path'])) unlink($f_info_del['server_path']); }
            }
            unset($stmt_insert_request);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Database error: " . $e->getMessage(); // For dev; be generic in prod
            // Delete any uploaded files if DB error occurred
            foreach($uploaded_files_paths as $f_info_del) { if(file_exists($f_info_del['server_path'])) unlink($f_info_del['server_path']); }
        }
    }

    if (!empty($errors)) {
        $_SESSION["request_errors"] = $errors;
        // Optionally store form data to repopulate: $_SESSION["form_data"] = $_POST;
    }

    redirect(BASE_URL . "/submit_request.php"); // Redirect back to the form page
    exit;

} else {
    // Not a POST request, redirect to form or homepage
    redirect(BASE_URL . "/submit_request.php");
    exit;
}
?>
