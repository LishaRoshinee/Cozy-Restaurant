<?php
$order_id = $_GET['order_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order Success</title>
</head>
<body>
<h1>Thank you for your order!</h1>
<?php if ($order_id): ?>
    <p>Your order ID is: <?= htmlspecialchars($order_id) ?></p>
<?php endif; ?>
</body>
</html>
