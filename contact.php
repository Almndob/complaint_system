<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Complaint and Request System</title>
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
                    <li><a href="contact.php" class="active">Contact Us</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li><a href="track_request_public.php">Track Request</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="container page-section">
            <h2>Contact Us</h2>
            <p>If you have any questions, need support, or want to provide feedback, please don't hesitate to reach out to us. We are here to help!</p>

            <div class="contact-container">
                <div class="contact-form-section auth-form-container" style="margin-top: 20px; margin-bottom: 40px;">
                    <h3>Send Us a Message</h3>
                    <form action="#" method="POST"> <!-- Placeholder action -->
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" rows="6" required></textarea>
                        </div>
                        <button type="submit" class="btn">Send Message</button>
                    </form>
                </div>

                <div class="contact-info-section">
                    <h3>Our Contact Information</h3>
                    <p>You can also reach us through the following channels:</p>
                    <ul>
                        <li><strong>Support Email:</strong> <a href="mailto:support@cmsplatform.com">support@cmsplatform.com</a></li>
                        <li><strong>Emergency Phone:</strong> +1-234-567-8900 (For urgent matters only)</li>
                        <li><strong>Service Hours:</strong> Monday - Friday, 9:00 AM - 5:00 PM (Local Time)</li>
                        <li><strong>Office Address:</strong> 123 Innovation Drive, Tech City, TC 54321</li>
                    </ul>
                    
                    <p>We aim to respond to all inquiries within 24-48 business hours.</p>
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

