<?php
session_start();

// Protect this page - only for logged-in staff assisting an order
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'staff' || 
    !isset($_SESSION['staff_assisting_order']) || $_SESSION['staff_assisting_order'] !== true ||
    !isset($_SESSION['current_table_id'])) {
    
    // If not properly in staff assist mode, redirect
    unset($_SESSION['staff_assisting_order']); // Clear flag
    unset($_SESSION['current_table_id']);
    header("Location: staff_dashboard.php?error=invalid_access_to_confirm");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$table_id = $_SESSION['current_table_id'];
$staff_id = $_SESSION['user_id'];
$staff_name = $_SESSION['full_name'];

// Get table number
$table_number = "Unknown";
$stmt_table = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
if ($stmt_table) {
    $stmt_table->bind_param("i", $table_id);
    $stmt_table->execute();
    $result_table = $stmt_table->get_result();
    if ($row_table = $result_table->fetch_assoc()) {
        $table_number = $row_table['table_number'];
    }
    $stmt_table->close();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'send_to_kitchen') {
    $cart_json = $_POST['cart_data'] ?? '[]';
    $cart = json_decode($cart_json, true);
    $customer_name_notes = trim($_POST['customer_name_notes'] ?? '');

    if (empty($cart)) {
        $error_message = "Cart is empty. Please add items before sending to kitchen.";
    } else {
        $totalPrice = 0;
        foreach ($cart as $item) {
            $totalPrice += (float)$item['price'] * (int)$item['qty'];
        }

        $order_type = 'walk-in';
        // For staff-assisted orders, payment method and status are typically handled post-order by counter/waiter
        $payment_method = 'Pending Table Payment'; 
        $payment_status = 'Unpaid';
        $order_status = 'Pending'; // Or 'In Progress'

        $final_customer_name = !empty($customer_name_notes) ? $customer_name_notes : "Guest Table " . htmlspecialchars($table_number);

        $conn->begin_transaction();
        try {
            // user_id in orders table can be NULL for guest, or staff_id if you prefer. staff_id_assisted is key.
            $stmt_order = $conn->prepare("INSERT INTO orders (user_id, table_id, staff_id_assisted, order_type, fullname, total_price, payment_method, payment_status, order_status) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt_order) throw new Exception("Order prepare failed: " . $conn->error);
            
            $stmt_order->bind_param("iisssdss", $table_id, $staff_id, $order_type, $final_customer_name, $totalPrice, $payment_method, $payment_status, $order_status);
            if (!$stmt_order->execute()) throw new Exception("Order execute failed: " . $stmt_order->error);
            $orderId = $stmt_order->insert_id;
            $stmt_order->close();

            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)");
            if (!$stmt_item) throw new Exception("Order item prepare failed: " . $conn->error);
            foreach ($cart as $item) {
                $stmt_item->bind_param("iiid", $orderId, $item['id'], $item['qty'], $item['price']);
                if (!$stmt_item->execute()) throw new Exception("Order item execute failed for item ID " . $item['id'] . ": " . $stmt_item->error);
            }
            $stmt_item->close();

            $conn->commit();

            // Clear session flags and cart from local storage (via JS after redirect)
            unset($_SESSION['current_table_id']);
            unset($_SESSION['staff_assisting_order']);
            
            $_SESSION['staff_order_success'] = "Order #{$orderId} for Table {$table_number} sent to kitchen successfully!";
             // Redirect to dashboard or orders page, pass success message
            echo "<script>localStorage.removeItem('cart'); window.location.href = 'staff_dashboard.php?order_placed={$orderId}';</script>";
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error placing order: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Order for Table <?= htmlspecialchars($table_number) ?> - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f7f3ed; }
        .container { max-width: 800px; margin: 30px auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        h1, h2 { font-family: 'Playfair Display', serif; color: #ff6f00; }
        th, td { padding: 10px 8px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background-color: #fff8f0; color: #d14900; }
        .total-row td { font-weight: bold; font-size: 1.1em; background-color: #fff3e0; }
        .btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; transition: background-color 0.3s; text-decoration: none; display: inline-block; }
        .btn-primary { background-color: #ff6f00; color: white; }
        .btn-primary:hover { background-color: #e65c00; }
        .btn-secondary { background-color: #6c757d; color: white; }
        .btn-secondary:hover { background-color: #5a6268; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-danger:hover { background-color: #c82333; }
        input[type="number"] { width: 60px; padding: 5px; border: 1px solid #ccc; border-radius: 4px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl">Confirm Order for Table <?= htmlspecialchars($table_number) ?></h1>
            <p>Staff: <?= htmlspecialchars($staff_name) ?></p>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <h2 class="text-2xl mb-4">Order Summary</h2>
        <table class="min-w-full bg-white mb-6" id="staff-cart-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Price (RM)</th>
                    <th>Qty</th>
                    <th>Subtotal (RM)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <!-- Cart items will be loaded by JavaScript -->
                <tr><td colspan="5" class="text-center py-4">Loading cart...</td></tr>
            </tbody>
        </table>

        <form id="sendOrderForm" method="POST" action="staff_confirm_table_order.php">
            <input type="hidden" name="action" value="send_to_kitchen">
            <input type="hidden" name="cart_data" id="cart_data_hidden">

            <div class="mb-4">
                <label for="customer_name_notes" class="block text-sm font-medium text-gray-700 mb-1">Customer Name / Notes (Optional):</label>
                <input type="text" name="customer_name_notes" id="customer_name_notes" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-orange-500 focus:border-orange-500 sm:text-sm" placeholder="e.g., John Doe / No onions">
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="menu.php?table_id=<?= $table_id ?>" class="btn btn-secondary">← Back to Menu / Add More</a>
                <button type="submit" class="btn btn-primary text-lg px-8 py-3">Send to Kitchen →</button>
            </div>
        </form>
    </div>

    <script>
        function loadStaffCart() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const tbody = document.querySelector("#staff-cart-table tbody");
            tbody.innerHTML = ""; // Clear previous content

            let grandTotal = 0;

            if (cart.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">Cart is empty. Please go back to menu to add items.</td></tr>';
                document.getElementById('cart_data_hidden').value = JSON.stringify([]);
                return;
            }

            cart.forEach((item, index) => {
                const subtotal = item.qty * item.price;
                grandTotal += subtotal;
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${item.name}</td>
                    <td class="text-right">${item.price.toFixed(2)}</td>
                    <td>
                        <input type="number" value="${item.qty}" min="1" onchange="updateStaffCartQty(${index}, this.value)">
                    </td>
                    <td class="text-right">${subtotal.toFixed(2)}</td>
                    <td><button class="btn btn-danger btn-sm py-1 px-2 text-xs" onclick="removeStaffCartItem(${index})">Remove</button></td>
                `;
                tbody.appendChild(row);
            });

            const totalRow = document.createElement('tr');
            totalRow.classList.add('total-row');
            totalRow.innerHTML = `
                <td colspan="3" class="text-right font-bold">Grand Total:</td>
                <td class="text-right font-bold">${grandTotal.toFixed(2)}</td>
                <td></td>
            `;
            tbody.appendChild(totalRow);

            // Update hidden input for form submission
            document.getElementById('cart_data_hidden').value = JSON.stringify(cart);
        }

        function updateStaffCartQty(itemIndex, newQty) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            newQty = parseInt(newQty);

            if (isNaN(newQty) || newQty < 1) {
                // alert("Quantity must be at least 1."); // Or just reload
                loadStaffCart(); // Revert to original if invalid
                return;
            }
            if (cart[itemIndex]) {
                cart[itemIndex].qty = newQty;
                localStorage.setItem('cart', JSON.stringify(cart));
                loadStaffCart();
            }
        }

        function removeStaffCartItem(itemIndex) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            if (cart[itemIndex]) {
                cart.splice(itemIndex, 1); // Remove item by index
                localStorage.setItem('cart', JSON.stringify(cart));
                loadStaffCart();
            }
        }

        document.addEventListener('DOMContentLoaded', loadStaffCart);
        
        // Attach event listener to form to ensure cart_data is up-to-date on submit
        // This is a fallback, good practice to ensure it's always current.
        const sendOrderForm = document.getElementById('sendOrderForm');
        if (sendOrderForm) {
            sendOrderForm.addEventListener('submit', function() {
                const cart = JSON.parse(localStorage.getItem('cart')) || [];
                document.getElementById('cart_data_hidden').value = JSON.stringify(cart);
            });
        }
    </script>
</body>
</html>