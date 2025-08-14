<?php
session_start();

// Dummy login simulation - In a real application, replace this with actual user authentication
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Assign a dummy user ID for demonstration
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

// Establish database connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$orderId = null;
$order = null;
$orderItems = []; // To store the list of items
$message = '';

// --- Handle GET request to display the upload form with order details ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
    $userId = $_SESSION['user_id'] ?? NULL;

    // Fetch primary order details from the 'orders' table
    $stmt = $conn->prepare("SELECT fullname, shipping_address, payment_method, total_price, order_status FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $orderId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();

        // Fetch order items (item name and quantity) from 'order_items' and 'menu_items'
        $stmtItems = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price
                                     FROM order_items oi
                                     JOIN menu_items mi ON oi.item_id = mi.item_id
                                     WHERE oi.order_id = ?");
        $stmtItems->bind_param("i", $orderId);
        $stmtItems->execute();
        $itemsResult = $stmtItems->get_result();
        while ($row = $itemsResult->fetch_assoc()) {
            $orderItems[] = $row;
        }
        $stmtItems->close();

    } else {
        $message = "Error: Order not found or unauthorized access.";
    }
    $stmt->close();
}

// --- Handle POST request for file upload ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_FILES['receipt_file'])) {
    $orderId = (int)$_POST['order_id'];
    $userId = $_SESSION['user_id'] ?? NULL;

    // Re-fetch order details to ensure validity before processing upload
    $stmt = $conn->prepare("SELECT fullname, shipping_address, payment_method, total_price, order_status FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $orderId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();

        // Also re-fetch order items for display after upload
        $stmtItems = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price
                                     FROM order_items oi
                                     JOIN menu_items mi ON oi.item_id = mi.item_id
                                     WHERE oi.order_id = ?");
        $stmtItems->bind_param("i", $orderId);
        $stmtItems->execute();
        $itemsResult = $stmtItems->get_result();
        while ($row = $itemsResult->fetch_assoc()) {
            $orderItems[] = $row;
        }
        $stmtItems->close();

    } else {
        $message = "Error: Order not found or unauthorized for receipt upload.";
        $stmt->close();
        goto display_page; // Jump to display the page with error message
    }
    $stmt->close();

    $targetDir = "uploads/receipts/"; // Directory where receipts will be stored
    // Ensure the directory exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = basename($_FILES["receipt_file"]["name"]);
    $targetFilePath = $targetDir . $orderId . "_" . time() . "_" . $fileName; // Unique filename
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    // Allow certain file formats
    $allowTypes = array('jpg', 'png', 'jpeg', 'pdf');
    if (in_array($fileType, $allowTypes)) {
        // Upload file to server
        if (move_uploaded_file($_FILES["receipt_file"]["tmp_name"], $targetFilePath)) {
            // Update or insert into payment_receipts table
            // Check if a receipt already exists for this order
            $checkStmt = $conn->prepare("SELECT receipt_id FROM payment_receipts WHERE order_id = ?");
            $checkStmt->bind_param("i", $orderId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();

            if ($checkResult->num_rows > 0) {
                // Update existing receipt entry
                $updateStmt = $conn->prepare("UPDATE payment_receipts SET file_path = ?, uploaded_at = CURRENT_TIMESTAMP WHERE order_id = ?");
                $updateStmt->bind_param("si", $targetFilePath, $orderId);
                if ($updateStmt->execute()) {
                    $message = "✅ Receipt updated successfully!";
                } else {
                    $message = "Error updating receipt in database: " . $updateStmt->error;
                }
                $updateStmt->close();
            } else {
                // Insert new receipt entry
                $insertStmt = $conn->prepare("INSERT INTO payment_receipts (order_id, file_path) VALUES (?, ?)");
                $insertStmt->bind_param("is", $orderId, $targetFilePath);
                if ($insertStmt->execute()) {
                    $message = "✅ Receipt uploaded and recorded successfully!";
                } else {
                    $message = "Error inserting receipt into database: " . $insertStmt->error;
                }
                $insertStmt->close();
            }
            $checkStmt->close();

        } else {
            $message = "Error uploading your file.";
        }
    } else {
        $message = "Sorry, only JPG, JPEG, PNG, & PDF files are allowed.";
    }
}

display_page: // Label for goto statement
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Payment Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-lg shadow-md max-w-md w-full">
        <h1 class="text-3xl font-bold text-orange-500 mb-6 text-center">Upload Payment Receipt</h1>

        <?php if (!empty($message)): ?>
            <div class="p-4 mb-4 text-sm rounded-lg
                <?php echo strpos($message, '✅') !== false ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>" role="alert">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($order): ?>
            <div class="order-summary bg-gray-50 p-4 rounded-md mb-6 border border-gray-200">
                <h3 class="text-xl font-semibold text-gray-800 mb-3">Order Details</h3>
                <p class="text-gray-700 mb-1"><strong>Order ID:</strong> <span class="font-semibold"><?= htmlspecialchars($orderId) ?></span></p>
                <p class="text-gray-700 mb-1"><strong>Name:</strong> <span class="font-semibold"><?= htmlspecialchars($order['fullname']) ?></span></p>
                <p class="text-gray-700 mb-1"><strong>Shipping Address:</strong> <span class="font-semibold"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></span></p>
                <p class="text-gray-700 mb-1"><strong>Payment Method:</strong> <span class="font-semibold"><?= htmlspecialchars($order['payment_method']) ?></span></p>

                <h4 class="text-lg font-semibold text-gray-800 mt-4 mb-2">Ordered Items:</h4>
                <ul class="list-disc list-inside text-gray-700 mb-2">
                    <?php if (!empty($orderItems)): ?>
                        <?php foreach ($orderItems as $item): ?>
                            <li><?= htmlspecialchars($item['item_name']) ?> (x<?= htmlspecialchars($item['quantity']) ?>) - RM <?= number_format($item['price'] * $item['quantity'], 2) ?></li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No items found for this order.</li>
                    <?php endif; ?>
                </ul>

                <p class="text-gray-700 font-bold text-lg mt-3">Total Price: <span class="text-orange-600">RM <?= number_format($order['total_price'], 2) ?></span></p>
                <p class="text-gray-700 mb-1"><strong>Order Status:</strong> <span class="font-semibold"><?= htmlspecialchars($order['order_status']) ?></span></p>
            </div>

            <form action="upload_receipt.php" method="POST" enctype="multipart/form-data" class="mt-6">
                <input type="hidden" name="order_id" value="<?= htmlspecialchars($orderId) ?>">

                <div class="mb-4">
                    <label for="receipt_file" class="block text-gray-700 text-sm font-bold mb-2">Select Receipt File (JPG, PNG, PDF):</label>
                    <input type="file" name="receipt_file" id="receipt_file" class="block w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 cursor-pointer focus:outline-none" required>
                </div>

                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 px-4 rounded-md focus:outline-none focus:shadow-outline w-full transition duration-300 ease-in-out">
                    Upload Receipt
                </button>
            </form>
        <?php else: ?>
            <p class="text-gray-700 text-center">Please provide a valid Order ID to upload a receipt.</p>
            <p class="text-gray-500 text-center text-sm mt-2">Example: `upload_receipt.php?order_id=123`</p>
        <?php endif; ?>

        <div class="mt-6 text-center">
            <a href='viewcart.php' class="text-orange-500 hover:text-orange-600 text-sm font-semibold">Back to Cart</a>
        </div>
    </div>

    <?php
    // Temporary debug output - REMOVE IN PRODUCTION
    if (isset($_GET['order_id'])) {
        echo '<pre class="fixed bottom-0 left-0 bg-gray-800 text-white p-4 text-xs z-50">';
        echo 'Debug Order Items for Order ID: ' . htmlspecialchars($orderId) . "\n";
        var_dump($orderItems);
        echo '</pre>';
    }
    ?>

</body>
</html>
