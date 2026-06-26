<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Complaint and Request System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- <header>
        <div class="container">
            <div class="logo">CMS Platform</div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="login.php" class="active">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li><a href="track_request_public.php">Track Request</a></li>
                </ul>
            </nav>
        </div>
    </header> -->

    <main>
        <section class="container">
            <div class="auth-form-container">
                <h2>Login to Your Account</h2>
                <form action="php/login_process.php" method="POST"> <!-- Action will point to PHP script -->
                    <div class="form-group">
                        <label for="username_email">Username or Email</label>
                        <input type="text" id="username_email" name="username_email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <input type="checkbox" id="remember_me" name="remember_me">
                        <label for="remember_me" style="display: inline; font-weight: normal;">Remember Me</label>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Login</button>
                    <div class="form-links">
                        <a href="#">Forgot Password?</a> <!-- Link to password reset page -->
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="contact.html">Contact</a>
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

