<?php
// Database connection
$servername = "localhost";
$username = "root"; // Default for XAMPP
$password = "";     // Default for XAMPP
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle search query
$searchQuery = "";
if (isset($_GET['search'])) {
    $searchQuery = $_GET['search'];
}

// Fetch rental data with search
$sql = "
    SELECT r.rental_id, u.full_name, r.rental_start_date, r.rental_status, 
           p.payment_status, p.amount, d.delivery_status
    FROM rental r
    JOIN user_account u ON r.user_id = u.user_id
    LEFT JOIN payment p ON r.rental_id = p.rental_id
    LEFT JOIN delivery d ON r.rental_id = d.rental_id
    WHERE r.rental_id LIKE '%$searchQuery%'
    ORDER BY r.rental_id DESC";
$result = $conn->query($sql);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals | Admin Panel</title>
    <link rel="stylesheet" href="manage-rental.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<body>
    <div class="wrapper">
        <!-- Header -->
        <header>
            <div class="logo">Rentique</div>
            <nav>
                <ul>
                    <li><a href="dashboard-staff.php">Home</a></li>
                    <li><a href="manage-sell.php">Manage Selling Requests</a></li>
                    <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                    <li><a href="manage-staff.php">Manage Staff</a></li>
                </ul>
            </nav>
        </header>
        <main>
            <h1 class="form-title">Manage Rentals</h1>
            <!-- Search Bar -->
            <div class="search-bar">
                <form action="" method="GET">
                    <input type="text" name="search" placeholder="Search by Rental ID" value="<?= htmlspecialchars($searchQuery) ?>">
                    <button type="submit">Search</button>
                </form>
            </div>

            <!-- Table Container -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Rental ID</th>
                            <th>Date</th>
                            <th>User</th>
                            <th>Total (RM)</th>
                            <th>Payment Status</th>
                            <th>Rental Status</th>
                            <th>Delivery Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td><a href='rental-details.php?rental_id=" . $row['rental_id'] . "'>#". $row['rental_id'] ."</a></td>";
                                echo "<td>". $row['rental_start_date'] ."</td>";
                                echo "<td>". $row['full_name'] ."</td>";
                                echo "<td>RM ". number_format($row['amount'], 2) ."</td>";
                                echo "<td class='status ". strtolower($row['payment_status']) ."'>". $row['payment_status'] ."</td>";
                                echo "<td class='status ". strtolower($row['rental_status']) ."'>". $row['rental_status'] ."</td>";
                                echo "<td class='status ". strtolower($row['delivery_status']) ."'>". $row['delivery_status'] ."</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No rentals found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
        <!-- Footer -->
        <footer>
            &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
        </footer>
    </div>
</body>
</html>
