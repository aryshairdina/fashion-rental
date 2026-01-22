
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: sign-in.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$rental_id = $_GET['rental_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "fashion-rentaldb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to display success messages
function display_message($message) {
    echo "<div class='success-message'>$message</div>";
}

// Fetch rental and delivery details
$sql_rental = "SELECT r.*, d.delivery_status, d.tracking_number, bk.product_name, bk.image, bk.product_id
               FROM rental r
               LEFT JOIN delivery d ON r.rental_id = d.rental_id
               JOIN rental_details rd ON r.rental_id = rd.rental_id
               JOIN baju_kurung bk ON rd.product_id = bk.product_id
               WHERE r.rental_id = ? AND r.user_id = ?";
$stmt_rental = $conn->prepare($sql_rental);
$stmt_rental->bind_param("ii", $rental_id, $user_id);
$stmt_rental->execute();
$result_rental = $stmt_rental->get_result();
$rental = $result_rental->fetch_assoc();

if (!$rental) {
    die("Rental not found.");
}

// Handle Product Review Submission
if (isset($_POST['submit_review'])) {
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];
    $product_id = $rental['product_id'];

    // Insert review into product_review table
    $insert_review_sql = "INSERT INTO product_review (user_id, product_id, rating, comment, review_date) VALUES (?, ?, ?, ?, NOW())";
    $stmt_review = $conn->prepare($insert_review_sql);
    $stmt_review->bind_param("iiis", $user_id, $product_id, $rating, $comment);

    if ($stmt_review->execute()) {
        display_message("Review submitted successfully!");
        header("Refresh: 2; url=cust-rentaldetails.php?rental_id=$rental_id");
    } else {
        display_message("Failed to submit review. Please try again.");
    }
}

// Check if the user has already submitted a review for this product
$product_id = $rental['product_id'];
$sql_check_review = "SELECT COUNT(*) AS review_count FROM product_review WHERE user_id = ? AND product_id = ?";
$stmt_check_review = $conn->prepare($sql_check_review);
$stmt_check_review->bind_param("ii", $user_id, $product_id);
$stmt_check_review->execute();
$result_check_review = $stmt_check_review->get_result();
$review_data = $result_check_review->fetch_assoc();
$has_reviewed = $review_data['review_count'] > 0;

// Handle Delivery Update
if (isset($_POST['update_delivery'])) {
    $tracking_number = $_POST['tracking_number'];

    // Update delivery status and tracking number
    $update_delivery_sql = "UPDATE delivery SET delivery_status = 'Returning', tracking_number = ? WHERE rental_id = ?";
    $stmt_update = $conn->prepare($update_delivery_sql);
    $stmt_update->bind_param("si", $tracking_number, $rental_id);

    if ($stmt_update->execute()) {
        display_message("Delivery updated successfully!");
        header("Refresh: 2; url=cust-rentaldetails.php?rental_id=$rental_id");
    } else {
        display_message("Failed to update delivery. Please try again.");
    }
}

// Handle Mark as Delivered
if (isset($_POST['mark_delivered'])) {
    // Update delivery status to "Delivered"
    $update_status_sql = "UPDATE delivery SET delivery_status = 'Delivered' WHERE rental_id = ?";
    $stmt_status = $conn->prepare($update_status_sql);
    $stmt_status->bind_param("i", $rental_id);

    if ($stmt_status->execute()) {
        display_message("Parcel marked as delivered!");
        header("Refresh: 2; url=cust-rentaldetails.php?rental_id=$rental_id");
    } else {
        display_message("Failed to update delivery status. Please try again.");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Details | Rentique</title>
    <link rel="stylesheet" href="cust-rentaldetails.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <button class="btn-search" onclick="location.href='search-page.php'">
                <img src="images/search-icon.png" alt="Search">
            </button>
            <button class="btn-account" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="Account">
            </button>
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <section class="rental-details-container">
        <div class="back-btn">
            <a href="my-account.php" class="back-button">
                <img src="images/back-icon.png" alt="Back Icon">
            </a>
            <h1>RENTAL DETAILS</h1>
        </div><br>

        <!-- Rental Status Flow -->
        <div class="rental-status">
            <div class="status-step <?php echo $rental['rental_status'] === 'Rental' || $rental['delivery_status'] === 'Ready for Delivery' || $rental['rental_status'] === 'Complete' ? 'active' : ''; ?>">
                <div class="circle">✔</div>
                <p>Rental</p>
            </div>
            <div class="status-line <?php echo $rental['delivery_status'] === 'Ready for Delivery' || $rental['rental_status'] === 'Complete' ? 'active' : ''; ?>"></div>
            <div class="status-step <?php echo $rental['delivery_status'] === 'Ready for Delivery' || $rental['rental_status'] === 'Complete' ? 'active' : ''; ?>">
                <div class="circle">🚚</div>
                <p>Delivery</p>
            </div>
            <div class="status-line <?php echo $rental['rental_status'] === 'Complete' ? 'active' : ''; ?>"></div>
            <div class="status-step <?php echo $rental['rental_status'] === 'Complete' ? 'active' : ''; ?>">
                <div class="circle">✔</div>
                <p>Completed</p>
            </div>
        </div>

        <!-- Rental Information -->
        <div class="rental-info">
            <img src="images/<?php echo $rental['image']; ?>" alt="Product Image">
            <div>
                <p><strong>Product:</strong> <?php echo $rental['product_name']; ?></p>
                <p><strong>Rental Period:</strong> <?php echo $rental['rental_start_date']; ?> to <?php echo $rental['rental_end_date']; ?></p>
                <p><strong>Rental Status:</strong> <?php echo ucfirst($rental['rental_status']); ?></p>
                <p><strong>Rental Condition:</strong> <?php echo ucfirst($rental['rental_condition']); ?></p>
                <p><strong>Delivery Status:</strong> <?php echo ucfirst($rental['delivery_status']); ?></p>
                <p><strong>Tracking Number:</strong> <?php echo $rental['tracking_number'] ?: 'Not yet provided'; ?></p>

                <!-- Mark as Delivered Button -->
                <?php if ($rental['delivery_status'] === "Ready for Delivery"): ?>
                    <form id="mark-delivered-form" action="" method="POST">
                        <button type="button" id="mark-delivered-btn">Mark as Delivered</button>
                        <input type="hidden" name="mark_delivered" value="1">
                    </form>

                    <script>
                        document.getElementById('mark-delivered-btn').addEventListener('click', function () {
                            Swal.fire({
                                title: 'Are you sure?',
                                text: 'Do you want to mark this parcel as delivered?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, mark as delivered',
                                cancelButtonText: 'Cancel'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    document.getElementById('mark-delivered-form').submit();
                                }
                            });
                        });
                    </script>
                <?php endif; ?>
            </div>
        </div>

        <!-- Update Delivery -->
        <div class="update-delivery">
            <h2>Update Return Baju Kurung</h2>
            <?php if ($rental['tracking_number'] === NULL || $rental['delivery_status'] === 'Delivered'): ?>
                <form id="update-delivery-form" action="" method="POST">
                    <label for="tracking_number">Return Tracking Number:</label>
                    <input type="text" name="tracking_number" id="tracking_number" required>
                    <button type="button" id="update-delivery-btn">Update No Tracking</button>
                    <input type="hidden" name="update_delivery" value="1">
                </form>

                <script>
                    document.getElementById('update-delivery-btn').addEventListener('click', function () {
                        const form = document.getElementById('update-delivery-form');
                        const trackingNumber = document.getElementById('tracking_number').value;

                        if (!trackingNumber) {
                            Swal.fire('Error', 'Tracking number cannot be empty.', 'error');
                            return;
                        }

                        Swal.fire({
                            title: 'Success!',
                            text: 'Tracking number has been updated.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            form.submit();
                        });
                    });
                </script>
            <?php else: ?>
                <p class="success-message">Tracking number has been updated!</p>
            <?php endif; ?>
        </div>

        <!-- Product Review -->
        <?php if (!$has_reviewed): ?>
            <div class="product-review">
                <h2>Leave a Review</h2>
                <form id="review-form" action="" method="POST">
                    <label for="rating">Rating:</label>
                    <div class="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star-<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>">
                            <label for="star-<?php echo $i; ?>">★</label>
                        <?php endfor; ?>
                    </div>
                    <label for="comment">Comment:</label>
                    <textarea name="comment" id="comment" rows="4" required></textarea><br>
                    <button type="button" id="submit-review-btn">Submit Review</button>
                    <input type="hidden" name="submit_review" value="1">
                </form>

                <script>
                    document.getElementById('submit-review-btn').addEventListener('click', function () {
                        const form = document.getElementById('review-form');
                        const rating = document.querySelector('input[name="rating"]:checked');
                        const comment = document.getElementById('comment').value;

                        if (!rating || !comment) {
                            Swal.fire('Error', 'Please provide a rating and comment.', 'error');
                            return;
                        }

                        Swal.fire({
                            title: 'Success!',
                            text: 'Thank you for your review.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            form.submit();
                        });
                    });
                </script>
            </div>
        <?php else: ?>
            <p class="success-message">You have already submitted a review for this product. Thank you!</p>
        <?php endif; ?>
    </section>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
