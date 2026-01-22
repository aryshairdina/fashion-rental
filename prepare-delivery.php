<?php
// Database connection
$servername = "localhost";
$username = "root"; // Default for XAMPP
$password = "";     // Default for XAMPP
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get rental_id from URL or set default for testing
$rentalId = isset($_GET['rental_id']) ? $_GET['rental_id'] : 4;

// Fetch rental and delivery details
$sql = "
    SELECT r.rental_id, r.rental_status, u.full_name, u.address, 
           d.delivery_status, d.tracking_number, p.product_name
    FROM rental r
    JOIN user_account u ON r.user_id = u.user_id
    JOIN delivery d ON r.rental_id = d.rental_id
    JOIN rental_details rd ON r.rental_id = rd.rental_id
    JOIN baju_kurung p ON rd.product_id = p.product_id
    WHERE r.rental_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $rentalId);
$stmt->execute();
$result = $stmt->get_result();
$details = $result->fetch_assoc();

if (!$details) {
    die("<p>No details found for Rental ID: $rentalId</p>");
}

// Fetch delivery personnel options
$personnelSql = "SELECT delivery_personnel_id, delivery_personnel_name, vehicle_details FROM delivery_personnel";
$personnelResult = $conn->query($personnelSql);

$personnelList = [];
if ($personnelResult->num_rows > 0) {
    while ($row = $personnelResult->fetch_assoc()) {
        $personnelList[] = $row;
    }
}

// Handle form submission
$message = ""; // To store the success or error message
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $deliveryPersonnelId = $_POST['delivery_personnel'];
    $trackingNumber = $_POST['tracking_number'];

    if (empty($trackingNumber)) {
        $message = "<div class='message error'>Tracking number is required.</div>";
    } else {
        // Update delivery details
        $updateSql = "UPDATE delivery 
                      SET delivery_status = 'Ready for Delivery', 
                          delivery_personnel_id = ?, 
                          tracking_number = ? 
                      WHERE rental_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("isi", $deliveryPersonnelId, $trackingNumber, $rentalId);

        if ($updateStmt->execute()) {
            $message = "<div class='message success'>Delivery status updated successfully! Tracking number: $trackingNumber.</div>";
        } else {
            $message = "<div class='message error'>Failed to update delivery status.</div>";
        }
    }
}

// Check if delivery status is already "Ready for Delivery"
$deliveryStatusSql = "SELECT delivery_status FROM delivery WHERE rental_id = ?";
$statusStmt = $conn->prepare($deliveryStatusSql);
$statusStmt->bind_param("i", $rentalId);
$statusStmt->execute();
$statusResult = $statusStmt->get_result();
$statusRow = $statusResult->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prepare Delivery | Rentique</title>
    <link rel="stylesheet" href="prepare-delivery.css">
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
                <li><a href="dashboard-staff.php">Home</a></li>
                <li><a href="manage-sell.php">Manage Selling Requests</a></li>
                <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                <li><a href="manage-rental.php">Manage Rental</a></li>
                <li><a href="manage-staff.php">Manage Staff</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <!-- Back Button and Title -->
        <div class="title-container">
            <a href="manage-rental.php" class="back-button">
                <img src="images/back-icon.png" alt="Back Icon">
            </a>
            <h1>Prepare Delivery</h1>
        </div>

        <?= $message ?>

        <section class="details-section">
            <h2>Order #<?= $details['rental_id'] ?></h2>
            <p><strong>Customer:</strong> <?= $details['full_name'] ?></p>
            <p><strong>Shipping Address:</strong> <?= $details['address'] ?></p>
            <p><strong>Delivery Status:</strong> <?= $details['delivery_status'] ?></p>
            <p><strong>Tracking Number:</strong> <?= $details['tracking_number'] ?: "Not Assigned" ?></p>
        </section>

        <?php if ($statusRow['delivery_status'] !== 'Ready for Delivery'): ?>
            <form method="POST" class="action-form" id="ready-delivery-form">
                <label for="delivery_personnel">Assign Delivery Personnel:</label>
                <select id="delivery_personnel" name="delivery_personnel" required>
                    <option value="">-- Select Delivery Personnel --</option>
                    <?php foreach ($personnelList as $personnel): ?>
                        <option value="<?= $personnel['delivery_personnel_id'] ?>">
                            <?= $personnel['delivery_personnel_name'] ?> (<?= $personnel['vehicle_details'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="tracking_number">Enter Tracking Number:</label>
                <input type="text" id="tracking_number" name="tracking_number" placeholder="Tracking Number" required>

                <!-- Change button type to button for SweetAlert2 integration -->
                <button type="button" class="btn ready-btn" id="mark-ready-btn">Mark as Ready for Delivery</button>
            </form>
        <?php else: ?>
            <p>The delivery is already marked as Ready for Delivery. You cannot submit again.</p>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <!-- SweetAlert2 Integration -->
    <script>
        document.getElementById('mark-ready-btn').addEventListener('click', function () {
            const form = document.getElementById('ready-delivery-form');
            const personnel = document.getElementById('delivery_personnel').value;
            const trackingNumber = document.getElementById('tracking_number').value;

            if (!personnel || !trackingNumber) {
                Swal.fire('Error', 'Please fill out all fields before submitting.', 'error');
                return;
            }

            // Show SweetAlert2 success message
            Swal.fire({
                title: 'Success!',
                text: 'The order has been marked as "Ready for Delivery".',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // Submit the form after showing success message
                form.submit();
            });
        });
    </script>
</body>
</html>
