<?php
// Start session
session_start();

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

// Handle adding a new staff
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_staff'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password
    $user_type = "staff";

    $sql_insert = "INSERT INTO user_account (full_name, email, phone, address, password, user_type) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("ssssss", $full_name, $email, $phone, $address, $password, $user_type);
    
    if ($stmt_insert->execute()) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Staff added successfully.'];
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to add staff. Try again.'];
    }
    $stmt_insert->close();
}

// Handle editing a staff member
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_staff'])) {
    $user_id = $_POST['user_id'];
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    $sql_update = "UPDATE user_account SET full_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssssi", $full_name, $email, $phone, $address, $user_id);

    if ($stmt_update->execute()) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Staff details updated successfully.'];
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to update staff details. Try again.'];
    }
    $stmt_update->close();
}

// Handle deleting a staff member
if (isset($_GET['delete_staff_id'])) {
    $user_id = intval($_GET['delete_staff_id']);

    $sql_delete = "DELETE FROM user_account WHERE user_id = ? AND user_type = 'staff'";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $user_id);

    if ($stmt_delete->execute()) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Staff deleted successfully.'];
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to delete staff. Try again.'];
    }

    $stmt_delete->close();

    // Redirect back to manage-staff.php
    header("Location: manage-staff.php");
    exit();
}

// Handle search functionality
$search_term = "";
if (isset($_POST['search'])) {
    $search_term = $_POST['search_term'];
    $sql_staff = "SELECT * FROM user_account WHERE user_type = 'staff' AND (full_name LIKE ? OR email LIKE ?)";
    $stmt_staff = $conn->prepare($sql_staff);
    $search_term_param = "%" . $search_term . "%";
    $stmt_staff->bind_param("ss", $search_term_param, $search_term_param);
    $stmt_staff->execute();
    $result_staff = $stmt_staff->get_result();
    $stmt_staff->close();
} else {
    // Fetch all staff members
    $sql_staff = "SELECT * FROM user_account WHERE user_type = 'staff'";
    $result_staff = $conn->query($sql_staff);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <link rel="stylesheet" href="manage-staff.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <li><a href="dashboard-staff.php">Home</a></li>
                <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                <li><a href="manage-rental.php">List Rental</a></li>
                <li><a href="manage-sell.php">Manage Selling Requests</a></li>
            </ul>
        </nav>
    </header>

    <div class="admin-container">
        <h1 class="form-title">Manage Staff</h1>
        <div class="search-bar">
            <form method="POST" action="">
                <input type="text" name="search_term" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search staff" required>
                <button type="submit" name="search">Search</button>
            </form>
            <button onclick="openAddForm()">Add Staff</button>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_staff->num_rows > 0): ?>
                    <?php while ($staff = $result_staff->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $staff['user_id']; ?></td>
                            <td><?php echo $staff['full_name']; ?></td>
                            <td><?php echo $staff['email']; ?></td>
                            <td><?php echo $staff['phone']; ?></td>
                            <td><?php echo $staff['address']; ?></td>
                            <td>
                                <button class="btn" onclick="openEditForm(
                                    <?php echo $staff['user_id']; ?>, 
                                    '<?php echo $staff['full_name']; ?>', 
                                    '<?php echo $staff['email']; ?>', 
                                    '<?php echo $staff['phone']; ?>', 
                                    '<?php echo $staff['address']; ?>'
                                )">Edit</button>
                                <button class="btn" onclick="confirmDelete(<?php echo $staff['user_id']; ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No staff members found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Staff Popup Form -->
    <div class="popup-form" id="addForm">
        <div class="form-container">
            <h2>Add Staff</h2>
            <form method="POST" action="">
                <input type="text" name="full_name" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="text" name="phone" placeholder="Phone" required>
                <input type="text" name="address" placeholder="Address" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="add_staff">Add Staff</button>
                <button class="close-btn" onclick="closeAddForm()">Close</button>
            </form>
        </div>
    </div>

    <!-- Edit Staff Popup Form -->
    <div class="popup-form" id="editForm">
        <div class="form-container">
            <h2>Edit Staff</h2>
            <form method="POST" action="">
                <input type="hidden" name="user_id" id="edit_user_id">
                <input type="text" name="full_name" id="edit_full_name" placeholder="Full Name" required>
                <input type="email" name="email" id="edit_email" placeholder="Email" required>
                <input type="text" name="phone" id="edit_phone" placeholder="Phone" required>
                <input type="text" name="address" id="edit_address" placeholder="Address" required>
                <button type="submit" name="edit_staff">Save Changes</button>
                <button class="close-btn" onclick="closeEditForm()">Close</button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <script>
        // Add Form Functions
        function openAddForm() {
            document.getElementById('addForm').style.display = 'flex';
        }
        function closeAddForm() {
            document.getElementById('addForm').style.display = 'none';
        }

        // Edit Form Functions
        function openEditForm(user_id, full_name, email, phone, address) {
            document.getElementById('edit_user_id').value = user_id;
            document.getElementById('edit_full_name').value = full_name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_address').value = address;
            document.getElementById('editForm').style.display = 'flex';
        }
        function closeEditForm() {
            document.getElementById('editForm').style.display = 'none';
        }

        // SweetAlert2 for Success Messages
        <?php if (isset($_SESSION['message'])): ?>
            Swal.fire({
                title: '<?php echo $_SESSION['message']['type'] === 'success' ? "Success" : "Error"; ?>',
                text: '<?php echo $_SESSION['message']['text']; ?>',
                icon: '<?php echo $_SESSION['message']['type']; ?>',
                timer: 2000,
                showConfirmButton: false
            });
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        function confirmDelete(user_id) {
        Swal.fire({
            title: 'Are you sure?',
            text: 'You will not be able to recover this staff record!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to the same page with delete_staff_id in the URL
                window.location.href = '?delete_staff_id=' + user_id;
            }
        });
    }
    </script>
</body>
</html>
