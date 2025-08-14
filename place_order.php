<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name'], $_POST['shipping_address'], $_POST['payment_method'], $_POST['cart'])) {
    $fullname = trim($_POST['fullname']);
    $address = trim($_POST['shipping_address']);
    $payment = $_POST['payment_method'];
    $orderType = $_POST['order_type'] ?? 'online';
    $userId = $_SESSION['user_id'] ?? NULL;
    $cart = json_decode($_POST['cart'], true);

    // Credit card fields
    $cardholder = $_POST['cardholder_name'] ?? NULL;
    $cardnum = $_POST['card_number'] ?? NULL;
    $cvv = $_POST['cvv'] ?? NULL;

    // Total calculation
    $totalPrice = 0;
    foreach ($cart as $item) {
        $totalPrice += $item['qty'] * $item['price'];
    }

    // Insert into orders
    $stmt = $conn->prepare("INSERT INTO orders (user_id, full_name, shipping_address, order_type, payment_method, total_price, cardholder_name, card_number, cvv) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssdsss", $userId, $fullname, $address, $orderType, $payment, $totalPrice, $cardholder, $cardnum, $cvv);
    $stmt->execute();
    $orderId = $stmt->insert_id;

    // Insert items
    $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($cart as $item) {
        $stmtItem->bind_param("iiid", $orderId, $item['id'], $item['qty'], $item['price']);
        $stmtItem->execute();
    }

    echo "<h2>✅ Order placed successfully!</h2>";
    echo "<p>Order ID: <strong>$orderId</strong></p>";
    echo "<a href='viewcart.php'>Back to Cart</a>";
    echo "<script>localStorage.removeItem('cart');</script>";
    exit();
}
?>
