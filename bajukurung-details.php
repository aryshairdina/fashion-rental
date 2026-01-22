<?php
include('session.php'); // Include session check at the top of your page
?>

<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch product details
$product_id = $_GET['product_id'] ?? null;
$productSql = "SELECT * FROM baju_kurung WHERE product_id = ?";
$stmt = $conn->prepare($productSql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$productResult = $stmt->get_result();
$product = $productResult->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Fetch previous and next product IDs
$prevSql = "SELECT product_id FROM baju_kurung WHERE product_id < ? ORDER BY product_id DESC LIMIT 1";
$nextSql = "SELECT product_id FROM baju_kurung WHERE product_id > ? ORDER BY product_id ASC LIMIT 1";

$stmtPrev = $conn->prepare($prevSql);
$stmtPrev->bind_param("i", $product_id);
$stmtPrev->execute();
$prevResult = $stmtPrev->get_result();
$prevProduct = $prevResult->fetch_assoc();

$stmtNext = $conn->prepare($nextSql);
$stmtNext->bind_param("i", $product_id);
$stmtNext->execute();
$nextResult = $stmtNext->get_result();
$nextProduct = $nextResult->fetch_assoc();

// Fetch product reviews
$reviewSql = "SELECT rating, comment, review_date FROM product_review WHERE product_id = ?";
$stmtReview = $conn->prepare($reviewSql);
$stmtReview->bind_param("i", $product_id);
$stmtReview->execute();
$reviewResult = $stmtReview->get_result();
$reviews = $reviewResult->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['product_name']) ?> | Rentique</title>
    <link rel="stylesheet" href="bajukurung-details.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <?php
                $nav_links = [
                    'dashboard-customer.php' => 'Home',
                    'baju-kurung.php' => 'Baju Kurung',
                    'sell-yours.php' => 'Sell Yours',
                    'faq.php' => 'FAQ',
                    'about-us.php' => 'About Us',
                ];
                foreach ($nav_links as $link => $label) {
                    echo "<li><a href=\"$link\">$label</a></li>";
                }
                ?>
            </ul>
        </nav>
        <div class="header-buttons">
            <button class="btn-search" onclick="location.href='search-page.php'">
                <img src="images/search-icon.png" alt="Search">
            </button>
            <button class="btn-account" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="Account">
            </button>
            <button class="btn-signout" onclick="location.href='index.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="product-container">
            <!-- Product Image -->
            <div class="image-container">
                <img src="images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="product-image">
            </div>

            <!-- Product Details -->
            <div class="product-details">
                <h1><?= htmlspecialchars($product['product_name']) ?></h1>
                <p><?= htmlspecialchars($product['description']) ?></p>
                <p><strong>Price:</strong> RM<?= number_format($product['price'], 2) ?> / day</p>

                <!-- Calendar for Rent Dates -->
                <form method="POST" action="check-out.php">
                    <label for="start_date">Start Rent Date:</label>
                    <input type="date" id="start_date" name="start_date" required>

                    <label for="end_date">End Rent Date:</label>
                    <input type="date" id="end_date" name="end_date" required>

                    <!-- Hidden field for product ID -->
                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>"><br>

                    <!-- Rent Now Button -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button type="submit" class="rent-button">Rent Now</button>
                    <?php else: ?>
                        <a href="sign-in.php" class="rentrent">Rent Now</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Previous and Next Navigation -->
        <div class="product-navigation">
            <?php if ($prevProduct): ?>
                <a href="bajukurung-details.php?product_id=<?= htmlspecialchars($prevProduct['product_id']) ?>" class="nav-button prev-button">
                    &larr; Previous
                </a>
            <?php endif; ?>

            <?php if ($nextProduct): ?>
                <a href="bajukurung-details.php?product_id=<?= htmlspecialchars($nextProduct['product_id']) ?>" class="nav-button next-button">
                    Next &rarr;
                </a>
            <?php endif; ?>
        </div>

        <!-- Size Chart -->
        <div class="size-chart">
            <h3>Size Chart</h3>
            <img src="images/<?= htmlspecialchars($product['size_chart']) ?>" alt="Size Chart">
        </div><br><br>

        <!-- Product Reviews Section -->
         <div class="product-reviews">
            <h3>Customer Reviews</h3>
            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review"><br>
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="<?= $i <= $review['rating'] ? 'filled-star' : 'empty-star' ?>">&#9733;</span>
                                <?php endfor; ?>
                            </div>
                            <p class="comment"><?= htmlspecialchars($review['comment']) ?></p>
                            <small class="created-at"><?= htmlspecialchars($review['review_date']) ?></small>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                            <p>No reviews yet for this product.</p>
                            <?php endif; ?>
                        </div>
                    </main>
                    <!-- Footer -->
                     <footer>
                        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
                    </footer>
                </body>
                </html>
