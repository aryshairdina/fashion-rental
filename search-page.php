<?php
include('session.php'); // Include session check at the top of your page
?>

<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Fetch search results
$search_results = [];
if (isset($_POST['search'])) {
    $search_query = $conn->real_escape_string($_POST['search_query']);
    $sql = "SELECT * FROM baju_kurung WHERE (product_name LIKE '%$search_query%' OR description LIKE '%$search_query%') AND status = '1'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $search_results = $result->fetch_all(MYSQLI_ASSOC);
    }
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rentique | Search</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="search-page.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <li><a href="dashboard-customer.php">Home</a></li>
                <li><a href="baju-kurung.php">Baju Kurung</a></li>
                <li><a href="sell-yours.php">Sell Yours</a></li>
                <li><a href="faq.php">FAQ</a></li>
                <li><a href="about-us.php">About Us</a></li>
            </ul>
        </nav>
        <div class="header-buttons">
            <button class="btn-account" onclick="location.href='shopping-cart.php'">
                <img src="images/cart-icon.png" alt="Cart">
            </button>
            <?php if(isset($_SESSION['user_id'])): ?>
                <button class="btn-search" onclick="location.href='my-account.php'">
                    <img src="images/account-icon.png" alt="Account">
                </button>
                <button class="btn-signout" onclick="location.href='sign-out.php'">
                    <img src="images/signout-icon.png" alt="Sign Out">
                </button>
            <?php else: ?>
                <button class="btn-signin" onclick="location.href='login.php'">Sign In</button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Search Section -->
    <section class="search-section">
        <div class="search-container">
            <h1>Search for Baju Kurung</h1>
            <form action="search-page.php" method="POST" class="search-form">
                <input type="text" name="search_query" placeholder="Enter keywords..." required>
                <button type="submit" name="search">Search</button>
            </form>
        </div>

        <div class="search-results">
            <?php if (!empty($search_results)): ?>
                <?php foreach ($search_results as $product): ?>
                    <div class="product-card">
                        <img src="images/<?php echo $product['image']; ?>" alt="<?php echo $product['product_name']; ?>">
                        <h2><?php echo $product['product_name']; ?></h2>
                        <p><?php echo $product['description']; ?></p>
                        <p class="price">RM <?php echo number_format($product['price'], 2); ?></p>
                        <button class="btn-cta">Rent Now</button>
                    </div>
                <?php endforeach; ?>
            <?php elseif (isset($_POST['search'])): ?>
                <p class="no-results">No results found for your search query.</p>
            <?php endif; ?>
        </div>
    </section>

   <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
