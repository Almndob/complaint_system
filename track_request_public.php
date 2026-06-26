<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Your Request - Complaint and Request System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
                        <img  src="images/logos.jpg" alt="">

            <div class="logo">Ministry of Education </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li><a href="track_request_public.php" class="active">Track Request</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="container page-section">
            <div class="auth-form-container" style="max-width: 600px;">
                <h2>Track Your Request Status</h2>
                <p>Enter your ID number or the unique request number you received upon submission to view the current status and details of your request.</p>
                <!-- php/track_process_public.php -->
                <form action="php/track_process_public.php" method="POST"> <!-- Action will point to PHP script -->
                    <div class="form-group">
                        <label for="tracking_id">ID Number or Request Number</label>
                        <input type="text" id="tracking_id" name="tracking_id" required placeholder="Enter your ID or Request Number">
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Track Status</button>
                </form>

                <!-- Results will be displayed here by PHP/JS -->
                <div id="request_status_result" style="margin-top: 30px;">
                    <!-- Example of how results might look (to be dynamically populated) -->
                    <!-- 
                    <h3>Request Details</h3>
                    <p><strong>Request Number:</strong> <span id="res_request_number"></span></p>
                    <p><strong>Title:</strong> <span id="res_title"></span></p>
                    <p><strong>Current Status:</strong> <span id="res_status" class="status-badge status-in-process"></span></p>
                    <p><strong>Submitted On:</strong> <span id="res_submission_date"></span></p>
                    <p><strong>Last Update:</strong> <span id="res_last_update"></span></p>
                    <h4>Updates Log:</h4>
                    <ul class="timeline" id="res_timeline">
                        <li class="timeline-item">
                            <strong>Status: In Progress</strong>
                            <div class="time">2025-05-08 10:00:00</div>
                            <p>Your request is currently being reviewed by the concerned department.</p>
                        </li>
                        <li class="timeline-item">
                            <strong>Status: Submitted</strong>
                            <div class="time">2025-05-07 15:30:00</div>
                            <p>Request successfully submitted.</p>
                        </li>
                    </ul>
                    -->
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="contact.php">Contact</a>
            </div>
            <div class="social-links">
                <a href="#">Facebook</a>
                <a href="#">Twitter</a>
                <a href="#">LinkedIn</a>
            </div>
            <div class="copyright">
                <p>&copy; 2025 Complaint Management System. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>

