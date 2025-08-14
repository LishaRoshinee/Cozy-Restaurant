<?php
session_start();

// Protect this page - Ensure only staff can access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'staff') {
    header("Location: login.php?type=staff");
    exit();
}

$allowed_roles_for_kitchen_actions = ['admin', 'kitchen']; 
$can_update_kitchen_status = isset($_SESSION['role']) && in_array($_SESSION['role'], $allowed_roles_for_kitchen_actions);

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
$staff_role = $_SESSION['role'] ?? 'Staff';
$message = '';
$error_message = '';

// --- Handle Order Status Update ---
// The button clicked will have name="kitchen_update_status_action" and its value will be the new status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['kitchen_update_status_action'])) {
    if ($can_update_kitchen_status) {
        $order_id_to_update = (int)$_POST['order_id'];
        $new_kitchen_status = $_POST['kitchen_update_status_action']; // Value from the button ('In Progress' or 'Ready')
        
        $valid_kitchen_statuses = ['In Progress', 'Ready'];

        if (in_array($new_kitchen_status, $valid_kitchen_statuses)) {
            $check_stmt = $conn->prepare("SELECT order_status FROM orders WHERE order_id = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("i", $order_id_to_update);
                $check_stmt->execute();
                $current_status_result = $check_stmt->get_result();
                if ($current_status_row = $current_status_result->fetch_assoc()) {
                    $current_db_order_status = $current_status_row['order_status'];

                    $can_proceed_update = false;
                    // Can move to 'In Progress' only if current is 'Pending'
                    if ($new_kitchen_status == 'In Progress' && $current_db_order_status == 'Pending') {
                        $can_proceed_update = true;
                    } 
                    // Can move to 'Ready' only if current is 'In Progress' (with the new UI logic)
                    // The backend check remains a bit broader for robustness, allowing Pending -> Ready if forced
                    elseif ($new_kitchen_status == 'Ready' && ($current_db_order_status == 'Pending' || $current_db_order_status == 'In Progress')) {
                        $can_proceed_update = true;
                    }

                    if ($can_proceed_update) {
                        $update_stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                        if ($update_stmt) {
                            $update_stmt->bind_param("si", $new_kitchen_status, $order_id_to_update);
                            if ($update_stmt->execute()) {
                                $message = "Order #{$order_id_to_update} status updated to {$new_kitchen_status}.";
                            } else { $error_message = "Error updating order status: " . $update_stmt->error; }
                            $update_stmt->close();
                        } else { $error_message = "Error preparing order status update: " . $conn->error; }
                    } elseif ($current_db_order_status == $new_kitchen_status) {
                        $message = "Order #{$order_id_to_update} is already {$new_kitchen_status}.";
                    } else {
                        $error_message = "Invalid status transition for Order #{$order_id_to_update} from {$current_db_order_status} to {$new_kitchen_status}.";
                    }
                } else { $error_message = "Order #{$order_id_to_update} not found."; }
                $check_stmt->close();
            } else { $error_message = "Error preparing status check: " . $conn->error; }
        } else { $error_message = "Invalid order status action."; }
    } else { $error_message = "You are not authorized to update order statuses from the kitchen view."; }
}

// --- Fetching orders for Kitchen (Pending and In Progress) ---
$sql = "SELECT o.order_id, o.fullname, o.order_type, t.table_number,
               o.order_status, o.order_time, o.staff_id_assisted, sa.name as staff_assisted_name
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.table_id
        LEFT JOIN staff sa ON o.staff_id_assisted = sa.staff_id
        WHERE o.order_status IN ('Pending', 'In Progress')
        ORDER BY 
            CASE o.order_status
                WHEN 'Pending' THEN 1
                WHEN 'In Progress' THEN 2
                ELSE 3
            END, 
            o.order_time ASC"; // Show Pending first, then In Progress, then by time

$stmtOrders = $conn->prepare($sql);
if (!$stmtOrders) {
    error_log("Prepare failed (fetch kitchen orders): " . $conn->error);
    die("Error fetching orders for kitchen. Please try again.");
}
$stmtOrders->execute();
$resultOrders = $stmtOrders->get_result();
$kitchen_orders_data = [];
if ($resultOrders) {
    while ($orderRow = $resultOrders->fetch_assoc()) {
        $currentOrderId = $orderRow['order_id'];
        $orderItems = [];
        $stmtItems = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price, mi.description as item_notes 
                                     FROM order_items oi 
                                     JOIN menu_items mi ON oi.item_id = mi.item_id 
                                     WHERE oi.order_id = ?");
        if ($stmtItems) {
            $stmtItems->bind_param("i", $currentOrderId); $stmtItems->execute();
            $itemsResult = $stmtItems->get_result();
            while ($itemRow = $itemsResult->fetch_assoc()) { $orderItems[] = $itemRow; }
            $stmtItems->close();
        }
        $orderRow['items'] = $orderItems;
        $kitchen_orders_data[] = $orderRow;
    }
}
$stmtOrders->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- <meta http-equiv="refresh" content="30"> -->
    <title>Kitchen Order Display - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #e9ecef;
            color: #212529;
        }
        .kitchen-header {
            background-color: #343a40; color: white;
            padding: 1rem 1.5rem; text-align: center;
            position: sticky; top: 0; z-index: 1000;
        }
        .kitchen-header h1 {
            font-family: 'Roboto Condensed', sans-serif; font-size: 2.25rem;
            margin: 0; font-weight: 700; letter-spacing: 1px;
        }
        .staff-info { font-size: 0.9rem; opacity: 0.8; }
        .staff-info a { color: #ffc107; text-decoration: none; }
        .staff-info a:hover { text-decoration: underline; }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); /* Slightly wider cards */
            gap: 1.5rem; padding: 1.5rem;
            max-width: 1800px; margin: 0 auto;
        }
        .order-card {
            background-color: #fff; border: 1px solid #ced4da;
            border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.075);
            display: flex; flex-direction: column; overflow: hidden;
        }
        .order-card.status-Pending { border-left: 6px solid #ffc107; } /* Yellow for Pending */
        .order-card.status-InProgress, .order-card.status-In_Progress { border-left: 6px solid #17a2b8; } /* Info blue for In Progress */

        .card-header {
            background-color: #f8f9fa; padding: 0.75rem 1rem;
            border-bottom: 1px solid #dee2e6;
            display: flex; justify-content: space-between; align-items: center;
        }
        .card-header h2 {
            font-family: 'Roboto Condensed', sans-serif; font-size: 1.25rem;
            font-weight: 700; margin: 0; color: #343a40;
        }
        .card-header .order-status-indicator {
            padding: 0.25rem 0.6rem;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-Pending .order-status-indicator { background-color: #ffc107; color: #343a40; }
        .status-InProgress .order-status-indicator, .status-In_Progress .order-status-indicator { background-color: #17a2b8; color: white; }

        .card-header .order-time { font-size: 0.8rem; color: #6c757d; }
        .order-meta { font-size: 0.9rem; color: #495057; margin-bottom: 0.5rem; }

        .card-body { padding: 1rem; flex-grow: 1; }
        .items-list { list-style: none; padding: 0; margin: 0; }
        .items-list li {
            padding: 0.6rem 0; /* Increased padding */
            border-bottom: 1px dashed #e0e0e0;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 1.05rem; /* Slightly larger item font */
        }
        .items-list li:last-child { border-bottom: none; }
        .item-name { font-weight: 600; color: #000; flex-grow: 1; margin-right: 10px;}
        .item-qty {
            font-weight: 700; color: #dc3545;
            min-width: 40px; text-align: right;
            font-size:1.1rem; /* Emphasize quantity */
        }
        .item-notes-display {
            font-size: 0.85em; color: #555;
            padding-left: 10px; font-style: italic;
            width: 100%; /* Make notes span full width under item */
            padding-top: 0.25rem;
            border-bottom: none !important; /* No dash under notes if it's the last part of an item entry */
        }
        .items-list li.item-entry + .item-notes-display { /* If note follows an item, remove top padding */
             padding-top: 0.1rem;
        }


        .card-footer {
            background-color: #f8f9fa; padding: 0.75rem 1rem;
            border-top: 1px solid #dee2e6; text-align: center; /* Centered buttons */
        }
        .action-button {
            padding: 0.6rem 1.2rem; /* Slightly larger buttons */
            border-radius: 0.25rem; border: none; cursor: pointer;
            font-size: 0.95rem; font-weight: 600;
            transition: background-color 0.2s ease, transform 0.1s ease;
            margin: 0 0.25rem; /* Spacing between buttons if multiple were to appear */
        }
        .action-button:hover { transform: translateY(-1px); }

        .btn-inprogress { background-color: #17a2b8; color: white; }
        .btn-inprogress:hover { background-color: #138496; }
        .btn-ready { background-color: #28a745; color: white; }
        .btn-ready:hover { background-color: #218838; }

        .no-orders {
            text-align: center; font-size: 1.5rem; color: #6c757d;
            padding: 3rem; grid-column: 1 / -1;
        }
        .alert-message {
            padding: 0.75rem 1.25rem; margin: 1rem 1.5rem;
            border: 1px solid transparent; border-radius: 0.25rem; text-align: center;
        }
        .alert-success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .alert-danger { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }

        @media print {
            body { background-color: white; font-size: 12pt; }
            .kitchen-header, .card-footer, .alert-message { display: none; }
            .orders-grid { display: block; }
            .order-card { box-shadow: none; border: 1px solid #333; margin-bottom: 1.5rem; page-break-inside: avoid; }
            .items-list li { font-size: 11pt; }
            .item-qty { color: #000; }
        }
    </style>
</head>
<body>
    <header class="kitchen-header">
        <h1>Kitchen Order Display</h1>
        <div class="staff-info">
            Logged in as: <?= htmlspecialchars($staff_name) ?> (<?= htmlspecialchars(ucfirst($staff_role)) ?>) |
            <a href="staff_dashboard.php">Staff Dashboard</a> |
            <a href="logout.php">Logout</a>
        </div>
    </header>

    <?php if ($message): ?>
        <div class="alert-message alert-success" role="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert-message alert-danger" role="alert"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <main class="orders-grid">
        <?php if (!empty($kitchen_orders_data)): ?>
            <?php foreach ($kitchen_orders_data as $order): ?>
                <div class="order-card status-<?= str_replace(' ', '', $order['order_status']) ?>" id="order-<?= $order['order_id'] ?>">
                    <div class="card-header">
                        <h2>
                            Order #<?= htmlspecialchars($order['order_id']) ?>
                            <?php if ($order['order_type'] == 'walk-in' && $order['table_number']): ?>
                                <span class="text-xs font-semibold uppercase px-2 py-1 rounded-full bg-blue-100 text-blue-700">Table: <?= htmlspecialchars($order['table_number']) ?></span>
                            <?php elseif ($order['order_type'] == 'online'): ?>
                                <span class="text-xs font-semibold uppercase px-2 py-1 rounded-full bg-green-100 text-green-700">Online Order</span>
                            <?php elseif ($order['order_type'] == 'walk-in'): ?>
                                <span class="text-xs font-semibold uppercase px-2 py-1 rounded-full bg-purple-100 text-purple-700">Walk-in</span>
                            <?php endif; ?>
                        </h2>
                        <div>
                           <span class="order-status-indicator mr-2"><?= htmlspecialchars($order['order_status']) ?></span>
                           <span class="order-time"><?= htmlspecialchars(date('h:i A', strtotime($order['order_time']))) ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($order['fullname']) && strpos(strtolower($order['fullname']), 'guest') === false): ?>
                             <p class="order-meta">Customer: <strong><?= htmlspecialchars($order['fullname']) ?></strong></p>
                        <?php endif; ?>
                        <?php if ($order['staff_id_assisted'] && !empty($order['staff_assisted_name'])): ?>
                            <p class="order-meta text-gray-600">Taken by: <?= htmlspecialchars($order['staff_assisted_name']) ?></p>
                        <?php endif; ?>

                        <ul class="items-list">
                            <?php foreach ($order['items'] as $item): ?>
                                <li class="item-entry">
                                    <span class="item-name"><?= htmlspecialchars($item['item_name']) ?></span>
                                    <span class="item-qty">x<?= (int)$item['quantity'] ?></span>
                                </li>
                                <?php if (!empty(trim($item['item_notes'])) && strtolower(trim($item['item_notes'])) !== strtolower(trim($item['item_name'])) ): ?>
                                <li class="item-notes-display">
                                    <small><em>Note: <?= htmlspecialchars(trim($item['item_notes'])) ?></em></small>
                                </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php if ($can_update_kitchen_status): ?>
                    <div class="card-footer">
                        <form method="POST" action="kitchen_view.php#order-<?= $order['order_id'] ?>" style="display: inline;">
                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                            
                            <?php if ($order['order_status'] == 'Pending'): ?>
                                <button type="submit" name="kitchen_update_status_action" value="In Progress" class="action-button btn-inprogress w-full">Start Cooking</button>
                            <?php elseif ($order['order_status'] == 'In Progress'): ?>
                                <button type="submit" name="kitchen_update_status_action" value="Ready" class="action-button btn-ready w-full font-bold">Mark as Ready</button>
                            <?php endif; ?>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-orders">No active orders for the kitchen at the moment.</p>
        <?php endif; ?>
    </main>

    <script>
        if (window.location.hash) {
            const targetElement = document.querySelector(window.location.hash);
            if (targetElement) {
                targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetElement.style.transition = 'background-color 0.5s ease-in-out, box-shadow 0.3s ease-in-out';
                targetElement.style.backgroundColor = '#fff9e6'; // Light orange/yellow highlight
                targetElement.style.boxShadow = '0 0 15px rgba(255, 193, 7, 0.5)'; // Subtle glow
                setTimeout(() => {
                    targetElement.style.backgroundColor = ''; 
                    targetElement.style.boxShadow = ''; 
                }, 2500);
            }
        }
        // Optional: Auto-refresh
        // setTimeout(() => { if (!document.hidden) { window.location.reload(); } }, 30000); // Refresh every 30 seconds
    </script>
</body>
</html>