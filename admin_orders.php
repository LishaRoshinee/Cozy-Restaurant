<?php
session_start();

// Protect this page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'staff') {
    header("Location: login.php?type=staff");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("Database connection error. Please try again later.");
}

$staff_name = $_SESSION['full_name'];
$staff_role = $_SESSION['role'] ?? 'Staff'; // 'admin', 'waiter', 'kitchen'
$message = '';
$error_message = '';
if (isset($_SESSION['admin_order_message'])) {
    $message = $_SESSION['admin_order_message'];
    unset($_SESSION['admin_order_message']);
}
if (isset($_SESSION['admin_order_error'])) {
    $error_message = $_SESSION['admin_order_error'];
    unset($_SESSION['admin_order_error']);
}

// Permissions based on role
$can_update_order_status_permission = ($staff_role == 'admin' || $staff_role == 'waiter' || $staff_role == 'kitchen');
$can_manage_payment_permission = ($staff_role == 'admin' || $staff_role == 'waiter'); // Waiters can now manage payments
$can_perform_any_action_on_order = $can_update_order_status_permission || $can_manage_payment_permission;


// --- Handle Order Status Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status_action'])) {
    if ($can_update_order_status_permission) {
        $order_id_to_update = (int)$_POST['order_id'];
        $new_order_status = $_POST['new_order_status'];
        $valid_overall_statuses = ['Pending', 'In Progress', 'Ready', 'Completed', 'Cancelled'];

        if (in_array($new_order_status, $valid_overall_statuses)) {
            $check_stmt = $conn->prepare("SELECT order_status FROM orders WHERE order_id = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("i", $order_id_to_update);
                $check_stmt->execute();
                $current_status_result = $check_stmt->get_result();

                if ($current_status_row = $current_status_result->fetch_assoc()) {
                    $current_db_order_status = $current_status_row['order_status'];
                    $can_transition = false;

                    if ($new_order_status == $current_db_order_status) {
                        $_SESSION['admin_order_message'] = "Order #{$order_id_to_update} status remains {$current_db_order_status}. No change made.";
                    } else {
                        // Role-specific transition logic
                        if ($staff_role == 'admin') {
                            $can_transition = true;
                        } elseif ($staff_role == 'waiter') {
                            if (($current_db_order_status == 'Pending' || $current_db_order_status == 'In Progress' || $current_db_order_status == 'Ready') && $new_order_status == 'Cancelled') {
                                $can_transition = true;
                            } elseif ($current_db_order_status == 'Ready' && $new_order_status == 'Completed') {
                                $can_transition = true;
                            } else {
                                $_SESSION['admin_order_error'] = "Waiter: Invalid status transition from {$current_db_order_status} to {$new_order_status}.";
                            }
                        } elseif ($staff_role == 'kitchen') {
                            if ($current_db_order_status == 'Pending' && $new_order_status == 'In Progress') {
                                $can_transition = true;
                            } elseif ($current_db_order_status == 'In Progress' && $new_order_status == 'Ready') {
                                $can_transition = true;
                            } else {
                                $_SESSION['admin_order_error'] = "Kitchen: Invalid status transition from {$current_db_order_status} to {$new_order_status}.";
                            }
                        }
                    }

                    if ($can_transition) {
                        $update_stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                        if ($update_stmt) {
                            $update_stmt->bind_param("si", $new_order_status, $order_id_to_update);
                            if ($update_stmt->execute()) {
                                $_SESSION['admin_order_message'] = "Order #{$order_id_to_update} status updated to {$new_order_status}.";
                            } else { $_SESSION['admin_order_error'] = "Error updating order status: " . $update_stmt->error; }
                            $update_stmt->close();
                        } else { $_SESSION['admin_order_error'] = "Error preparing order status update: " . $conn->error; }
                    } elseif (empty($_SESSION['admin_order_error']) && empty($_SESSION['admin_order_message']) && $new_order_status != $current_db_order_status) {
                        $_SESSION['admin_order_error'] = "Status update for Order #{$order_id_to_update} to {$new_order_status} not permitted or no change needed.";
                    }
                } else { $_SESSION['admin_order_error'] = "Order #{$order_id_to_update} not found for status check."; }
                $check_stmt->close();
            } else { $_SESSION['admin_order_error'] = "Error preparing status check: " . $conn->error; }
        } else { $_SESSION['admin_order_error'] = "Invalid order status selected."; }
    } else { $_SESSION['admin_order_error'] = "You are not authorized to update order statuses."; }
    header("Location: admin_orders.php?" . http_build_query($_GET) . "#order-row-" . $order_id_to_update);
    exit();
}

// --- Handle Payment Status Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment_status_action'])) {
    if ($can_manage_payment_permission) {
        $order_id_to_update = (int)$_POST['order_id'];
        $new_payment_status = $_POST['new_payment_status'];
        $new_payment_method = $_POST['new_payment_method'] ?? null;
        $valid_payment_statuses = ['Pending', 'Paid', 'Unpaid', 'Failed', 'Refunded'];

        if (in_array($new_payment_status, $valid_payment_statuses)) {
            $check_stmt = $conn->prepare("SELECT payment_status, payment_method FROM orders WHERE order_id = ?");
             if ($check_stmt) {
                $check_stmt->bind_param("i", $order_id_to_update);
                $check_stmt->execute();
                $current_payment_data_result = $check_stmt->get_result();
                if ($current_payment_data = $current_payment_data_result->fetch_assoc()) {
                    if ($current_payment_data['payment_method'] == 'Credit Card Online' && $current_payment_data['payment_status'] == 'Paid' && $new_payment_status != 'Paid' && $new_payment_status != 'Refunded') {
                        $_SESSION['admin_order_error'] = "Online card payments marked 'Paid' can generally only be changed to 'Refunded'. Contact admin for other issues.";
                    } else {
                        $sql_payment_update = "UPDATE orders SET payment_status = ?";
                        $types_payment_update = "s";
                        $params_payment_update = [$new_payment_status];

                        if ($new_payment_method && !empty(trim($new_payment_method))) {
                            $sql_payment_update .= ", payment_method = ?";
                            $types_payment_update .= "s";
                            $params_payment_update[] = trim($new_payment_method);
                        }
                        $sql_payment_update .= " WHERE order_id = ?";
                        $types_payment_update .= "i";
                        $params_payment_update[] = $order_id_to_update;

                        $update_stmt = $conn->prepare($sql_payment_update);
                        if ($update_stmt) {
                            $update_stmt->bind_param($types_payment_update, ...$params_payment_update);
                            if ($update_stmt->execute()) {
                                $_SESSION['admin_order_message'] = "Order #{$order_id_to_update} payment status updated to {$new_payment_status}.";
                                if ($new_payment_method && !empty(trim($new_payment_method))) $_SESSION['admin_order_message'] .= " Method: {$new_payment_method}.";
                            } else { $_SESSION['admin_order_error'] = "Error updating payment status: " . $update_stmt->error; }
                            $update_stmt->close();
                        } else { $_SESSION['admin_order_error'] = "Error preparing payment status update: " . $conn->error; }
                    }
                } else { $_SESSION['admin_order_error'] = "Order #{$order_id_to_update} not found for payment check."; }
                $check_stmt->close();
            } else { $_SESSION['admin_order_error'] = "Error preparing payment check: " . $conn->error; }
        } else { $_SESSION['admin_order_error'] = "Invalid payment status selected."; }
    } else { $_SESSION['admin_order_error'] = "You are not authorized to update payment statuses."; }
    header("Location: admin_orders.php?" . http_build_query($_GET) . "#order-row-" . $order_id_to_update);
    exit();
}


// --- Fetching orders with filters ---
$filter_status = $_GET['status'] ?? 'all';
$filter_type = $_GET['type'] ?? 'all';
$search_order_id = isset($_GET['search_order_id']) ? trim($_GET['search_order_id']) : '';
$customer_id_filter = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null;


$sql = "SELECT o.order_id, o.fullname, o.order_type, o.table_id, t.table_number,
               o.payment_method, o.payment_status, o.order_status, o.total_price,
               o.order_time, u_cust.full_name as customer_name_registered, s_assist.name as staff_assisted_name
        FROM orders o
        LEFT JOIN users u_cust ON o.user_id = u_cust.user_id AND o.staff_id_assisted IS NULL
        LEFT JOIN staff s_assist ON o.staff_id_assisted = s_assist.staff_id
        LEFT JOIN tables t ON o.table_id = t.table_id
        WHERE 1=1";
$params = [];
$types = "";
if ($filter_status !== 'all') { $sql .= " AND o.order_status = ?"; $params[] = $filter_status; $types .= "s"; }
if ($filter_type !== 'all') { $sql .= " AND o.order_type = ?"; $params[] = $filter_type; $types .= "s"; }
if (!empty($search_order_id) && is_numeric($search_order_id)) { $sql .= " AND o.order_id = ?"; $params[] = (int)$search_order_id; $types .= "i"; }
if ($customer_id_filter !== null) { $sql .= " AND o.user_id = ? AND o.staff_id_assisted IS NULL"; $params[] = $customer_id_filter; $types .= "i"; }


$sql .= " ORDER BY o.order_time DESC LIMIT 100";

$stmtOrders = $conn->prepare($sql);
if (!$stmtOrders) {
    error_log("Prepare failed (fetch orders): " . $conn->error);
    die("Error fetching orders. Please try again.");
}
if (!empty($params)) { $stmtOrders->bind_param($types, ...$params); }
$stmtOrders->execute();
$resultOrders = $stmtOrders->get_result();
$orders_data = [];
if ($resultOrders) {
    while ($orderRow = $resultOrders->fetch_assoc()) {
        $currentOrderId = $orderRow['order_id'];
        $orderItems = [];
        $stmtItems = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price FROM order_items oi JOIN menu_items mi ON oi.item_id = mi.item_id WHERE oi.order_id = ?");
        if ($stmtItems) {
            $stmtItems->bind_param("i", $currentOrderId); $stmtItems->execute();
            $itemsResult = $stmtItems->get_result();
            while ($itemRow = $itemsResult->fetch_assoc()) { $orderItems[] = $itemRow; }
            $stmtItems->close();
        }
        $orderRow['items'] = $orderItems;
        $orders_data[] = $orderRow;
    }
} else {
    error_log("Error fetching orders result: " . $stmtOrders->error);
}
$stmtOrders->close();

$order_statuses_options_all = ['Pending', 'In Progress', 'Ready', 'Completed', 'Cancelled']; // For filter
$payment_statuses_options = ['Pending', 'Paid', 'Unpaid', 'Failed', 'Refunded'];
$walkin_payment_methods_options = [
    'Cash at Counter', 'Card at Counter', 'Cash (to Waiter)', 'Card (to Waiter)',
    'QR Pay (eWallet)', 'Pending Table Payment'
];
$online_payment_methods_options = ['Credit Card Online', 'Online Banking FPX'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage All Orders - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Roboto', sans-serif; background-color: #fdf8f2; }
        .top-header-bar { background-color: #6D4C41; color: #fdf8f2; padding: 1rem 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .top-header-bar h1 { font-family: 'Merriweather', serif; font-size: 1.75rem; font-weight: 700; }
        .top-header-bar .user-info p { margin-bottom: 0.1rem; }
        .top-header-bar .user-info .staff-name { color: #ffab40; }
        .top-header-bar .user-info .logout-link { color: #ffcc80; transition: color 0.2s ease; }
        .top-header-bar .user-info .logout-link:hover { color: #ffffff; }

        .admin-container { max-width: 80rem; /* max-w-7xl equivalent, wider for table */ margin: 2rem auto; padding: 2rem; }
        .page-section-header { display: flex; flex-direction: column; sm:flex-direction: row; justify-content: space-between; align-items: flex-start; sm:align-items: center; margin-bottom: 1.5rem; }
        .page-title-main { font-family: 'Merriweather', serif; color: #8D6E63; font-size: 2rem; margin-bottom: 0.25rem; }
        .page-subtitle-main { font-size: 0.95rem; color: #757575; }
        .btn-link-header { background-color: #FF8F00; color: white; padding: 0.625rem 1.25rem; border-radius: 0.5rem; text-decoration: none; display: inline-flex; align-items: center; font-weight: 500; transition: background-color 0.2s ease, transform 0.15s ease; margin-top: 0.5rem; sm:margin-top: 0; }
        .btn-link-header:hover { background-color: #FF6F00; transform: translateY(-1px); }
        .btn-link-header i { margin-right: 0.5rem; }

        .form-section, .table-section { background-color: white; padding: 1.5rem 2rem; border-radius: 0.75rem; box-shadow: 0 6px 18px rgba(0,0,0,0.07); margin-bottom: 2rem; }
        .section-title { font-family: 'Merriweather', serif; color: #6D4C41; font-size: 1.375rem; font-weight: 700; margin-bottom: 1.25rem; border-bottom: 1px solid #E0E0E0; padding-bottom: 0.625rem; }
        
        .filter-form select, .filter-form input[type="text"] { padding: 0.5rem 0.75rem; border-radius: 0.375rem; border: 1px solid #BDBDBD; background-color: #fff; color: #424242; font-size:0.9rem; margin-right: 0.75rem; margin-bottom: 0.75rem; }
        .filter-form select:focus, .filter-form input[type="text"]:focus { outline: 2px solid transparent; outline-offset: 2px; border-color: #FF8F00; box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3); }
        .filter-form button, .filter-form a.button-style { display: inline-flex; align-items: center; padding: 0.5rem 1rem; border-radius: 0.375rem; font-weight: 500; text-decoration: none; transition: all 0.2s ease; border: none; cursor: pointer; margin-bottom: 0.75rem; }
        .filter-form button { background-color: #FF8F00; color: white; }
        .filter-form button:hover { background-color: #FF6F00; }
        .filter-form a.button-style { background-color: #E0E0E0; color: #424242; }
        .filter-form a.button-style:hover { background-color: #BDBDBD; }
        .filter-form i { margin-right: 0.375rem; }

        .table-wrapper { overflow-x: auto; }
        table { min-width: 100%; }
        th { background-color: #F5F5F5; padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; color: #757575; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 2px solid #E0E0E0;}
        td { padding: 0.75rem 1rem; font-size: 0.875rem; color: #424242; border-bottom: 1px solid #EEEEEE; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #FAFAFA; }
        tbody tr:hover { background-color: #FFF8E1; } /* Light amber hover */
        
        .status-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 500; line-height: 1; display: inline-block; text-transform: capitalize; white-space: nowrap; }
        .order-status-Pending { background-color: #FEF3C7; color: #92400E; } /* Amber */
        .order-status-InProgress, .order-status-In_Progress { background-color: #DBEAFE; color: #1E40AF; } /* Blue */
        .order-status-Ready { background-color: #D1FAE5; color: #065F46; } /* Green */
        .order-status-Completed { background-color: #E5E7EB; color: #374151; } /* Gray */
        .order-status-Cancelled { background-color: #FEE2E2; color: #991B1B; } /* Red */

        .payment-status-Pending { background-color: #FEF9C3; color: #713F12; } /* Lighter Yellow */
        .payment-status-Paid { background-color: #DCFCE7; color: #166534; } /* Lighter Green */
        .payment-status-Unpaid { background-color: #FFE4E6; color: #9F1239; } /* Lighter Red */
        .payment-status-Failed { background-color: #FDE2E2; color: #8E1111; } /* Darker Red */
        .payment-status-Refunded { background-color: #F3F4F6; color: #4B5563; } /* Light Gray */

        .order-details-toggle { cursor: pointer; color: #1D4ED8; text-decoration: underline; font-size:0.8rem; }
        .order-items-container { max-height: 150px; overflow-y: auto; padding: 0.5rem; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.25rem; margin-top:0.5rem;}
        .order-items-list { list-style-type: none; padding-left: 0; font-size: 0.8rem; }
        .order-items-list li { padding: 0.125rem 0; }

        .action-form-container { display: flex; flex-direction: column; gap: 0.5rem; min-width:230px; }
        .action-form-group { display: flex; align-items: center; gap: 0.3rem; }
        .action-select, .action-input { flex-grow:1; padding: 0.375rem 0.5rem; border-radius: 0.25rem; border: 1px solid #ccc; font-size: 0.8rem; }
        .action-button { padding: 0.375rem 0.75rem; border-radius: 0.25rem; color: white; border: none; cursor: pointer; font-size: 0.8rem; transition: background-color 0.2s ease; }
        .action-button:disabled { background-color: #9ca3af; cursor: not-allowed; }
        .status-update-btn { background-color: #10B981; } .status-update-btn:hover:not(:disabled) { background-color: #059669; }
        .payment-update-btn { background-color: #3B82F6; } .payment-update-btn:hover:not(:disabled) { background-color: #2563EB; }
        
        .notification { padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; border-left-width: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .notification-success { background-color: #E8F5E9; border-color: #4CAF50; color: #2E7D32; }
        .notification-error { background-color: #FFEBEE; border-color: #F44336; color: #C62828; }
        .notification i { margin-right: 0.75rem; }

        .highlight-row { animation: highlightAnimation 3s ease-out; }
        @keyframes highlightAnimation {
            0% { background-color: #FFFDE7; } /* Light yellow start */
            50% { background-color: #FFF9C4; } /* Brighter yellow peak */
            100% { background-color: transparent; } /* Fade to original or hover color */
        }
    </style>
</head>
<body>
    <header class="top-header-bar">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center">
            <h1>MyRestaurant Admin</h1>
            <div class="user-info text-right mt-3 sm:mt-0 text-sm">
                <p>Logged in: <strong class="staff-name"><?= htmlspecialchars($staff_name) ?></strong> (<?= htmlspecialchars(ucfirst($staff_role)) ?>)</p>
                <a href="logout.php" class="logout-link text-xs"><i class="fas fa-sign-out-alt mr-1"></i>Logout</a>
            </div>
        </div>
    </header>

    <div class="admin-container">
        <div class="page-section-header">
            <div>
                <h1 class="page-title-main">Order Management</h1>
                <p class="page-subtitle-main">View, track, and update all customer orders.</p>
                 <?php if ($customer_id_filter && !empty($orders_data)): ?>
                    <p class="text-sm text-gray-600 mt-1">Showing orders for customer: <strong><?= htmlspecialchars($orders_data[0]['customer_name_registered'] ?: $orders_data[0]['fullname']) ?></strong>
                       <a href="admin_orders.php" class="text-blue-500 hover:underline ml-2">(Show All Orders)</a>
                    </p>
                <?php endif; ?>
            </div>
            <a href="staff_dashboard.php" class="btn-link-header"><i class="fas fa-arrow-left"></i>Staff Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="notification notification-success" role="alert">
                <p><i class="fas fa-check-circle"></i><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="notification notification-error" role="alert">
                <p><i class="fas fa-exclamation-triangle"></i><?= htmlspecialchars($error_message) ?></p>
            </div>
        <?php endif; ?>

    <div class="form-section">
        <h2 class="section-title"><i class="fas fa-filter mr-2 text-gray-500"></i>Filter Orders</h2>
        <form method="GET" action="admin_orders.php" class="filter-form flex flex-wrap items-end">
            <div>
                <label for="status_filter" class="sr-only">Status:</label>
                <select name="status" id="status_filter">
                    <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <?php foreach ($order_statuses_options_all as $status_option): ?>
                        <option value="<?= $status_option ?>" <?= $filter_status == $status_option ? 'selected' : '' ?>><?= $status_option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="type_filter" class="sr-only">Type:</label>
                <select name="type" id="type_filter">
                    <option value="all" <?= $filter_type == 'all' ? 'selected' : '' ?>>All Types</option>
                    <option value="online" <?= $filter_type == 'online' ? 'selected' : '' ?>>Online</option>
                    <option value="walk-in" <?= $filter_type == 'walk-in' ? 'selected' : '' ?>>Walk-In</option>
                     <option value="dine-in" <?= $filter_type == 'dine-in' ? 'selected' : '' ?>>Dine-In (Table)</option>
                </select>
            </div>
            <div>
                <label for="search_order_id" class="sr-only">Order ID:</label>
                <input type="text" name="search_order_id" id="search_order_id" placeholder="Search Order ID" value="<?= htmlspecialchars($search_order_id) ?>">
            </div>
            <button type="submit"><i class="fas fa-search"></i>Filter</button>
            <a href="admin_orders.php" class="button-style ml-2"><i class="fas fa-undo"></i>Reset</a>
        </form>
    </div>

    <div class="table-section">
        <h2 class="section-title"><i class="fas fa-list-alt mr-2 text-gray-500"></i>Order List</h2>
        <div class="table-wrapper">
            <table class="min-w-full">
                <thead>
                    <tr>
                        <th>ID</th><th>Customer/Details</th><th>Type</th><th>Table</th>
                        <th>Total (RM)</th><th>Payment</th><th>Order Status</th>
                        <th>Time</th><th>Items</th>
                        <?php if ($can_perform_any_action_on_order): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders_data)): ?>
                        <?php foreach ($orders_data as $order):
                            $current_order_db_status = $order['order_status'];
                            $is_order_final = ($current_order_db_status == 'Completed' || $current_order_db_status == 'Cancelled');
                            $is_payment_paid = ($order['payment_status'] == 'Paid');

                            // Determine if status update form should be shown
                            $show_status_form_ui = true;
                            if ($is_order_final) {
                                $show_status_form_ui = false; // Generally hide for final states
                                if ($staff_role == 'admin') {
                                     // Admin might be able to revert, but for this simple UI, let's keep it hidden
                                     // To enable admin override: $show_status_form_ui = true; and adjust dropdown logic
                                }
                            }

                            // Determine if payment update form should be shown
                            $show_payment_form_ui = true;
                            if ($is_payment_paid) {
                                // If paid via CC Online, Admin can still see form to change to 'Refunded'
                                if (!($staff_role == 'admin' && $order['payment_method'] == 'Credit Card Online')) {
                                    $show_payment_form_ui = false;
                                }
                            }
                            
                            $show_any_action_ui = ($can_update_order_status_permission && $show_status_form_ui) || ($can_manage_payment_permission && $show_payment_form_ui);


                            $order_status_options_for_this_order = [];
                            if ($staff_role == 'admin') {
                                $order_status_options_for_this_order = $order_statuses_options_all;
                            } elseif ($staff_role == 'waiter') {
                                if ($current_order_db_status == 'Pending' || $current_order_db_status == 'In Progress') $order_status_options_for_this_order = [$current_order_db_status, 'Cancelled'];
                                elseif ($current_order_db_status == 'Ready') $order_status_options_for_this_order = ['Ready', 'Completed', 'Cancelled'];
                                else $order_status_options_for_this_order = [$current_order_db_status];
                            } elseif ($staff_role == 'kitchen') {
                                if ($current_order_db_status == 'Pending') $order_status_options_for_this_order = ['Pending', 'In Progress'];
                                elseif ($current_order_db_status == 'In Progress') $order_status_options_for_this_order = ['In Progress', 'Ready'];
                                else $order_status_options_for_this_order = [$current_order_db_status];
                            } else { $order_status_options_for_this_order = [$current_order_db_status]; }

                            $is_credit_card_online_and_paid = ($order['payment_method'] == 'Credit Card Online' && $order['payment_status'] == 'Paid');
                        ?>
                            <tr id="order-row-<?= $order['order_id'] ?>">
                                <td class="font-medium">#<?= htmlspecialchars($order['order_id']) ?></td>
                                <td>
                                    <?= htmlspecialchars($order['fullname']) ?>
                                    <?php if ($order['customer_name_registered'] && $order['fullname'] !== $order['customer_name_registered']): ?>
                                        <br><span class="text-xs text-gray-500">(Reg: <?= htmlspecialchars($order['customer_name_registered']) ?>)</span>
                                    <?php endif; ?>
                                     <?php if ($order['staff_assisted_name']): ?>
                                        <br><span class="text-xs text-indigo-500">(By: <?= htmlspecialchars($order['staff_assisted_name']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(ucfirst(str_replace('-', ' ', $order['order_type']))) ?></td>
                                <td><?= htmlspecialchars($order['table_number'] ?? 'N/A') ?></td>
                                <td class="text-right font-medium"><?= number_format($order['total_price'], 2) ?></td>
                                <td>
                                    <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?><br>
                                    <span class="status-badge payment-status-<?= str_replace(' ', '', $order['payment_status']) ?>">
                                        <?= htmlspecialchars($order['payment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge order-status-<?= str_replace(' ', '', $order['order_status']) ?>">
                                        <?= htmlspecialchars($order['order_status']) ?>
                                    </span>
                                </td>
                                <td class="text-xs text-gray-600 whitespace-nowrap">
                                    <?= htmlspecialchars(date('d M Y', strtotime($order['order_time']))) ?><br>
                                    <?= htmlspecialchars(date('h:i A', strtotime($order['order_time']))) ?>
                                </td>
                                <td>
                                    <span class="order-details-toggle" onclick="toggleOrderDetails('items-<?= $order['order_id'] ?>')">View (<?= count($order['items']) ?>)</span>
                                    <div id="items-<?= $order['order_id'] ?>" style="display:none;" class="order-items-container">
                                        <ul class="order-items-list">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <li><?= htmlspecialchars($item['item_name']) ?> (x<?= (int)$item['quantity'] ?>) - RM <?= number_format($item['price'] * $item['quantity'], 2) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </td>
                                <?php if ($can_perform_any_action_on_order): ?>
                                <td>
                                    <?php if ($show_any_action_ui): ?>
                                    <div class="action-form-container">
                                        <?php if ($can_update_order_status_permission && $show_status_form_ui):
                                            $disable_status_button = false;
                                            if (count($order_status_options_for_this_order) <= 1 && $order_status_options_for_this_order[0] == $current_order_db_status && !$is_order_final) {
                                                 // If only the current status is an option and it's not a final state, disable button (unless admin on final state - handled by show_status_form_ui for now)
                                                $disable_status_button = true;
                                            }
                                        ?>
                                            <form method="POST" action="admin_orders.php?<?= http_build_query($_GET) ?>#order-row-<?= $order['order_id']?>" class="action-form-group">
                                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                <select name="new_order_status" class="action-select" <?= $disable_status_button ? 'disabled' : '' ?>>
                                                    <?php foreach ($order_status_options_for_this_order as $status_option): ?>
                                                        <option value="<?= $status_option ?>" <?= $current_order_db_status == $status_option ? 'selected' : '' ?>>
                                                            <?= $status_option ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="update_order_status_action" class="action-button status-update-btn" <?= $disable_status_button ? 'disabled' : '' ?>>Set</button>
                                            </form>
                                        <?php endif; // end can_update_order_status_permission && show_status_form_ui ?>

                                        <?php if ($can_manage_payment_permission && $show_payment_form_ui):
                                            $disable_payment_button = false; // Can add more complex logic if needed
                                        ?>
                                            <form method="POST" action="admin_orders.php?<?= http_build_query($_GET) ?>#order-row-<?= $order['order_id']?>" class="action-form-group mt-1">
                                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                <select name="new_payment_status" class="action-select" <?= $disable_payment_button ? 'disabled' : '' ?>>
                                                    <?php foreach ($payment_statuses_options as $p_status_option):
                                                        if ($is_credit_card_online_and_paid && $p_status_option != 'Paid' && $p_status_option != 'Refunded') continue;
                                                    ?>
                                                        <option value="<?= $p_status_option ?>" <?= $order['payment_status'] == $p_status_option ? 'selected' : '' ?>>
                                                            <?= $p_status_option ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php
                                                $allow_method_change_ui = true;
                                                if ($order['payment_method'] == 'Credit Card Online' && $order['payment_status'] == 'Paid') {
                                                    $allow_method_change_ui = false;
                                                }
                                                if ($allow_method_change_ui && ($order['order_type'] == 'walk-in' || $order['order_type'] == 'dine-in')) :
                                                    $payment_methods_for_order = $walkin_payment_methods_options;
                                                ?>
                                                <select name="new_payment_method" class="action-select" title="Optionally update method">
                                                    <option value="">(Keep Method)</option>
                                                    <?php foreach ($payment_methods_for_order as $pm_option): ?>
                                                    <option value="<?= $pm_option ?>" <?= ($order['payment_method'] == $pm_option) ? 'selected' : '' ?>>
                                                        <?= $pm_option ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php elseif($allow_method_change_ui && $order['order_type'] == 'online' && !$is_credit_card_online_and_paid):
                                                      $payment_methods_for_order = $online_payment_methods_options;
                                                ?>
                                                 <select name="new_payment_method" class="action-select" title="Optionally update method">
                                                    <option value="">(Keep Method)</option>
                                                    <?php foreach ($payment_methods_for_order as $pm_option): ?>
                                                    <option value="<?= $pm_option ?>" <?= ($order['payment_method'] == $pm_option) ? 'selected' : '' ?>>
                                                        <?= $pm_option ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php endif; ?>
                                                <button type="submit" name="update_payment_status_action" class="action-button payment-update-btn" <?= $disable_payment_button ? 'disabled' : '' ?>>Set</button>
                                            </form>
                                        <?php endif; // end can_manage_payment_permission && show_payment_form_ui ?>
                                    </div>
                                    <?php elseif(!$show_any_action_ui && $can_perform_any_action_on_order): // Order is fully processed from UI perspective ?>
                                        <span class="text-xs text-gray-500 italic">Order processed.</span>
                                    <?php endif; // end show_any_action_ui ?>
                                </td>
                                <?php endif; // end can_perform_any_action_on_order ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                             <td colspan="<?= $can_perform_any_action_on_order ? '10' : '9' ?>" class="text-center py-6 text-gray-500 italic">
                                No orders found matching your criteria.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<script>
    function toggleOrderDetails(elementId) {
        const detailsDiv = document.getElementById(elementId);
        if (detailsDiv) {
            detailsDiv.style.display = detailsDiv.style.display === 'none' ? 'block' : 'none';
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        if(window.location.hash && window.location.hash.startsWith('#order-row-')) {
            const targetElement = document.querySelector(window.location.hash);
            if(targetElement) {
                targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetElement.classList.add('highlight-row');
                // Remove highlight after animation for subsequent hovers to work naturally
                setTimeout(() => {
                    targetElement.classList.remove('highlight-row');
                }, 3000); // Duration of animation
            }
        }
    });
</script>
<?php $conn->close(); ?>
</body>
</html>