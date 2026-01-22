<?php
session_start(); // Ensure session is started

// Connect to the database
$servername = "localhost";
$username = "root";  // Default for XAMPP
$password = "";      // Default for XAMPP
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Update status and remarks
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sell_id = $_POST['sell_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];

    $sql = "UPDATE baju_kurung_sell 
            SET status = '$status', admin_remark = '$remarks' 
            WHERE sell_id = $sell_id";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Baju Kurung review updated successfully.'];
        header("Location: manage-sell.php"); // Redirect to clear POST data
        exit();
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Error updating review: ' . $conn->error];
    }
}

// Fetch all pending submissions
$sql = "SELECT * FROM baju_kurung_sell WHERE status = 'Pending'";
$result = $conn->query($sql);

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Baju Kurung | Rentique</title> 
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="manage-sell.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <li><a href="dashboard-staff.php">Home</a></li>
                <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                <li><a href="manage-staff.php">Manage Staff</a></li>
                <li><a href="manage-rental.php">List Rental</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php if (isset($message)) { echo "<p class='message'>$message</p>"; } ?>

        <section class="review-section">
            <h2 class="title">Pending Submissions</h2>
            <?php
            if ($result->num_rows > 0) {
                echo "<table>";
                echo "<thead>
                        <tr>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Baju Name</th>
                            <th>Price (RM)</th>
                            <th>Contact</th>
                            <th>Picture</th>
                            <th>Actions</th>
                        </tr>
                      </thead>";
                echo "<tbody>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['sell_id'] . "</td>";
                    echo "<td>" . $row['user_id'] . "</td>";
                    echo "<td>" . $row['baju_name'] . "</td>";
                    echo "<td>" . number_format($row['price'], 2) . "</td>";
                    echo "<td>" . $row['contact_details'] . "</td>";
                    echo "<td><img src='" . $row['picture_url'] . "' alt='Baju Image' width='80'></td>";
                    echo "<td>
                            <form action='manage-sell.php' method='POST'>
                                <input type='hidden' name='sell_id' value='" . $row['sell_id'] . "'>
                                <select name='status'>
                                    <option value='Accepted'>Accept</option>
                                    <option value='Rejected'>Reject</option>
                                </select>
                                <textarea name='remarks' placeholder='Add remarks'></textarea>
                                <button type='submit'>Update</button>
                            </form>
                          </td>";
                    echo "</tr>";
                }
                echo "</tbody>";
                echo "</table>";
            } else {
                echo "<p>No pending submissions.</p>";
            }
            ?>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>


<script>
    // Check for a PHP session message
    <?php if (isset($_SESSION['message'])): ?>
        Swal.fire({
            title: "<?php echo $_SESSION['message']['type'] === 'success' ? 'Success!' : 'Error!'; ?>",
            text: "<?php echo $_SESSION['message']['text']; ?>",
            icon: "<?php echo $_SESSION['message']['type']; ?>",
            confirmButtonText: 'OK'
        });
        <?php unset($_SESSION['message']); // Clear the message after displaying ?>
    <?php endif; ?>
</script>

</body>
</html>
