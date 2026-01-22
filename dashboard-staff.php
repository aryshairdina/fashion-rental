<?php
// Database connection (adjust with your credentials)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Query for Total Rentals
$total_rentals_query = "SELECT COUNT(*) AS total_rentals FROM rental";
$total_rentals_result = $conn->query($total_rentals_query);
$total_rentals = $total_rentals_result->fetch_assoc()['total_rentals'];

// Query for Total Revenue by Month
$total_revenue_by_month_query = "
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total_amount) AS total_revenue
    FROM rental
    WHERE rental_status = 'Complete'
    GROUP BY month
    ORDER BY month ASC";
$total_revenue_by_month_result = $conn->query($total_revenue_by_month_query);
$revenue_data = [];
while ($row = $total_revenue_by_month_result->fetch_assoc()) {
    $revenue_data[] = [
        'month' => $row['month'],
        'total_revenue' => $row['total_revenue']
    ];
}

// Query for Rental Status Overview
$rental_status_query = "SELECT rental_status, COUNT(*) AS count FROM rental GROUP BY rental_status";
$rental_status_result = $conn->query($rental_status_query);
$rental_status_data = [];
while ($row = $rental_status_result->fetch_assoc()) {
    $rental_status_data[$row['rental_status']] = $row['count'];
}

// Query for Payment Status
$payment_status_query = "SELECT payment_status, COUNT(*) AS count FROM payment GROUP BY payment_status";
$payment_status_result = $conn->query($payment_status_query);
$payment_status_data = [];
while ($row = $payment_status_result->fetch_assoc()) {
    $payment_status_data[$row['payment_status']] = $row['count'];
}

// Query for Delivery Status 
$delivery_status_query = "SELECT delivery_status, COUNT(*) AS count FROM delivery GROUP BY delivery_status";
$delivery_status_result = $conn->query($delivery_status_query);
$delivery_status_data = [];
while ($row = $delivery_status_result->fetch_assoc()) {
    $delivery_status_data[$row['delivery_status']] = $row['count'];
}

// Query for Active Users by Type
$active_users_query = "SELECT user_type, COUNT(*) AS active_users FROM user_account WHERE user_type IN ('customer', 'staff') GROUP BY user_type";
$active_users_result = $conn->query($active_users_query);
$active_users_data = [];
while ($row = $active_users_result->fetch_assoc()) {
    $active_users_data[$row['user_type']] = $row['active_users'];
}

// Query for New Users in the Last 30 Days
$new_users_query = "SELECT COUNT(*) AS new_users FROM user_account WHERE created_at >= CURDATE() - INTERVAL 30 DAY";
$new_users_result = $conn->query($new_users_query);
$new_users = $new_users_result->fetch_assoc()['new_users'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <link rel="stylesheet" href="dashboard-staff.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-statistics {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 columns */
            gap: 20px; /* Add space between the cards */
            padding: 20px;
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .stat-card h3 {
            margin-bottom: 15px;
        }
        .stat-card canvas {
            max-width: 90%;  /* Reduce the width */
            height: 200px;   /* Reduce the height */
            margin: 0 auto;  /* Center the canvas */
        }

        /* Make layout responsive for smaller screens */
        @media (max-width: 1024px) {
            .stat-card canvas {
                max-width: 100%;  /* Ensure canvas fits inside the container */
                height: 180px;    /* Adjust height for medium screens */
            }
        }

        @media (max-width: 768px) {
            .stat-card canvas {
                max-width: 100%;
                height: 150px;    /* Adjust height for small screens */
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="menu-icon" onclick="toggleSidebar()">
            <img src="images/menu-icon.png" alt="Menu Icon">
        </div>
        <div class="logo">Rentique</div>
        <div class="signout">
            <a href="index.php" title="Sign Out">
                <img src="images/signout-icon.png" alt="Sign Out">
            </a>
        </div>
    </header>

    <script>
    // Function to toggle the sidebar visibility
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }
    </script>

    <aside class="sidebar" id="sidebar" onclick="toggleSidebar()">
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="manage-rental.php">List Rentals</a></li>
            <li><a href="manage-sell.php">Manage Selling Requests</a></li>
            <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
            <li><a href="manage-staff.php">Manage Staff</a></li>
            <li><a href="report-staff.php">Reports</a></li>
        </ul>
    </aside>

    <main class="content">
        <h1>Welcome to Rentique Staff Dashboard</h1>

        <section class="dashboard-statistics">
            <!-- Total Rentals -->
            <div class="stat-card">
                <h3>Total Rentals</h3>
                <canvas id="rentalsChart"></canvas>
            </div>

            <!-- Total Revenue by Month -->
            <div class="stat-card">
                <h3>Total Revenue by Month</h3>
                <canvas id="revenueChart"></canvas>
            </div>

            <!-- Rental Status Overview -->
            <div class="stat-card">
                <h3>Rental Status Overview</h3>
                <canvas id="rentalStatusChart"></canvas>
            </div>

            <!-- Payment Status -->
            <div class="stat-card">
                <h3>Payment Status</h3>
                <canvas id="paymentStatusChart"></canvas>
            </div>

            <!-- Delivery Status -->
            <div class="stat-card">
                <h3>Delivery Status</h3>
                <canvas id="deliveryStatusChart"></canvas>
            </div>

            <!-- Active Users -->
            <div class="stat-card">
                <h3>Active Users</h3>
                <canvas id="activeUsersChart"></canvas>
            </div>

            <!-- New Users -->
            <div class="stat-card">
                <h3>New Users</h3>
                <canvas id="newUsersChart"></canvas>
            </div>
        </section>
    </main>

    <script>
        // Total Rentals Chart (Bar Chart)
        const rentalsChart = document.getElementById('rentalsChart').getContext('2d');
        new Chart(rentalsChart, {
            type: 'bar',
            data: {
                labels: ['Total Rentals'],
                datasets: [{
                    label: 'Total Rentals',
                    data: [<?php echo $total_rentals; ?>],
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Total Revenue by Month (Line Chart)
        const revenueChart = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueChart, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($revenue_data, 'month')); ?>,
                datasets: [{
                    label: 'Total Revenue by Month',
                    data: <?php echo json_encode(array_column($revenue_data, 'total_revenue')); ?>,
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    fill: false
                }]
            }
        });

        // Rental Status Overview (Pie Chart)
        const rentalStatusChart = document.getElementById('rentalStatusChart').getContext('2d');
        new Chart(rentalStatusChart, {
            type: 'pie',
            data: {
                labels: ['Complete', 'Rental'],
                datasets: [{
                    data: [
                        <?php echo isset($rental_status_data['Complete']) ? $rental_status_data['Complete'] : 0; ?>,
                        <?php echo isset($rental_status_data['Rental']) ? $rental_status_data['Rental'] : 0; ?>
                    ],
                    backgroundColor: ['#36A2EB', '#FF6384']
                }]
            }
        });

        // Payment Status Chart (Doughnut Chart)
        const paymentStatusChart = document.getElementById('paymentStatusChart').getContext('2d');
        new Chart(paymentStatusChart, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending'],
                datasets: [{
                    data: [
                        <?php echo isset($payment_status_data['Paid']) ? $payment_status_data['Paid'] : 0; ?>,
                        <?php echo isset($payment_status_data['Pending']) ? $payment_status_data['Pending'] : 0; ?>
                    ],
                    backgroundColor: ['#4BC0C0', '#FFCD56']
                }]
            }
        });

        // Delivery Status Chart (Bar Chart)
        const deliveryStatusChart = document.getElementById('deliveryStatusChart').getContext('2d');
        new Chart(deliveryStatusChart, {
            type: 'bar',
            data: {
                labels: ['Delivered', 'Returning', 'Ready for Delivery', 'Prepare Delivery'],
                datasets: [{
                    label: 'Delivery Status',
                    data: [
                        <?php echo isset($delivery_status_data['Delivered']) ? $delivery_status_data['Delivered'] : 0; ?>,
                        <?php echo isset($delivery_status_data['Returning']) ? $delivery_status_data['Returning'] : 0; ?>,
                        <?php echo isset($delivery_status_data['Ready for Delivery']) ? $delivery_status_data['Ready for Delivery'] : 0; ?>,
                        <?php echo isset($delivery_status_data['Prepare Delivery']) ? $delivery_status_data['Prepare Delivery'] : 0; ?>
                    ],
                    backgroundColor: 'rgba(153, 102, 255, 0.2)',
                    borderColor: 'rgba(153, 102, 255, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Active Users Chart (Bar Chart)
        const activeUsersChart = document.getElementById('activeUsersChart').getContext('2d');
        new Chart(activeUsersChart, {
            type: 'bar',
            data: {
                labels: ['Active Customers', 'Active Staff'],
                datasets: [{
                    label: 'Active Users',
                    data: [
                        <?php echo isset($active_users_data['customer']) ? $active_users_data['customer'] : 0; ?>,
                        <?php echo isset($active_users_data['staff']) ? $active_users_data['staff'] : 0; ?>
                    ],
                    backgroundColor: ['#36A2EB', '#FF5733'],
                    borderColor: ['#36A2EB', '#FF5733'],
                    borderWidth: 1
                }]
            }
        });

        // New Users Chart (Bar Chart)
        const newUsersChart = document.getElementById('newUsersChart').getContext('2d');
        new Chart(newUsersChart, {
            type: 'bar',
            data: {
                labels: ['New Users'],
                datasets: [{
                    label: 'New Users in Last 30 Days',
                    data: [<?php echo $new_users; ?>],
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }]
            }
        });
    </script>
</body>
</html>
