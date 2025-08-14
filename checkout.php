<?php
// Enable error reporting for development purposes.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$host = "localhost";
$user = "root";
$pass = ""; // Your MySQL password
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Stage 1: Initial cart submission from viewcart.php (POST with cart data) ---
if (isset($_POST['cart']) && !isset($_POST['payment_method'])) {
    $cartJSON = $_POST['cart'];
    $cart = json_decode($cartJSON, true);

    if (empty($cart) || !is_array($cart)) {
        header("Location: viewcart.php?error=empty_cart"); // Redirect if cart is empty
        exit();
    }

    $totalPrice = 0;
    foreach ($cart as $item) {
        if (isset($item['qty'], $item['price'])) {
            $totalPrice += (float)$item['qty'] * (float)$item['price'];
        } else {
            error_log("Invalid item structure in cart: " . print_r($item, true));
            die("There was an issue with an item in your cart. Please try again or contact support.");
        }
    }

    $is_walk_in_order_session = isset($_SESSION['current_table_id']);
    $orderType = $is_walk_in_order_session ? 'walk-in' : 'online';

    $_SESSION['checkout_cart'] = $cart;
    $_SESSION['checkout_total_price'] = $totalPrice;
    $_SESSION['checkout_order_type'] = $orderType;

    if ($is_walk_in_order_session) {
        $_SESSION['checkout_table_id'] = $_SESSION['current_table_id'];
        if (isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true && isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'staff') {
            $_SESSION['checkout_staff_id_assisted'] = $_SESSION['user_id'];
        } else {
            unset($_SESSION['checkout_staff_id_assisted']);
        }
    } else {
        unset($_SESSION['checkout_table_id']);
        unset($_SESSION['checkout_staff_id_assisted']);
    }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f7f3ed; background-image: url('images/bgrestaurant.jpg'); background-size: cover; background-position: center; background-attachment: fixed; color: #333; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .checkout-container { background: rgba(255, 255, 255, 0.95); padding: 2.5rem; border-radius: 1rem; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15); max-width: 500px; width: 100%; animation: fadeIn 0.5s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        h1 { font-family: 'Playfair Display', serif; color: #ff6f00; font-size: 2.5rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
        label { color: #555; font-weight: 600; }
        input[type="text"], textarea, select { width:100%; border: 1px solid #ddd; border-radius: 0.5rem; padding: 0.75rem 1rem; font-size: 1rem; transition: all 0.3s ease; }
        input[type="text"]:focus, textarea:focus, select:focus { border-color: #ff6f00; box-shadow: 0 0 0 3px rgba(255, 111, 0, 0.2); outline: none; }
        button[type="submit"] { width:100%; background: linear-gradient(to right, #ff8a00, #ff6f00); border: none; padding: 1rem 1.5rem; border-radius: 0.75rem; font-size: 1.1rem; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(255, 111, 0, 0.3); letter-spacing: 0.5px; color:white; }
        button[type="submit"]:hover { background: linear-gradient(to right, #ff6f00, #e65c00); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255, 111, 0, 0.4); }
    </style>
</head>
<body>
<div class="checkout-container">
    <h1 class="text-center">Confirm Your Order Details</h1>
    <?php if ($is_walk_in_order_session && isset($_SESSION['checkout_table_id'])):
        $tableNum = 'Unknown';
        $tableNumStmt = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
        if($tableNumStmt) {
            $tableNumStmt->bind_param("i", $_SESSION['checkout_table_id']);
            $tableNumStmt->execute();
            $tableNumResult = $tableNumStmt->get_result();
            if($tableNumData = $tableNumResult->fetch_assoc()) $tableNum = $tableNumData['table_number'];
            $tableNumStmt->close();
        }
    ?>
    <p class="text-gray-700 text-center mb-2 text-lg">For Table: <span class="font-bold text-orange-600"><?= htmlspecialchars($tableNum) ?></span></p>
    <?php endif; ?>
    <p class="text-gray-700 text-center mb-6 text-2xl font-bold">Total Price: <span class="text-orange-600">RM <?= number_format($totalPrice, 2) ?></span></p>

    <form id="checkoutFormDetails" method="POST" action="checkout.php">
        <div class="mb-4">
             <label for="fullname" class="block text-sm font-bold mb-2">
                Full Name:
                <?= ($orderType == 'walk-in' && isset($_SESSION['checkout_staff_id_assisted'])) ? '(Customer Name - Optional)'
                   : ($orderType == 'walk-in' ? '(Optional for Dine-In)'
                   : '*Required') ?>
            </label>
            <input type="text" name="fullname" id="fullname"
                   placeholder="<?= ($orderType == 'walk-in' && isset($_SESSION['checkout_staff_id_assisted'])) ? "Enter customer's name if known" : "Enter your full name" ?>"
                   <?= ($orderType == 'online') ? 'required' : '' ?>
                   value="<?= htmlspecialchars( ($orderType == 'walk-in' && isset($_SESSION['checkout_staff_id_assisted'])) ? '' : ($_SESSION['full_name'] ?? '') ) ?>">
        </div>

        <?php if ($orderType == 'online'): // Only show shipping for online orders ?>
        <div class="mb-6">
            <label for="shipping_address" class="block text-sm font-bold mb-2">Shipping Address: *Required</label>
            <textarea name="shipping_address" id="shipping_address" rows="4" class="resize-y" placeholder="e.g., No. 123, Jalan ABC, Taman DEF, 75450 Melaka" required></textarea>
        </div>
        <?php endif; // End of conditional shipping address block ?>

        <div class="mb-6">
            <label for="payment_method" class="block text-sm font-bold mb-2">Payment Method:</label>
            <select name="payment_method" id="payment_method" required>
                <?php if ($orderType == 'walk-in'): ?>
                    <?php if (isset($_SESSION['checkout_staff_id_assisted'])): // Waiter is assisting the QR order flow ?>
                        <option value="Pay at Counter">Pay at Counter</option>
                        <option value="Cash (to Waiter)">Cash (to Waiter)</option>
                        <option value="Card (to Waiter)">Card (to Waiter)</option>
                    <?php else: // Customer self-ordering at table via QR ?>
                        <option value="Credit Card Online">Pay Online with Credit Card</option>
                        <option value="Pay at Counter">Pay at Counter (After Ordering)</option>
                    <?php endif; ?>
                <?php else: // Online order payment methods ?>
                    <option value="Cash On Delivery">Cash On Delivery</option>
                    <option value="Credit Card">Credit Card</option>
                <?php endif; ?>
            </select>
        </div>
        <button type="submit" name="submit_details">Proceed</button>
    </form>
</div>
</body>
</html>
<?php
exit();

}

// --- Stage 2: Handle form submission from the details form ---
if (isset($_POST['submit_details'])) {
    // Check if essential session data exists
    if (!isset($_SESSION['checkout_cart'], $_SESSION['checkout_total_price'], $_SESSION['checkout_order_type'])) {
        header("Location: viewcart.php?error=session_expired_details");
        exit();
    }

    $_SESSION['checkout_fullname'] = trim($_POST['fullname']);
    $_SESSION['checkout_payment_method'] = trim($_POST['payment_method']);

    $orderType = $_SESSION['checkout_order_type'];

    if ($orderType == 'online') {
        // shipping_address is only expected in POST if orderType is 'online'
        if (!isset($_POST['shipping_address']) || empty(trim($_POST['shipping_address']))) {
             die("Shipping address is required for online orders. Please <a href='javascript:history.back()'>go back</a> and fill it.");
        }
        $_SESSION['checkout_shipping_address'] = trim($_POST['shipping_address']);
    } else { // For 'walk-in' orders
        $_SESSION['checkout_shipping_address'] = NULL; // Explicitly set to NULL
    }

    if (empty($_SESSION['checkout_fullname']) && $orderType == 'online') {
        die("Full name is required for online orders. Please <a href='javascript:history.back()'>go back</a> and fill it.");
    }

    $paymentMethod = $_SESSION['checkout_payment_method'];

    if ($paymentMethod === 'Credit Card' || $paymentMethod === 'Credit Card Online') {
        header("Location: card_payment.php");
        exit();
    } else {
        $cart = $_SESSION['checkout_cart'];
        $totalPrice = $_SESSION['checkout_total_price'];
        $final_fullname = $_SESSION['checkout_fullname'];
        $address = $_SESSION['checkout_shipping_address']; // This will be NULL for walk-in if DB allows

        $tableId = $_SESSION['checkout_table_id'] ?? NULL;
        $staffIdAssisted = $_SESSION['checkout_staff_id_assisted'] ?? NULL;
        $order_user_id = $_SESSION['user_id'] ?? NULL;

        if ($staffIdAssisted && $order_user_id == $staffIdAssisted) {
            $order_user_id = NULL;
        }

        if (empty($final_fullname) && $orderType == 'walk-in') {
            $tableNumForName = 'Unknown';
            if ($tableId) {
                $nameStmt = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
                if($nameStmt){
                    $nameStmt->bind_param("i", $tableId); $nameStmt->execute(); $nameRes = $nameStmt->get_result();
                    if($nameData = $nameRes->fetch_assoc()){ $tableNumForName = $nameData['table_number']; }
                    $nameStmt->close();
                }
            }
            $final_fullname = !empty($tableNumForName) && $tableNumForName !== 'Unknown' ? "Guest Table " . htmlspecialchars($tableNumForName) : "Walk-in Guest";
        }

        $paymentStatus = 'Pending';
        if (in_array($paymentMethod, ['Cash On Delivery', 'Pay at Counter', 'Pay at Counter (After Ordering)'])) {
            $paymentStatus = 'Unpaid';
        } elseif (in_array($paymentMethod, ['Cash (to Waiter)', 'Card (to Waiter)'])) {
            $paymentStatus = 'Paid';
        }
        $order_status_to_set = 'Pending';

        $conn->begin_transaction();
        try {
            $stmt_order = $conn->prepare("INSERT INTO orders (user_id, table_id, staff_id_assisted, order_type, fullname, shipping_address, total_price, payment_method, payment_status, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt_order) throw new Exception("Prepare failed (order insert): " . $conn->error);

            // Types: i, i, i, s, s, s, d, s, s, s
            // $address (6th param, type 's') will be PHP NULL for walk-in orders.
            // MySQLi handles PHP NULL correctly for string types if the column is nullable.
            $stmt_order->bind_param("iiisssdsss", $order_user_id, $tableId, $staffIdAssisted, $orderType, $final_fullname, $address, $totalPrice, $paymentMethod, $paymentStatus, $order_status_to_set);
            if (!$stmt_order->execute()) throw new Exception("Execute failed (order insert): " . $stmt_order->error . " (Query: " . $stmt_order->sqlstate . ")"); // Added more error detail
            $orderId = $stmt_order->insert_id;
            $stmt_order->close();

            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)");
            if (!$stmt_item) throw new Exception("Prepare failed (order_items insert): " . $conn->error);
            foreach ($cart as $item) {
                $stmt_item->bind_param("iiid", $orderId, $item['id'], $item['qty'], $item['price']);
                if (!$stmt_item->execute()) throw new Exception("Execute failed (order_item): " . $stmt_item->error);
            }
            $stmt_item->close();
            $conn->commit();

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Order creation failed (non-card): " . $e->getMessage());
            // Provide more specific error message to user if possible, or generic for security
            die("An error occurred while processing your order. Please try again or contact support. Details: " . $e->getMessage());
        }

        // Clean up checkout session variables
        unset(
            $_SESSION['checkout_cart'], $_SESSION['checkout_total_price'], $_SESSION['checkout_order_type'],
            $_SESSION['checkout_table_id'], $_SESSION['checkout_staff_id_assisted'],
            $_SESSION['checkout_fullname'], $_SESSION['checkout_shipping_address'], $_SESSION['checkout_payment_method']
        );
        if ($orderType == 'walk-in') {
            unset($_SESSION['current_table_id']);
            unset($_SESSION['staff_assisting_order']);
        }

        // --- Receipt Generation ---
        $targetDir = "uploads/receipts/";
        if (!is_dir($targetDir)) { if (!mkdir($targetDir, 0777, true)) { error_log("Failed to create receipt directory: " . $targetDir); }}
        $safePaymentMethod = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($paymentMethod));
        $receiptFileName = 'order_' . $orderId . '_' . $safePaymentMethod . '.txt';
        $receiptFilePath = $targetDir . $receiptFileName;

        $orderItemsForReceipt = [];
        $stmtItemsReceipt = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price FROM order_items oi JOIN menu_items mi ON oi.item_id = mi.item_id WHERE oi.order_id = ?");
        if($stmtItemsReceipt){
            $stmtItemsReceipt->bind_param("i", $orderId); $stmtItemsReceipt->execute();
            $itemsResultReceipt = $stmtItemsReceipt->get_result();
            while ($rowReceipt = $itemsResultReceipt->fetch_assoc()) $orderItemsForReceipt[] = $rowReceipt;
            $stmtItemsReceipt->close();
        }

        $receiptContent = "--- Restaurant Order Receipt ---\n";
        $receiptContent .= "Order ID: " . $orderId . "\n";
        $receiptContent .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $receiptContent .= "Customer Name: " . htmlspecialchars($final_fullname) . "\n";
        if ($orderType == 'online' && $address) $receiptContent .= "Shipping Address: " . htmlspecialchars($address) . "\n";
        if ($orderType == 'walk-in' && $tableId) {
            $tableNumDisplay = "Unknown";
            $tn_stmt_rcpt = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
            if($tn_stmt_rcpt){
                $tn_stmt_rcpt->bind_param("i", $tableId); $tn_stmt_rcpt->execute(); $tn_res_rcpt = $tn_stmt_rcpt->get_result();
                if($tn_data_rcpt = $tn_res_rcpt->fetch_assoc()){ $tableNumDisplay = $tn_data_rcpt['table_number']; }
                $tn_stmt_rcpt->close();
            }
             $receiptContent .= "Table Number: " . htmlspecialchars($tableNumDisplay) . "\n";
        }
        $receiptContent .= "Payment Method: " . htmlspecialchars($paymentMethod) . "\n";
        $receiptContent .= "Payment Status: " . htmlspecialchars($paymentStatus) . "\n";
        $receiptContent .= "Order Status: " . htmlspecialchars($order_status_to_set) . "\n\n";
        $receiptContent .= "Ordered Items:\n";
        if(!empty($orderItemsForReceipt)){
            foreach ($orderItemsForReceipt as $item) {
                $receiptContent .= "- " . htmlspecialchars($item['item_name']) . " (x" . htmlspecialchars($item['quantity']) . ") @ RM" . number_format($item['price'], 2) . " = RM" . number_format((float)$item['price'] * (int)$item['quantity'], 2) . "\n";
            }
        } else { $receiptContent .= "No items details found for receipt.\n"; }
        $receiptContent .= "\nTotal Price: RM " . number_format($totalPrice, 2) . "\n";
        $receiptContent .= "-----------------------------------\n";

        if (file_put_contents($receiptFilePath, $receiptContent) === false) { error_log("Failed to write receipt file: " . $receiptFilePath); }

        $stmtReceiptDB = $conn->prepare("INSERT INTO payment_receipts (order_id, file_path) VALUES (?, ?) ON DUPLICATE KEY UPDATE file_path = VALUES(file_path)");
        if($stmtReceiptDB){
            $stmtReceiptDB->bind_param("is", $orderId, $receiptFilePath);
            if(!$stmtReceiptDB->execute()){ error_log("Failed to insert/update payment_receipts: " . $stmtReceiptDB->error); }
            $stmtReceiptDB->close();
        } else { error_log("Failed to prepare statement for payment_receipts: " . $conn->error); }

        echo "<script>localStorage.removeItem('cart');</script>";
        ?>
    <!DOCTYPE html><html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Order Confirmation - MyRestaurant</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background-color: #f7f3ed; background-image: url('images/bgrestaurant.jpg'); background-size: cover; background-position: center; background-attachment: fixed; color: #333; display: flex;flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
            .confirmation-container { background: rgba(255, 255, 255, 0.95); padding: 2.5rem; border-radius: 1rem; box-shadow: 0 15px 30px rgba(0,0,0,0.15); max-width: 500px; width: 100%; animation: fadeIn 0.5s ease-out; }
            @keyframes fadeIn {from {opacity: 0; transform: translateY(20px);} to {opacity: 1; transform: translateY(0);}}
            h2 { font-family: 'Playfair Display', serif; color: #10B981; font-size: 2.5rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
            .action-buttons { display: flex;flex-wrap: wrap; justify-content: center; gap: 1rem; margin-top: 2rem; }
            .action-buttons a { padding: 0.8rem 1.5rem; border-radius: 0.75rem; font-weight: 700; transition: all 0.3s ease; text-decoration: none; box-shadow: 0 4px 10px rgba(0,0,0,0.1); display: inline-flex; align-items: center; justify-content: center; }
            .btn-orange { background: linear-gradient(to right, #ff8a00, #ff6f00); color: white; } .btn-orange:hover { background: linear-gradient(to right, #ff6f00, #e65c00); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(255,111,0,0.3); }
            .btn-blue { background: linear-gradient(to right, #3B82F6, #2563EB); color: white; } .btn-blue:hover { background: linear-gradient(to right, #2563EB, #1D4ED8); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(59,130,246,0.3); }
            .btn-green { background: linear-gradient(to right, #10B981, #059669); color: white; } .btn-green:hover { background: linear-gradient(to right, #059669, #047857); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(16,185,129,0.3); }
        </style>
    </head>
    <body>
        <div class="confirmation-container">
            <h2 class="text-center">✅ Order Placed Successfully!</h2>
            <p class="text-gray-700 mb-2 text-lg">Order ID: <strong class="text-orange-600"><?= $orderId ?></strong></p>
            <?php
            if ($orderType == 'walk-in' && $tableId) {
                $tableNumDisplayFinal = "Unknown";
                $tn_stmt_final = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
                if($tn_stmt_final) {
                    $tn_stmt_final->bind_param("i", $tableId); $tn_stmt_final->execute(); $tn_res_final = $tn_stmt_final->get_result();
                    if($tn_data_final = $tn_res_final->fetch_assoc()){ $tableNumDisplayFinal = $tn_data_final['table_number'];}
                    $tn_stmt_final->close();
                }
                echo '<p class="text-gray-700 mb-2 text-lg">For Table: <strong class="text-orange-600">' . htmlspecialchars($tableNumDisplayFinal) . '</strong></p>';
            }
            ?>
            <p class="text-gray-700 mb-2 text-lg">Total Price: <strong class="text-orange-600">RM <?= number_format($totalPrice, 2) ?></strong></p>
            <p class="text-gray-700 mb-2 text-lg">Payment Method: <strong class="text-orange-600"><?= htmlspecialchars($paymentMethod) ?></strong></p>
            <p class="text-gray-700 mb-6 text-lg">Payment Status: <strong class="text-orange-600"><?= htmlspecialchars($paymentStatus) ?></strong></p>
            <p class="text-gray-700 mb-6 text-center text-md italic">Your order is currently <?= htmlspecialchars($order_status_to_set) ?>. Kitchen will be notified!</p>
            <div class="action-buttons">
                <a href='menu.php' class="btn-orange">🍽️ Place Another Order</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href='order_history.php' class="btn-blue">📜 View Order History</a>
                <?php endif; ?>
                <?php if (isset($receiptFilePath) && file_exists($receiptFilePath)): ?>
                    <a href='<?= htmlspecialchars($receiptFilePath) ?>' download class="btn-green">📄 Download Receipt</a>
                <?php endif; ?>
            </div>
        </div>
    </body></html>
    <?php
    exit();
    }
}


// Fallback for incorrect access or session issues
if (isset($_SESSION['checkout_cart'])) {
    // If checkout session data exists, but the form wasn't submitted properly,
    // (e.g., user refreshed on Stage 2, or navigated back),
    // it's safer to redirect to viewcart or menu to restart the checkout flow.
    // Re-displaying Stage 1 form here can be complex and error-prone with partial session data.
    if (isset($_SESSION['checkout_order_type']) && $_SESSION['checkout_order_type'] == 'walk-in' && isset($_SESSION['checkout_table_id'])) {
         header("Location: menu.php?table_id=" . $_SESSION['checkout_table_id'] . "&error=checkout_restart");
    } else {
         header("Location: viewcart.php?error=checkout_restart");
    }
    exit();
} elseif (isset($_SESSION['current_table_id'])) { // General fallback if user was on a table menu
    header("Location: menu.php?table_id=" . $_SESSION['current_table_id']);
} else { // Absolute fallback
    header("Location: menu.php");
}
exit();
?>