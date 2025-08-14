<?php
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

// Encryption Key (same as before)
$encryption_key = getenv('ENCRYPTION_KEY') ?: random_bytes(32);
if (!getenv('ENCRYPTION_KEY')) { /* echo "Dummy Key: ".base64_encode($encryption_key); */ }

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("A technical error occurred. Please try again later.");
}

// --- Handle form submission (POST Request) from the card payment form itself ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cardholder_name'])) { // Check for a field specific to this form
    // Check if necessary checkout session data exists
    if (!isset($_SESSION['checkout_cart'], $_SESSION['checkout_total_price'], $_SESSION['checkout_order_type'], $_SESSION['checkout_fullname'], $_SESSION['checkout_payment_method'])) {
        error_log("Card payment attempt with missing checkout session data.");
        header("Location: viewcart.php?error=session_expired_payment");
        exit();
    }
    // The order_id is NOT passed via POST from this form anymore, as it's not created yet.
    // $orderId = (int)$_POST['order_id']; // REMOVE THIS

    $cardholder = trim($_POST['cardholder_name']);
    $cardnum_plain = trim($_POST['card_number']); // Plain card number from form
    $cvv = trim($_POST['cvv']); 
    
    // $userId for the order itself, could be customer or NULL if staff assisted guest
    $order_user_id = $_SESSION['user_id'] ?? NULL; 
    // If staff assisted this checkout process (less common for card payment, but possible for QR pay online)
    $staffIdAssisted = $_SESSION['checkout_staff_id_assisted'] ?? NULL;
    if ($staffIdAssisted && $order_user_id == $staffIdAssisted) {
        $order_user_id = NULL; // Actual customer is guest
    }


    if (empty($cardholder) || empty($cardnum_plain) || empty($cvv)) {
        // To redirect back with an error, we'd need to pass the checkout data again or re-render the form.
        // For simplicity now, just die with error. Better UX would re-render form with errors.
        $_SESSION['card_payment_error'] = "All card fields are required.";
        header("Location: card_payment.php"); // Redirect back to GET part of this script
        exit();
    }

    // --- DUMMY CARD VALIDATION SUCCESS ---
    // In a real app, this is where you'd interact with a payment gateway.
    // For this project, we assume payment is successful if fields are filled.

    // --- Create the Order in Database NOW ---
    $cart = $_SESSION['checkout_cart'];
    $totalPrice = $_SESSION['checkout_total_price'];
    $orderType = $_SESSION['checkout_order_type'];
    $fullname = $_SESSION['checkout_fullname'];
    $shippingAddress = $_SESSION['checkout_shipping_address'] ?? NULL;
    $paymentMethod = $_SESSION['checkout_payment_method']; // Should be 'Credit Card' or 'Credit Card Online'
    $tableId = $_SESSION['checkout_table_id'] ?? NULL;

    if (empty($fullname) && $orderType == 'walk-in' && $tableId) {
        $tn_stmt_name = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
        if($tn_stmt_name){
            $tn_stmt_name->bind_param("i", $tableId); $tn_stmt_name->execute(); $tn_res_name = $tn_stmt_name->get_result();
            if($tn_data_name = $tn_res_name->fetch_assoc()){ $fullname = "Guest Table " . htmlspecialchars($tn_data_name['table_number']);}
            else { $fullname = "Walk-in Guest"; }
            $tn_stmt_name->close();
        } else {$fullname = "Walk-in Guest";}
    }


    $paymentStatus = 'Paid'; // Payment is now considered paid
    $order_status_to_set = 'Pending'; // Order is pending kitchen processing

    // Encrypt card number
    $cipher = "aes-256-cbc";
    $iv_length = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($iv_length);
    $encryptedCardNum = openssl_encrypt($cardnum_plain, $cipher, $encryption_key, 0, $iv);
    $encryptedCardNum_storage = base64_encode($iv . $encryptedCardNum);

    $conn->begin_transaction();
    try {
        // INSERT the order
        $stmt_order = $conn->prepare("INSERT INTO orders (user_id, table_id, staff_id_assisted, order_type, fullname, shipping_address, total_price, payment_method, payment_status, order_status, cardholder_name, card_number, cvv) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt_order) throw new Exception("Prepare failed (order insert): " . $conn->error);
        
        // user_id, table_id, staff_id_assisted, order_type, fullname, shipping_address, total_price, payment_method, payment_status, order_status, cardholder, encrypted_card, cvv
        // i,       i,        i,                 s,            s,        s,                d,           s,              s,                s,              s,          s,            s
        $stmt_order->bind_param("iiisssdssssss", 
            $order_user_id, $tableId, $staffIdAssisted, 
            $orderType, $fullname, $shippingAddress, $totalPrice, 
            $paymentMethod, $paymentStatus, $order_status_to_set,
            $cardholder, $encryptedCardNum_storage, $cvv // Store encrypted card, and CVV (still warning about storing CVV)
        );
        if (!$stmt_order->execute()) throw new Exception("Execute failed (order insert): " . $stmt_order->error);
        $orderId = $stmt_order->insert_id; // Get the new order ID
        $stmt_order->close();

        // Insert order items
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
        error_log("Order creation/payment failed (card): " . $e->getMessage());
        // Redirect back to card payment form with error
        $_SESSION['card_payment_error'] = "An error occurred processing your payment: " . $e->getMessage();
        header("Location: card_payment.php");
        exit();
    }
    
    // Clean up ALL checkout session variables
    unset(
        $_SESSION['checkout_cart'], $_SESSION['checkout_total_price'], $_SESSION['checkout_order_type'],
        $_SESSION['checkout_table_id'], $_SESSION['checkout_staff_id_assisted'],
        $_SESSION['checkout_fullname'], $_SESSION['checkout_shipping_address'], $_SESSION['checkout_payment_method']
    );
     // Clear main session table/assist flags if they were set
    if ($orderType == 'walk-in') {
        unset($_SESSION['current_table_id']);
        unset($_SESSION['staff_assisting_order']);
    }


    // --- Generate and save the receipt file ---
    // (Receipt generation logic is the same as before, using the new $orderId)
    $targetDir = "uploads/receipts/";
    if (!is_dir($targetDir)) { if (!mkdir($targetDir, 0777, true)) { error_log("Failed to create receipt directory: " . $targetDir); }}
    $receiptFileName = 'order_' . $orderId . '_credit_card.txt';
    $receiptFilePath = $targetDir . $receiptFileName;

    $orderItemsForReceipt = [];
    $stmtItemsRcpt = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price FROM order_items oi JOIN menu_items mi ON oi.item_id = mi.item_id WHERE oi.order_id = ?");
    if($stmtItemsRcpt){
        $stmtItemsRcpt->bind_param("i", $orderId); $stmtItemsRcpt->execute();
        $itemsResultRcpt = $stmtItemsRcpt->get_result();
        while ($rowRcpt = $itemsResultRcpt->fetch_assoc()) { $orderItemsForReceipt[] = $rowRcpt; }
        $stmtItemsRcpt->close();
    }

    $receiptContent = "--- Restaurant Order Receipt ---\n";
    $receiptContent .= "Order ID: " . $orderId . "\n";
    $receiptContent .= "Date: " . date('Y-m-d H:i:s') . "\n";
    $receiptContent .= "Customer Name: " . $fullname . "\n"; // Use $fullname from session
    if ($orderType == 'online' && $shippingAddress) $receiptContent .= "Shipping Address: " . $shippingAddress . "\n";
    if ($orderType == 'walk-in' && $tableId) {
         $tn_stmt_rcpt_card = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
         if($tn_stmt_rcpt_card){
             $tn_stmt_rcpt_card->bind_param("i", $tableId); $tn_stmt_rcpt_card->execute(); $tn_res_rcpt_card = $tn_stmt_rcpt_card->get_result();
             if($tn_data_rcpt_card = $tn_res_rcpt_card->fetch_assoc()){ $receiptContent .= "Table Number: " . htmlspecialchars($tn_data_rcpt_card['table_number']) . "\n"; }
             $tn_stmt_rcpt_card->close();
         }
    }
    $receiptContent .= "Payment Method: " . $paymentMethod . "\n"; // Use $paymentMethod from session
    $receiptContent .= "Payment Status: " . $paymentStatus . "\n"; // Should be 'Paid'
    $receiptContent .= "Order Status: " . $order_status_to_set . "\n\n";
    $receiptContent .= "Ordered Items:\n";
    if (!empty($orderItemsForReceipt)) {
        foreach ($orderItemsForReceipt as $item) {
            $receiptContent .= "- " . htmlspecialchars($item['item_name']) . " (x" . htmlspecialchars($item['quantity']) . ") @ RM" . number_format($item['price'], 2) . " = RM" . number_format((float)$item['price'] * (int)$item['quantity'], 2) . "\n";
        }
    } else { $receiptContent .= "No items found for this order (error).\n"; }
    $receiptContent .= "\nTotal Price: RM " . number_format($totalPrice, 2) . "\n"; // Use $totalPrice from session
    $receiptContent .= "-----------------------------------\n";

    if (file_put_contents($receiptFilePath, $receiptContent) === false) { error_log("Failed to write receipt file for order ID: " . $orderId); }
    else {
        $stmtReceiptDB = $conn->prepare("INSERT INTO payment_receipts (order_id, file_path) VALUES (?, ?) ON DUPLICATE KEY UPDATE file_path = VALUES(file_path)");
        if ($stmtReceiptDB) {
            $stmtReceiptDB->bind_param("is", $orderId, $receiptFilePath);
            if (!$stmtReceiptDB->execute()) { error_log("Failed to insert payment receipt record for order ID: " . $orderId . " Error: " . $stmtReceiptDB->error); }
            $stmtReceiptDB->close();
        } else { error_log("Prepare for payment_receipts failed: " . $conn->error); }
    }

    echo "<script>localStorage.removeItem('cart');</script>";
    // --- Success HTML (same as before) ---
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Payment Confirmation - MyRestaurant</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background-color: #f7f3ed; background-image: url('images/bgrestaurant.jpg'); background-size: cover; background-position: center; background-attachment: fixed; color: #333; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
            .confirmation-container { background: rgba(255, 255, 255, 0.95); padding: 2.5rem; border-radius: 1rem; box-shadow: 0 15px 30px rgba(0,0,0,0.15); max-width: 500px; width: 100%; animation: fadeIn 0.5s ease-out; }
            @keyframes fadeIn { from {opacity: 0; transform: translateY(20px);} to {opacity: 1; transform: translateY(0);} }
            h2 { font-family: 'Playfair Display', serif; color: #10B981; font-size: 2.5rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
            .action-buttons { display: flex; flex-wrap: wrap; justify-content: center; gap: 1rem; margin-top: 2rem; }
            .action-buttons a { padding: 0.8rem 1.5rem; border-radius: 0.75rem; font-weight: 700; transition: all 0.3s ease; text-decoration: none; box-shadow: 0 4px 10px rgba(0,0,0,0.1); display: inline-flex; align-items: center; justify-content: center; }
            .btn-orange { background: linear-gradient(to right, #ff8a00, #ff6f00); color: white; } .btn-orange:hover { background: linear-gradient(to right, #ff6f00, #e65c00); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(255,111,0,0.3); }
            .btn-blue { background: linear-gradient(to right, #3B82F6, #2563EB); color: white; } .btn-blue:hover { background: linear-gradient(to right, #2563EB, #1D4ED8); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(59,130,246,0.3); }
            .btn-green { background: linear-gradient(to right, #10B981, #059669); color: white; } .btn-green:hover { background: linear-gradient(to right, #059669, #047857); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(16,185,129,0.3); }
        </style>
    </head>
    <body>
        <div class="confirmation-container">
            <h2 class="text-center">✅ Payment Successful!</h2>
            <p class="text-gray-700 mb-2 text-lg">Order ID: <strong class="text-orange-600"><?= htmlspecialchars($orderId) ?></strong></p>
            <p class="text-gray-700 mb-2 text-lg">Total Price: <strong class="text-orange-600">RM <?= number_format($totalPrice, 2) ?></strong></p>
            <p class="text-gray-700 mb-6 text-lg">Payment Method: <strong class="text-orange-600"><?= htmlspecialchars($paymentMethod) ?></strong></p>
            <p class="text-gray-700 mb-6 text-lg">Payment Status: <strong class="text-green-600"><?= htmlspecialchars($paymentStatus) ?></strong></p>
            <p class="text-gray-700 mb-6 text-center text-md italic">Your order is currently **<?= htmlspecialchars($order_status_to_set) ?>**. Kitchen will be notified!</p>
            <div class="action-buttons">
                <a href='menu.php' class="btn-orange">🍽️ Place Another Order</a>
                 <?php if (isset($_SESSION['user_id'])): // Only show order history if a user (customer or staff) is logged in ?>
                    <a href='order_history.php' class="btn-blue">📜 View Order History</a>
                 <?php endif; ?>
                <?php if (isset($receiptFilePath) && file_exists($receiptFilePath)): ?>
                    <a href='<?= htmlspecialchars($receiptFilePath) ?>' download class="btn-green">📄 Download Receipt</a>
                <?php endif; ?>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// --- Display card payment form (GET Request or if POST validation failed) ---
// This part is reached if:
// 1. It's a GET request (user redirected from checkout.php for card payment).
// 2. Or if the POST to this page (card submission) had an error (e.g., empty fields).
if ($_SERVER['REQUEST_METHOD'] === 'GET' || isset($_SESSION['card_payment_error'])) {
    // Ensure checkout session data is available
    if (!isset($_SESSION['checkout_cart'], $_SESSION['checkout_total_price'], $_SESSION['checkout_order_type'], $_SESSION['checkout_fullname'], $_SESSION['checkout_payment_method'])) {
        // If no session data, something went wrong, send them back to start
        error_log("Accessed card_payment.php (GET) without complete checkout session data.");
        header("Location: viewcart.php?error=session_data_missing_for_payment");
        exit();
    }

    $display_fullname = htmlspecialchars($_SESSION['checkout_fullname']);
    $display_address = htmlspecialchars($_SESSION['checkout_shipping_address'] ?? 'N/A for Walk-in');
    $display_totalPrice = (float)$_SESSION['checkout_total_price'];
    $display_paymentMethod = htmlspecialchars($_SESSION['checkout_payment_method']);
    $display_orderType = $_SESSION['checkout_order_type'];
    $display_table_id = $_SESSION['checkout_table_id'] ?? null;
    $display_table_number = 'N/A';

    if ($display_orderType == 'walk-in' && $display_table_id) {
        $stmt_tn = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
        if ($stmt_tn) {
            $stmt_tn->bind_param("i", $display_table_id);
            $stmt_tn->execute();
            $res_tn = $stmt_tn->get_result();
            if ($data_tn = $res_tn->fetch_assoc()) {
                $display_table_number = htmlspecialchars($data_tn['table_number']);
            }
            $stmt_tn->close();
        }
    }
    
    $form_error_message = $_SESSION['card_payment_error'] ?? null;
    unset($_SESSION['card_payment_error']); // Clear error after displaying

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Card Payment - MyRestaurant</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Inter', sans-serif; background-color: #f7f3ed; background-image: url('images/bgrestaurant.jpg'); background-size: cover; background-position: center; background-attachment: fixed; color: #333; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
            .payment-container { background: rgba(255, 255, 255, 0.95); padding: 2.5rem; border-radius: 1rem; box-shadow: 0 15px 30px rgba(0,0,0,0.15); max-width: 500px; width: 100%; animation: fadeIn 0.5s ease-out; }
            h1 { font-family: 'Playfair Display', serif; color: #ff6f00; font-size: 2.5rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
            label { color: #555; font-weight: 600; }
            input[type="text"] { border: 1px solid #ddd; border-radius: 0.5rem; padding: 0.75rem 1rem; font-size: 1rem; transition: all 0.3s ease; }
            input[type="text"]:focus { border-color: #ff6f00; box-shadow: 0 0 0 3px rgba(255,111,0,0.2); outline: none; }
            button[type="submit"] { background: linear-gradient(to right, #ff8a00, #ff6f00); border: none; padding: 1rem 1.5rem; border-radius: 0.75rem; font-size: 1.1rem; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(255,111,0,0.3); letter-spacing: 0.5px; color: white; }
            button[type="submit"]:hover { background: linear-gradient(to right, #ff6f00, #e65c00); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,111,0,0.4); }
            .error-box { background-color: #fee2e2; color: #b91c1c; padding: 0.75rem; border-radius: 0.5rem; margin-bottom: 1rem; border: 1px solid #fecaca;}
        </style>
    </head>
    <body>
        <div class="payment-container">
            <h1 class="text-center">Card Payment Details</h1>
            
            <?php if ($form_error_message): ?>
                <div class="error-box">
                    <?= htmlspecialchars($form_error_message) ?>
                </div>
            <?php endif; ?>

            <div class="bg-gray-50 p-4 rounded-md mb-6 border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Order Summary</h3>
                <p class="text-gray-700 mb-1"><strong>Name:</strong> <?= $display_fullname ?></p>
                <?php if ($display_orderType == 'online'): ?>
                <p class="text-gray-700 mb-1"><strong>Shipping Address:</strong><br><?= nl2br($display_address) ?></p>
                <?php elseif ($display_orderType == 'walk-in'): ?>
                <p class="text-gray-700 mb-1"><strong>Table Number:</strong> <?= $display_table_number ?></p>
                <?php endif; ?>
                <p class="text-gray-700 mb-1"><strong>Payment Method:</strong> <?= $display_paymentMethod ?></p>
                <p class="text-gray-700 font-bold text-lg mt-3">Total: <span class="text-orange-600">RM <?= number_format($display_totalPrice, 2) ?></span></p>
            </div>
            <form method="POST" action="card_payment.php">
                <!-- No order_id hidden input here as order is not yet created -->
                <div class="mb-4">
                    <label for="cardholder_name" class="block text-sm font-bold mb-2">Cardholder Name:</label>
                    <input type="text" name="cardholder_name" id="cardholder_name" required class="w-full" placeholder="e.g., JOHN DOE">
                </div>
                <div class="mb-4">
                    <label for="card_number" class="block text-sm font-bold mb-2">Card Number:</label>
                    <input type="text" name="card_number" id="card_number" pattern="\d{13,19}" title="Card number must be 13-19 digits" placeholder="XXXX XXXX XXXX XXXX" required class="w-full">
                </div>
                <div class="mb-6">
                    <label for="cvv" class="block text-sm font-bold mb-2">CVV:</label>
                    <input type="text" name="cvv" id="cvv" pattern="\d{3,4}" title="CVV must be 3 or 4 digits" placeholder="XXX" required class="w-full">
                </div>
                <button type="submit" class="w-full">Complete Payment</button>
            </form>
             <div class="mt-4 text-center">
                <a href="checkout.php?action=cancel_payment" class="text-sm text-gray-600 hover:text-orange-500">Cancel Payment & Change Method</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Fallback if accessed without proper context
header("Location: viewcart.php?error=unexpected_access_to_payment");
exit();
?>