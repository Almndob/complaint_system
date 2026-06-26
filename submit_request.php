<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit New Request - Complaint and Request System</title>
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
            redirect(BASE_URL . "/admin_dashboard.php");
            exit;
        }

        // Fetch departments for the dropdown
        $departments = [];
        try {
            $stmt_dept = $pdo->query("SELECT department_id, department_name FROM departments ORDER BY department_name ASC");
            $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Log error or handle
            error_log("Error fetching departments: " . $e->getMessage());
        }

        // Fetch request types (will be dependent on department selection via JS/AJAX or fetched all initially and filtered)
        // For simplicity, we might fetch all and let JS handle filtering or do a page reload/AJAX call.
        // Let's fetch all for now and plan for JS filtering or a second step load.
        $request_types = [];
         try {
            $stmt_types = $pdo->query("SELECT request_type_id, request_type_name, department_id FROM request_types ORDER BY request_type_name ASC");
            $request_types_all = $stmt_types->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching request types: " . $e->getMessage());
        }

    ?>
    <header>
        <div class="container">
                        <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education </div>
            <nav>
                <ul>
                    <li><a href="user_dashboard.php">Dashboard</a></li>
                    <li><a href="submit_request.php" class="active">New Request</a></li>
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
                <li><a href="submit_request.php" class="active">Submit New Request/Complaint</a></li>
                <li><a href="my_requests.php">My Requests</a></li>
                <li><a href="#">Profile Settings</a></li> <!-- Placeholder -->
                <li><a href="php/logout.php">Logout</a></li>
            </ul>
        </aside>
        <section class="main-content">
            <h2>Submit New Request / Complaint</h2>
            
            <?php 
            if(isset($_SESSION['request_errors'])){
                echo '<div class="errors" style="padding:10px; background-color:#ffdddd; border:1px solid #ff0000; margin-bottom:15px;">';
                foreach($_SESSION['request_errors'] as $error){
                    echo "<p style='color:red;'>".phpspecialchars($error)."</p>";
                }
                echo '</div>';
                unset($_SESSION['request_errors']);
                // You might want to repopulate form fields here if needed from $_SESSION['form_data']
            }
            if(isset($_SESSION['request_success'])){
                echo '<div class="success" style="padding:10px; background-color:#ddffdd; border:1px solid #00ff00; margin-bottom:15px;">';
                echo "<p style='color:green;'>".phpspecialchars($_SESSION['request_success'])."</p>";
                if(isset($_SESSION['request_code_display'])){
                     echo "<p>Your Request Code is: <strong>".phpspecialchars($_SESSION['request_code_display'])."</strong> <button onclick='navigator.clipboard.writeText(\"".phpspecialchars($_SESSION['request_code_display'])."\")'>Copy</button> <button onclick='window.print()'>Print</button></p>";
                     unset($_SESSION['request_code_display']);
                }
                echo '</div>';
                unset($_SESSION['request_success']);
            }
            ?>

            <form id="submitRequestForm" action="php/submit_request_process.php" method="POST" enctype="multipart/form-data">
                <!-- Step 1: Select Department & Type -->
                <div class="form-step active" id="requestStep1">
                    <h4>Step 1: Select Department & Type</h4>
                    <div class="form-group">
                        <label for="department">Ministry/Department</label>
                        <select id="department" name="department_id" required>
                            <option value="" disabled selected> Select Department </option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department_id']); ?>"><?php echo htmlspecialchars($dept['department_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="request_type">Request Type</label>
                        <select id="request_type" name="request_type_id" required>
                            <option value="" disabled selected>Select Request Type (select department first) </option>
                            <?php foreach ($request_types_all as $type): ?>
                                <option value="<?php echo htmlspecialchars($type['request_type_id']); ?>" data-department="<?php echo htmlspecialchars($type['department_id']); ?>" style="display:none;"><?php echo htmlspecialchars($type['request_type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-navigation">
                        <button type="button" class="btn next-request-step">Next</button>
                    </div>
                </div>

                <!-- Step 2: Details -->
                <div class="form-step" id="requestStep2">
                    <h4>Step 2: Provide Details</h4>
                    <div class="form-group">
                        <label for="title">Brief Title</label>
                        <input type="text" id="title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Detailed Description</label>
                        <textarea id="description" name="description" rows="6" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="attachments">Upload Files/Images (Optional)</label>
                        <input type="file" id="attachments" name="attachments[]" multiple>
                        <small>You can select multiple files. Max file size: 5MB per file. Allowed types: JPG, PNG, PDF, DOC, DOCX.</small>
                    </div>
                    <div class="form-navigation">
                        <button type="button" class="btn btn-secondary prev-request-step">Previous</button>
                        <button type="button" class="btn next-request-step">Next</button>
                    </div>
                </div>

                <!-- Step 3: Confirmation -->
                <div class="form-step" id="requestStep3">
                    <h4>Step 3: Confirm Submission</h4>
                    <div id="requestSummary">
                        <p><strong>Department:</strong> <span id="summary_department"></span></p>
                        <p><strong>Request Type:</strong> <span id="summary_request_type"></span></p>
                        <p><strong>Title:</strong> <span id="summary_title"></span></p>
                        <p><strong>Description:</strong> <span id="summary_description" style="white-space: pre-wrap;"></span></p>
                        <p><strong>Attachments:</strong> <span id="summary_attachments">None</span></p>
                    </div>
                    <div class="form-navigation">
                        <button type="button" class="btn btn-secondary prev-request-step">Previous</button>
                        <button type="submit" class="btn">Confirm Submission</button>
                    </div>
                </div>
            </form>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="copyright">
                <p>&copy; 2025 Complaint Management System. All Rights Reserved.</p>
            </div>
        </div>
    </footer>
    
    <script>
    // Store all request types to filter based on department
    const allRequestTypes = <?php echo json_encode($request_types_all); ?>;
    </script>
    <script src="js/main.js"></script> 
    <script>
    // Specific JS for submit_request.php multi-step form
    document.addEventListener("DOMContentLoaded", function() {
        const submitRequestForm = document.getElementById("submitRequestForm");
        if (submitRequestForm) {
            let currentRequestStep = 1;
            const requestSteps = submitRequestForm.querySelectorAll(".form-step");
            const departmentSelect = document.getElementById("department");
            const requestTypeSelect = document.getElementById("request_type");

            function showRequestStep(stepNumber) {
                requestSteps.forEach(step => step.classList.remove("active"));
                document.getElementById(`requestStep${stepNumber}`).classList.add("active");
            }

            // Populate request types based on selected department
            if (departmentSelect && requestTypeSelect) {
                departmentSelect.addEventListener("change", function() {
                    const selectedDepartmentId = this.value;
                    requestTypeSelect.innerHTML = '<option value="" disabled selected>-- Select Request Type --</option>'; // Reset
                    allRequestTypes.forEach(type => {
                        if (type.department_id == selectedDepartmentId) {
                            const option = document.createElement("option");
                            option.value = type.request_type_id;
                            option.textContent = type.request_type_name;
                            requestTypeSelect.appendChild(option);
                        }
                    });
                });
            }

            function updateSummary() {
                document.getElementById("summary_department").textContent = departmentSelect.options[departmentSelect.selectedIndex]?.text || 'N/A';
                document.getElementById("summary_request_type").textContent = requestTypeSelect.options[requestTypeSelect.selectedIndex]?.text || 'N/A';
                document.getElementById("summary_title").textContent = document.getElementById("title").value || 'N/A';
                document.getElementById("summary_description").textContent = document.getElementById("description").value || 'N/A';
                const files = document.getElementById("attachments").files;
                if (files.length > 0) {
                    let fileNames = [];
                    for(let i=0; i < files.length; i++) {
                        fileNames.push(files[i].name);
                    }
                    document.getElementById("summary_attachments").textContent = fileNames.join(", ");
                } else {
                    document.getElementById("summary_attachments").textContent = "None";
                }
            }

            submitRequestForm.querySelectorAll(".next-request-step").forEach(button => {
                button.addEventListener("click", () => {
                    let isValid = true;
                    const currentFormStep = document.getElementById(`requestStep${currentRequestStep}`);
                    currentFormStep.querySelectorAll("input[required], select[required], textarea[required]").forEach(input => {
                        if (!input.value) {
                            isValid = false;
                            input.style.borderColor = "red";
                        } else {
                            input.style.borderColor = "#ddd";
                        }
                    });

                    if (isValid && currentRequestStep < requestSteps.length) {
                        currentRequestStep++;
                        if (currentRequestStep === 3) { // Update summary when moving to confirmation step
                            updateSummary();
                        }
                        showRequestStep(currentRequestStep);
                    }
                });
            });

            submitRequestForm.querySelectorAll(".prev-request-step").forEach(button => {
                button.addEventListener("click", () => {
                    if (currentRequestStep > 1) {
                        currentRequestStep--;
                        showRequestStep(currentRequestStep);
                    }
                });
            });

            if(requestSteps.length > 0) {
                showRequestStep(currentRequestStep); // Initialize the first step
            }
        }
    });
    </script>
</body>
</html>

