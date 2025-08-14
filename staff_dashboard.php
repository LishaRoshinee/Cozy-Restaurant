<?php
session_start();

// Protect this page - only for logged-in staff
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'staff') {
    header("Location: login.php?type=staff");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch tables for selection (for waiter placing new order)
$tables = [];
if ($_SESSION['role'] == 'waiter') { // Only fetch if waiter needs to place an order
    $table_result = $conn->query("SELECT table_id, table_number FROM tables ORDER BY table_number ASC");
    if ($table_result) {
        while($row = $table_result->fetch_assoc()) {
            $tables[] = $row;
        }
        if($table_result) $table_result->close();
    }
}

$staff_name = $_SESSION['full_name'];
$staff_role = $_SESSION['role'] ?? 'Staff'; // admin, waiter, kitchen

// Display success message from staff_confirm_table_order.php
$order_placed_message = '';
if (isset($_SESSION['staff_order_success'])) {
    $order_placed_message = $_SESSION['staff_order_success'];
    unset($_SESSION['staff_order_success']);
}
if (isset($_GET['order_placed'])) { // Fallback if session message not set but param exists
    $order_placed_message = "Order #" . htmlspecialchars($_GET['order_placed']) . " has been successfully placed and sent to the kitchen!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fdf8f2; /* Warm off-white, parchment-like */
        }

        .top-header-bar {
            background-color: #6D4C41; /* Deep Warm Brown - similar to #795548 */
            color: #fdf8f2; /* Off-white text for contrast */
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .top-header-bar h1 {
            font-family: 'Merriweather', serif;
            font-size: 1.75rem; /* text-2xl */
            font-weight: 700;
        }

        .top-header-bar .user-info p {
            margin-bottom: 0.1rem;
        }
        .top-header-bar .user-info .staff-name {
            color: #ffab40; /* Amber accent for name */
        }
        .top-header-bar .user-info .logout-link {
            color: #ffcc80; /* Lighter amber for logout */
            transition: color 0.2s ease;
        }
        .top-header-bar .user-info .logout-link:hover {
            color: #ffffff;
        }

        .dashboard-container {
            max-width: 64rem; /* max-w-6xl */
            margin-left: auto;
            margin-right: auto;
            padding: 2rem; /* p-8 */
        }

        .page-title {
            font-family: 'Merriweather', serif;
            color: #8D6E63; /* Lighter Warm Brown */
            font-size: 2.25rem; /* text-4xl */
            margin-bottom: 2rem; /* mb-8 */
            text-align: center;
            border-bottom: 2px solid #D7CCC8; /* Light brown-gray */
            padding-bottom: 0.75rem;
        }

        .staff-action-card {
            background: white;
            border: 1px solid #E0E0E0; /* Softer border */
            border-radius: 0.75rem; /* rounded-xl */
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: transform 0.25s ease-in-out, box-shadow 0.25s ease-in-out;
        }
        .staff-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .staff-action-card h2 {
            font-family: 'Merriweather', serif;
            color: #6D4C41; /* Deep Warm Brown */
            font-size: 1.375rem; /* Slightly larger */
            font-weight: 700;
            margin-bottom: 0.75rem; /* mb-3 */
        }
        .staff-action-card h2 i {
            color: #A1887F; /* Lighter brown for icons in titles */
            margin-right: 0.625rem;
        }

        .staff-action-card p {
            color: #5f5f5f; /* Darker gray for text */
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .btn-staff {
            background-color: #FF8F00; /* Vibrant Amber/Orange */
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem; /* rounded-lg */
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border: none;
        }
        .btn-staff:hover {
            background-color: #FF6F00; /* Darker Amber/Orange */
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .btn-staff i {
            margin-right: 0.5rem;
        }

        .btn-subtle {
            background-color: #f5f5f5; /* Lighter gray */
            color: #424242; /* Dark gray text */
            border: 1px solid #E0E0E0;
        }
        .btn-subtle:hover {
            background-color: #eeeeee; /* Slightly darker gray */
            border-color: #BDBDBD;
        }

        select {
            padding: 0.625rem 0.75rem;
            border-radius: 0.375rem;
            border: 1px solid #BDBDBD; /* Slightly darker border */
            margin-right: 0.75rem;
            background-color: white;
            color: #424242;
        }
        select:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            border-color: #FF8F00;
            box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3);
        }

        /* Notification Styling */
        .notification-success { /* General success message box */
            background-color: #E8F5E9; /* Light Green */
            border-left: 5px solid #4CAF50; /* Green */
            color: #2E7D32; /* Dark Green Text */
            padding: 1rem; /* p-4 */
            margin-bottom: 1.5rem; /* mb-6 */
            border-radius: 0.375rem; /* rounded-md */
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .notification-error { /* General error message box */
            background-color: #FFEBEE; /* Light Red */
            border-left: 5px solid #F44336; /* Red */
            color: #C62828; /* Dark Red Text */
        }
        .notification-success i, .notification-error i {
            margin-right: 0.75rem; /* mr-3 */
            font-size: 1.25rem; /* text-xl */
        }


        .notification-ready { /* Specific for "Orders Ready" card */
            border-left: 5px solid #FFB300; /* Amber border */
            background-color: #FFF8E1; /* Very light yellow/amber */
        }
        .notification-ready h2 {
            color: #AF6C00; /* Darker Amber/Brown for "Ready" title */
        }
        .ready-order-item {
            background-color: #fff;
            padding: 0.75rem;
            border-radius: 0.375rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.07);
            border: 1px solid #eee;
        }
        .ready-order-item a {
            color: #0D47A1; /* Dark Blue for link */
            font-weight: 500;
            font-size: 0.875rem; /* text-xs equivalent */
            background-color: #E3F2FD; /* Light blue background for button */
            padding: 0.25rem 0.75rem;
            border-radius: 9999px; /* rounded-full */
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .ready-order-item a:hover {
            background-color: #BBDEFB; /* Slightly darker blue */
            color: #0D47A1;
            text-decoration: none;
        }
        .ready-order-item .order-id-ready {
             color: #BF360C; /* Deep Orange for Order ID */
        }


        .admin-section-title {
            font-family: 'Merriweather', serif;
            color: #5D4037; /* Dark Brown */
            border-bottom: 3px solid #A1887F; /* Lighter brown underline */
            padding-bottom: 0.75rem;
            margin-top: 2.5rem; /* my-8 equivalent for top */
            margin-bottom: 1.5rem; /* mb-6 */
            font-size: 1.875rem; /* text-3xl */
            font-weight: 700;
        }

        .back-link-footer {
            margin-top: 2.5rem; /* mt-10 */
            text-align: center;
            font-size: 0.875rem; /* text-sm */
        }
        .back-link-footer a {
            color: #757575; /* Medium gray */
            transition: color 0.2s ease;
        }
        .back-link-footer a:hover {
            color: #FF8F00; /* Amber */
            text-decoration: underline;
        }
    </style>
</head>
<body class="min-h-screen">

    <header class="top-header-bar">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row justify-between items-center">
            <h1>Cozy Restaurant Staff Portal</h1>
            <div class="user-info text-right mt-3 sm:mt-0 text-sm">
                <p>Welcome, <strong class="staff-name"><?= htmlspecialchars($staff_name) ?></strong></p>
                <p class="text-xs opacity-80">(<?= htmlspecialchars(ucfirst($staff_role)) ?>)</p>
                <a href="logout.php" class="logout-link text-xs">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </a>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        <h2 class="page-title">Dashboard Overview</h2>

        <?php if ($order_placed_message): ?>
            <div class="notification-success" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle"></i>
                    <p class="font-medium"><?= htmlspecialchars($order_placed_message) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="notification-error notification-success" role="alert"> {/* Re-using success structure for consistency, error class handles color */}
                 <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p class="font-medium"><?= htmlspecialchars($_SESSION['error_message']) ?></p>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>


        <div class="space-y-8"> 
            <!-- Common Actions or Role Specific -->
            <?php if ($staff_role == 'waiter'): ?>
                <div class="staff-action-card p-6">
                    <h2><i class="fas fa-plus-circle"></i>Place New Order for Table</h2>
                    <p class="mb-4 text-sm">Select a table to start placing an order for a customer.</p>
                    <form id="tableOrderForm" method="GET" action="menu.php" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <select name="table_id" id="table_id_select" required class="flex-grow">
                            <option value="">-- Select Table --</option>
                            <?php foreach ($tables as $table): ?>
                                <option value="<?= $table['table_id'] ?>"><?= htmlspecialchars($table['table_number']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-staff w-full sm:w-auto"><i class="fas fa-utensils"></i>Go to Menu</button>
                    </form>
                    <p class="mt-3 text-xs text-gray-500">Alternatively, scan the QR code on the customer's table.</p>
                </div>
            <?php endif; ?>

            <?php if ($staff_role == 'waiter' || $staff_role == 'admin'): ?>
                <div class="staff-action-card notification-ready p-6">
                    <h2><i class="fas fa-bell"></i>Orders Ready for Serving</h2>
                    <?php
                    $ready_orders_sql = "SELECT o.order_id, o.table_id, t.table_number, o.order_time, o.fullname, o.order_type
                                         FROM orders o
                                         LEFT JOIN tables t ON o.table_id = t.table_id
                                         WHERE o.order_status = 'Ready'
                                         ORDER BY o.order_time ASC";
                    $ready_orders_result = $conn->query($ready_orders_sql);
                    if ($ready_orders_result && $ready_orders_result->num_rows > 0):
                    ?>
                        <p class="mb-3 text-sm">The following orders are ready to be served:</p>
                        <ul class="list-none pl-0 mb-3 space-y-3"> 
                            <?php while ($row = $ready_orders_result->fetch_assoc()): ?>
                                <li class="ready-order-item flex justify-between items-center">
                                    <div>
                                        <i class="fas fa-receipt text-green-600 mr-2"></i>
                                        Order #<strong class="order-id-ready"><?= $row['order_id'] ?></strong>
                                        <?php if ($row['table_number']): ?>
                                            (Table: <span class="font-medium"><?= htmlspecialchars($row['table_number']) ?></span>)
                                        <?php elseif ($row['order_type'] == 'online'): ?>
                                            (Online: <span class="font-medium"><?= htmlspecialchars($row['fullname']) ?></span>)
                                        <?php else: ?>
                                            (Walk-in: <span class="font-medium"><?= htmlspecialchars($row['fullname']) ?></span>)
                                        <?php endif; ?>
                                    </div>
                                    <a href="admin_orders.php?search_order_id=<?= $row['order_id'] ?>#order-row-<?= $row['order_id'] ?>">
                                        View & Serve <i class="fas fa-arrow-right ml-1 text-xs"></i>
                                    </a>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-sm"><i class="fas fa-info-circle mr-2 text-blue-500"></i>No orders are currently marked as 'Ready'.</p>
                    <?php endif;
                    if($ready_orders_result) $ready_orders_result->close();
                    ?>
                    <p class="mt-4 text-xs text-gray-500">Check <a href="admin_orders.php?status=Ready" class="text-blue-700 hover:underline font-medium">All Ready Orders page</a> for more details.</p>
                </div>
            <?php endif; ?>


            <?php if ($staff_role == 'kitchen'): ?>
                 <div class="staff-action-card p-6">
                    <h2><i class="fas fa-blender-phone"></i>Kitchen Operations</h2>
                    <p class="mb-4 text-sm">View and manage orders that need preparation.</p>
                    <a href="kitchen_view.php" class="btn-staff"><i class="fas fa-door-open"></i>Go to Kitchen View</a>
                </div>
            <?php endif; ?>

            <div class="staff-action-card p-6">
                <h2><i class="fas fa-tasks"></i>Manage Orders</h2>
                <p class="mb-4 text-sm">
                    <?php
                    if ($staff_role == 'admin') echo "View and update status of all existing orders, including payments.";
                    elseif ($staff_role == 'waiter') echo "View and update the status of existing orders (e.g., mark as completed/cancelled).";
                    elseif ($staff_role == 'kitchen') echo "View current order statuses (read-only from here).";
                    ?>
                </p>
                <a href="admin_orders.php" class="btn-staff"><i class="fas fa-list-alt"></i>View All Orders</a>
            </div>

            <!-- ADMIN SPECIFIC FUNCTIONS -->
            <?php if ($staff_role == 'admin'): ?>
                <h3 class="admin-section-title">Administrator Controls</h3>
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="staff-action-card p-6">
                        <h2><i class="fas fa-users-cog"></i>Staff Management</h2>
                        <p class="mb-4 text-sm">Add, edit, and manage staff accounts and roles.</p>
                        <a href="admin_manage_staff.php" class="btn-staff btn-subtle w-full"><i class="fas fa-user-edit"></i>Manage Staff</a>
                    </div>
                    <div class="staff-action-card p-6">
                        <h2><i class="fas fa-utensils"></i>Menu Management</h2>
                        <p class="mb-4 text-sm">Update menu items, prices, categories, and availability.</p>
                        <a href="admin_manage_menu.php" class="btn-staff btn-subtle w-full"><i class="fas fa-clipboard-list"></i>Manage Menu</a>
                    </div>
                    <div class="staff-action-card p-6">
                        <h2><i class="fas fa-chair"></i>Table Management</h2>
                        <p class="mb-4 text-sm">Manage restaurant tables and their QR codes.</p>
                        <a href="admin_manage_tables.php" class="btn-staff btn-subtle w-full"><i class="fas fa-qrcode"></i>Manage Tables</a>
                    </div>
                    <div class="staff-action-card p-6">
                        <h2><i class="fas fa-chart-line"></i>Reporting</h2>
                        <p class="mb-4 text-sm">View sales reports, popular items, and other analytics.</p>
                        <a href="admin_reports.php" class="btn-staff btn-subtle w-full"><i class="fas fa-file-invoice-dollar"></i>View Reports</a>
                    </div>
                     <div class="staff-action-card p-6">
                        <h2><i class="fas fa-users"></i>Customer Overview</h2>
                        <p class="mb-4 text-sm">View registered customer information and order history.</p>
                        <a href="admin_manage_customers.php" class="btn-staff btn-subtle w-full"><i class="fas fa-address-book"></i>View Customers</a>
                    </div>
                </div>
            <?php endif; ?>
            <!-- END ADMIN SPECIFIC FUNCTIONS -->

        </div>

        <div class="back-link-footer">
            <a href="index.php">
                <i class="fas fa-arrow-left mr-1"></i>Back to Main Restaurant Site
            </a>
        </div>
    </div>
    <?php $conn->close(); ?>
</body>
</html>