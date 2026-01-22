<?php
include('session.php'); // Include session check at the top of your page
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Baju Kurung Rental | Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashboard-customer.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <div class="header-buttons">
            <button class="btn-search" onclick="location.href='search-page.php'">
                <img src="images/search-icon.png" alt="Search">
            </button>
            <button class="btn-account" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="My Account">
            </button>
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-text">
            <h1>Discover the Perfect <br> Baju Kurung for Any Occasion</h1>
            <p>Browse our curated collection of traditional and modern baju kurung rentals. Enjoy elegance and convenience like never before.</p>
            <a href="baju-kurung.php" class="btn-cta">Explore Now</a>
        </div>
        <div class="hero-image">
            <img src="images/download.jpeg" alt="Fashionable Baju Kurung">
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <!-- Footer Buttons -->
        <div class="footer-buttons">
            <a href="about-us.php" class="footer-btn">About Us</a>
            <a href="faq.php" class="footer-btn">FAQ</a>
        </div>

        <!-- Footer Contact -->
        <div class="footer-contact">
            <p><strong>Stay Connected with Rentique!</strong></p>
            <p>📩 Have questions? Reach out to us: <a href="mailto:support@rentique.com">support@rentique.com</a></p>
            <p>📞 Call or WhatsApp us: +60 [Your Phone Number]</p>
        </div>

        <!-- Social Media Section -->
        <div class="footer-social-media">
            <p><strong>Explore More:</strong></p>
            <p>🌐 Follow us on social media for the latest updates and exclusive offers.</p>
            <div class="social-icons">
                <a href="https://instagram.com" target="_blank"><img src="images/instagram-icon.png" alt="Instagram"></a>
                <a href="https://tiktok.com" target="_blank"><img src="images/tiktok-icon.png" alt="TikTok"></a>
                <a href="https://twitter.com" target="_blank"><img src="images/x-icon.png" alt="X"></a>
            </div>
            <p><strong>Rentique - Elevate Your Style!</strong></p>
        </div>

        <!-- Copyright -->
        <p>&copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a></p>
    </footer>
</body>
</html>
