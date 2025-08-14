<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get order_id from URL, validate
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die("Invalid order ID.");
}
$order_id = (int)$_GET['order_id'];

$message = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Here we expect items data from form. For simplicity, let's accept JSON input:
    $items_json = $_POST['items_json'] ?? '';
    $items = json_decode($items_json, true);

    if (!is_array($items) || count($items) == 0) {
        $message = "Please provide valid order items in JSON format.";
    } else {
        // Start transaction for data integrity
        $conn->begin_transaction();

        try {
            $total_price = 0;

            // Delete any existing order_items for this order (in case of re-submission)
            $conn->query("DELETE FROM order_items WHERE order_id = $order_id");

            // Prepare insert statement for order_items
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($items as $item) {
                // Validate item array keys
                if (!isset($item['item_id'], $item['quantity'], $item['price'])) {
                    throw new Exception("Invalid item format.");
                }

                $item_id = (int)$item['item_id'];
                $quantity = (int)$item['quantity'];
                $price = (float)$item['price'];

                // Calculate subtotal for this item
                $subtotal = $quantity * $price;
                $total_price += $subtotal;

                $stmt->bind_param("iiid", $order_id, $item_id, $quantity, $price);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert order item: " . $stmt->error);
                }
            }

            // Update total_price and status in orders table
            $status = 'Completed'; // or 'In Progress' if you want a multi-stage flow
            $update_stmt = $conn->prepare("UPDATE orders SET total_price = ?, order_status = ? WHERE order_id = ?");
            $update_stmt->bind_param("dsi", $total_price, $status, $order_id);

            if (!$update_stmt->execute()) {
                throw new Exception("Failed to update order: " . $update_stmt->error);
            }

            $conn->commit();

            $message = "Payment successful! Your order #$order_id has been placed.";
            $success = true;

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error processing payment: " . $e->getMessage();
        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Payment for Order #<?php echo $order_id; ?></title>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .message { margin: 15px 0; padding: 10px; border-radius: 5px; }
    .success { background-color: #d4edda; color: #155724; }
    .error { background-color: #f8d7da; color: #721c24; }
    textarea { width: 100%; height: 150px; font-family: monospace; }
    label, button { display: block; margin-top: 10px; }
</style>
</head>
<body>

<h1>Payment for Order #<?php echo $order_id; ?></h1>

<?php if ($message !== ''): ?>
    <div class="message <?php echo $success ? 'success' : 'error'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if (!$success): ?>

<p>Please enter your order items as JSON array below.<br>
Example format:<br>
<pre>[
  {"item_id":1, "quantity":2, "price":10.50},
  {"item_id":3, "quantity":1, "price":15.00}
]</pre>
</p>

<form method="POST" action="">
    <label for="items_json">Order Items JSON *</label>
    <textarea id="items_json" name="items_json" required><?php echo htmlspecialchars($_POST['items_json'] ?? ''); ?></textarea>

    <button type="submit">Confirm Payment & Place Order</button>
</form>

<?php else: ?>

<p>Thank you for your order! You may now <a href="orders.php">view your orders</a>.</p>

<?php endif; ?>

</body>
</html>
