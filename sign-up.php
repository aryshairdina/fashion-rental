<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="sign-up.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function togglePassword(inputId, iconId) {
            const passwordField = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);

            if (passwordField.type === "password") {
                passwordField.type = "text";
                toggleIcon.textContent = "👁️"; // Visible icon
            } else {
                passwordField.type = "password";
                toggleIcon.textContent = "👁️‍🗨️"; // Hidden icon
            }
        }
    </script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
    </header>

    <!-- Sign-Up Form -->
    <div class="signup-container">
        <div class="signup-box">
            <h2>Create Your Account</h2>
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Database connection
                $servername = "localhost";
                $username = "root"; // Default XAMPP username
                $password = ""; // Default XAMPP password
                $dbname = "fashion-rentaldb";

                $conn = new mysqli($servername, $username, $password, $dbname);

                // Check connection
                if ($conn->connect_error) {
                    die("Connection failed: " . $conn->connect_error);
                }

                // Capture form data
                $full_name = htmlspecialchars($_POST['name']);
                $email = htmlspecialchars($_POST['email']);
                $password = htmlspecialchars($_POST['password']);
                $confirm_password = htmlspecialchars($_POST['confirm-password']);
                $user_type = "customer"; // Default user type

                // Validate input
                if ($password !== $confirm_password) {
                    echo "<p style='color: red;'>Passwords do not match.</p>";
                } else {
                    // Hash the password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO user_account (`full_name`, email, password, user_type) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $full_name, $email, $hashed_password, $user_type);

                    if ($stmt->execute()) {
                        echo "<script>
                            Swal.fire({
                                icon: 'success',
                                title: 'Account Created',
                                text: 'Your account has been created successfully! You can now sign in.',
                                confirmButtonText: 'Sign In',
                                allowOutsideClick: false
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = 'sign-in.php';
                                }
                            });
                        </script>";
                    } else {
                        echo "<p style='color: red;'>Error: " . $stmt->error . "</p>";
                    }

                    $stmt->close();
                }

                $conn->close();
            }
            ?>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
                <div class="form-group password-wrapper">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <span class="toggle-icon" id="toggle-password" onclick="togglePassword('password', 'toggle-password')">👁️‍🗨️</span>
                </div>
                <div class="form-group password-wrapper">
                    <label for="confirm-password">Confirm Password</label>
                    <input type="password" id="confirm-password" name="confirm-password" placeholder="Re-enter your password" required>
                    <span class="toggle-icon" id="toggle-confirm-password" onclick="togglePassword('confirm-password', 'toggle-confirm-password')">👁️‍🗨️</span>
                </div>
                <button type="submit" class="btn-submit">Sign Up</button>
            </form>
            <p>Already have an account? <a href="sign-in.php">Sign In</a></p>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
