<?php
session_start(); 

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$back_to_menu_link = "menu.php"; 
if (isset($_SESSION['current_table_id']) && !isset($_SESSION['staff_assisting_order'])) { // If customer was on a table menu
    $back_to_menu_link = "menu.php?table_id=" . $_SESSION['current_table_id'];
}

// Determine mode:
// Mode 1: Staff is logged in AND NOT currently in 'staff_assisting_order' mode (meaning they built a general cart)
$is_staff_general_cart_mode = (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'staff' && 
                               !(isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true));

// Mode 2: Staff IS assisting a specific table order (should have gone to staff_confirm_table_order.php)
// This is a fallback / defensive check. If they land here, redirect them.
if (isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true && isset($_SESSION['current_table_id'])) {
    header('Location: staff_confirm_table_order.php');
    exit();
}

// Mode 3: Customer or Guest
// $is_customer_mode = !$is_staff_general_cart_mode; (implicitly)

$tables_for_staff_select = [];
if ($is_staff_general_cart_mode) {
    $table_result = $conn->query("SELECT table_id, table_number FROM tables WHERE status = 'available' OR status = 'occupied' ORDER BY table_number ASC"); // Show available/occupied tables
    if ($table_result) {
        while($row = $table_result->fetch_assoc()) {
            $tables_for_staff_select[] = $row;
        }
    }
}

$error_message = '';
$success_message = '';

// Handle POST for staff sending order from this page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_staff_general_cart_mode && isset($_POST['action']) && $_POST['action'] == 'staff_send_to_kitchen_from_cart') {
    $cart_json = $_POST['cart_data_staff'] ?? '[]';
    $cart = json_decode($cart_json, true);
    $selected_table_id = isset($_POST['selected_table_id']) ? (int)$_POST['selected_table_id'] : null;
    $customer_name_notes_staff = trim($_POST['customer_name_notes_staff'] ?? '');
    $staff_id = $_SESSION['user_id'];

    if (empty($cart)) {
        $error_message = "Cart is empty.";
    } elseif (!$selected_table_id) {
        $error_message = "Please select a table number.";
    } else {
        // Verify selected table exists
        $verify_table_stmt = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
        $verify_table_stmt->bind_param("i", $selected_table_id);
        $verify_table_stmt->execute();
        $verify_table_result = $verify_table_stmt->get_result();
        if ($verify_table_result->num_rows == 0) {
            $error_message = "Invalid table selected.";
        } else {
            $table_details = $verify_table_result->fetch_assoc();
            $table_number_for_order = $table_details['table_number'];

            $totalPrice = 0;
            foreach ($cart as $item) {
                $totalPrice += (float)$item['price'] * (int)$item['qty'];
            }

            $order_type = 'walk-in';
            $payment_method = 'Pending Table Payment';
            $payment_status = 'Unpaid';
            $order_status = 'Pending';
            $final_customer_name = !empty($customer_name_notes_staff) ? $customer_name_notes_staff : "Guest Table " . htmlspecialchars($table_number_for_order);

            $conn->begin_transaction();
            try {
                $stmt_order = $conn->prepare("INSERT INTO orders (user_id, table_id, staff_id_assisted, order_type, fullname, total_price, payment_method, payment_status, order_status) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt_order) throw new Exception("Order prepare failed: " . $conn->error);
                
                $stmt_order->bind_param("iisssdss", $selected_table_id, $staff_id, $order_type, $final_customer_name, $totalPrice, $payment_method, $payment_status, $order_status);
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

                $_SESSION['staff_order_success'] = "Order #{$orderId} for Table {$table_number_for_order} sent to kitchen successfully!";
                echo "<script>localStorage.removeItem('cart'); window.location.href = 'staff_dashboard.php?order_placed={$orderId}';</script>";
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Error placing order: " . $e->getMessage();
            }
        }
        $verify_table_stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?= $is_staff_general_cart_mode ? "Staff - Assign Cart to Table" : "Your Cart" ?></title>
    <style>
        /* --- NO CSS CHANGES NEEDED FROM PREVIOUS viewcart.php --- */
        /* Reset some styles */
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #fff8f0;
            margin: 0;
            padding: 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            color: #333;

            background: url('images/bgrestaurant.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
        }
        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(255, 248, 240, 0.75);
            z-index: -1;
        }

        .back-btn {
            align-self: flex-start;
            margin-bottom: 20px;
            background-color: #ff6f00;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(255, 111, 0, 0.3);
            text-decoration: none;
            transition: background-color 0.3s ease;
            user-select: none;
        }
        .back-btn:hover {
            background-color: #ff9100;
        }

        h1 {
            color: #ff6f00;
            margin-bottom: 40px;
            font-weight: 700;
            font-size: 2.8rem;
            text-align: center;
            text-shadow: 1px 1px 3px rgba(255,111,0,0.3);
        }
        table {
            width: 90%;
            max-width: 900px;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 6px 15px rgba(255, 111, 0, 0.25);
            background-color: #fff;
        }
        th, td {
            padding: 18px 15px;
            text-align: center;
            border-bottom: 1px solid #eee;
            font-size: 1rem;
            transition: background-color 0.3s ease;
        }
        th {
            background: linear-gradient(90deg, #ff6f00, #ffa500);
            color: white;
            font-weight: 600;
            letter-spacing: 1px;
        }
        tbody tr:hover:not(.total-row) {
            background-color: #fff3e0;
        }
        td input[type="number"] {
            width: 60px;
            padding: 6px 8px;
            font-size: 1rem;
            border: 1.5px solid #ff6f00;
            border-radius: 5px;
            text-align: center;
            transition: border-color 0.3s ease;
        }
        td input[type="number"]:focus {
            outline: none;
            border-color: #ffa500;
            box-shadow: 0 0 6px #ff6f00aa;
        }
        .remove-btn {
            background-color: crimson;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease;
            user-select: none;
        }
        .remove-btn:hover {
            background-color: #b00020;
        }
        .btns {
            margin-top: 30px;
            width: 90%;
            max-width: 900px;
            display: flex;
            justify-content: center;
            gap: 25px;
        }
        .clear-btn, .action-btn { /* General action button class */
            background-color: #ff6f00;
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            cursor: pointer;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(255, 111, 0, 0.3);
            transition: background-color 0.3s ease;
            user-select: none;
            flex: 1;
            max-width: 280px; /* Adjusted for potentially longer text */
        }
        .clear-btn { background-color: #6c757d; max-width: 180px; } /* Gray for clear */
        .clear-btn:hover { background-color: #5a6268; }
        .action-btn:hover { background-color: #e65c00; } /* Darker orange for main action */

        .total-row {
            font-weight: 700;
            font-size: 1.2rem;
            background-color: #fff3e0;
            color: #ff6f00;
        }

        /* Staff specific form styling */
        .staff-order-form {
            margin-top: 25px;
            padding: 20px;
            background-color: #fffaf0;
            border: 1px solid #ffe0b2;
            border-radius: 8px;
            width: 90%;
            max-width: 900px;
        }
        .staff-order-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        .staff-order-form select, .staff-order-form input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }


        /* Modal styles */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal {
            background: white;
            border-radius: 12px;
            padding: 30px 40px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.25);
            max-width: 400px;
            text-align: center;
        }
        .modal h2 {
            margin-bottom: 20px;
            color: #ff6f00;
            font-weight: 700;
            font-size: 1.6rem;
        }
        .modal p {
            margin-bottom: 30px;
            font-size: 1.1rem;
            color: #444;
        }
        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .modal-buttons button {
            padding: 10px 26px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 1rem;
            user-select: none;
            transition: background-color 0.3s ease;
        }
        .btn-confirm {
            background-color: #ff6f00;
            color: white;
            box-shadow: 0 4px 12px rgba(255, 111, 0, 0.4);
        }
        .btn-confirm:hover {
            background-color: #ffa500;
        }
        .btn-cancel {
            background-color: #ccc;
            color: #333;
        }
        .btn-cancel:hover {
            background-color: #bbb;
        }
    </style>
</head>
<body>

<a href="<?= htmlspecialchars($back_to_menu_link) ?>" class="back-btn" aria-label="Back to menu">← Back to Menu</a>

<h1><?= $is_staff_general_cart_mode ? "Staff - Assign Cart to Table" : "Your Cart" ?></h1>

<?php if ($error_message && $is_staff_general_cart_mode): ?>
    <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; width: 90%; max-width: 900px;">
        <strong>Error:</strong> <?= htmlspecialchars($error_message) ?>
    </div>
<?php endif; ?>


<table id="cart-table" aria-label="Shopping cart items">
    <thead>
        <tr>
            <th scope="col">Item Name</th>
            <th scope="col">Price (RM)</th>
            <th scope="col">Quantity</th>
            <th scope="col">Subtotal (RM)</th>
            <th scope="col">Action</th>
        </tr>
    </thead>
    <tbody>
        <!-- Cart items injected here by JS -->
    </tbody>
</table>

<?php if ($is_staff_general_cart_mode): ?>
    <form id="staffOrderForm" method="POST" action="viewcart.php" class="staff-order-form">
        <input type="hidden" name="action" value="staff_send_to_kitchen_from_cart">
        <input type="hidden" name="cart_data_staff" id="cart_data_staff_hidden">

        <div>
            <label for="selected_table_id">Select Table Number *</label>
            <select name="selected_table_id" id="selected_table_id" required>
                <option value="">-- Choose a Table --</option>
                <?php foreach ($tables_for_staff_select as $table): ?>
                    <option value="<?= $table['table_id'] ?>"><?= htmlspecialchars($table['table_number']) ?></option>
                <?php endforeach; ?>
                 <?php if (empty($tables_for_staff_select)): ?>
                    <option value="" disabled>No tables available/configured</option>
                <?php endif; ?>
            </select>
        </div>
        <div>
            <label for="customer_name_notes_staff">Customer Name / Notes (Optional)</label>
            <input type="text" name="customer_name_notes_staff" id="customer_name_notes_staff" placeholder="e.g., John Doe / No onions">
        </div>
        <div class="btns">
            <button type="button" class="clear-btn" onclick="clearCart()">🗑️ Clear Cart</button>
            <button type="submit" class="action-btn" id="staffSendToKitchenBtn">➡️ Send Order to Kitchen</button>
        </div>
    </form>
<?php else: // Customer Mode ?>
    <div class="btns">
        <button class="clear-btn" onclick="clearCart()">🗑️ Clear Cart</button>
        <button class="action-btn" onclick="showCheckoutConfirmModal()">✅ Proceed to Checkout</button>
    </div>
<?php endif; ?>


<!-- Modal for CUSTOMER checkout confirmation -->
<div id="checkout-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-desc">
    <div class="modal">
        <h2 id="modal-title">Confirm Checkout</h2>
        <p id="modal-desc">Are you sure you want to proceed to checkout?</p>
        <div class="modal-buttons">
            <button class="btn-confirm" onclick="proceedToCustomerCheckout()">Confirm</button>
            <button class="btn-cancel" onclick="hideCheckoutConfirmModal()">Cancel</button>
        </div>
    </div>
</div>

<script>
function loadCart() {
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    const tbody = document.querySelector("#cart-table tbody");
    const isStaffMode = <?php echo json_encode($is_staff_general_cart_mode); ?>;
    tbody.innerHTML = ""; 

    let total = 0;

    if (cart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="font-style: italic; color: #888; padding: 20px;">Your cart is empty.</td></tr>';
        if (isStaffMode) {
            document.getElementById('staffSendToKitchenBtn').disabled = true;
            document.getElementById('cart_data_staff_hidden').value = JSON.stringify([]);
        } else {
            document.querySelector('.action-btn[onclick="showCheckoutConfirmModal()"]').disabled = true;
        }
        return;
    }
    
    // Enable buttons if cart is not empty
    if (isStaffMode) {
        document.getElementById('staffSendToKitchenBtn').disabled = false;
    } else {
        const checkoutBtn = document.querySelector('.action-btn[onclick="showCheckoutConfirmModal()"]');
        if (checkoutBtn) checkoutBtn.disabled = false;
    }


    cart.forEach((item, index) => { 
        const subtotal = item.qty * item.price;
        total += subtotal;

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${item.name}</td>
            <td class="text-right">RM ${item.price.toFixed(2)}</td>
            <td>
                <input type="number" value="${item.qty}" min="1" onchange="updateQty(${index}, this.value)" aria-label="Quantity for ${item.name}">
            </td>
            <td class="text-right">RM ${subtotal.toFixed(2)}</td>
            <td><button class="remove-btn" onclick="removeItem(${index})" aria-label="Remove ${item.name} from cart">Remove</button></td>
        `;
        tbody.appendChild(row);
    });

    const totalRow = document.createElement('tr');
    totalRow.classList.add('total-row');
    totalRow.innerHTML = `
        <td colspan="3" style="text-align:right; font-weight: bold;">Total:</td>
        <td class="text-right" style="font-weight: bold;">RM ${total.toFixed(2)}</td>
        <td></td>
    `;
    tbody.appendChild(totalRow);

    if (isStaffMode) {
        document.getElementById('cart_data_staff_hidden').value = JSON.stringify(cart);
    }
}

function removeItem(itemIndex) { 
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    if (cart[itemIndex]) {
        cart.splice(itemIndex, 1);
        localStorage.setItem('cart', JSON.stringify(cart));
        loadCart();
    }
}

function updateQty(itemIndex, newQty) { 
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    newQty = parseInt(newQty);
    if (isNaN(newQty) || newQty <= 0) {
        loadCart(); 
        return;
    }
    if (cart[itemIndex]) {
        cart[itemIndex].qty = newQty;
        localStorage.setItem('cart', JSON.stringify(cart));
        loadCart();
    }
}

function clearCart() {
    if (confirm("Are you sure you want to clear the cart?")) {
        localStorage.removeItem('cart');
        loadCart();
    }
}

// --- Customer Specific Functions ---
function showCheckoutConfirmModal() { 
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    if (cart.length === 0) {
        alert("Your cart is empty.");
        return;
    }
    document.getElementById('checkout-modal').style.display = 'flex';
}

function hideCheckoutConfirmModal() { 
    document.getElementById('checkout-modal').style.display = 'none';
}

function proceedToCustomerCheckout() { 
    hideCheckoutConfirmModal();
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    if (cart.length === 0) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'checkout.php'; 

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'cart';
    input.value = JSON.stringify(cart);

    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

// --- Staff Specific: Event listener for staff form ---
const staffOrderForm = document.getElementById('staffOrderForm');
if (staffOrderForm) {
    staffOrderForm.addEventListener('submit', function(event) {
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        document.getElementById('cart_data_staff_hidden').value = JSON.stringify(cart);
        if (cart.length === 0) {
            alert("Cart is empty. Please add items first.");
            event.preventDefault(); // Prevent form submission
            return false;
        }
        // Basic validation for table selection can be added here if needed, though 'required' attribute handles it.
    });
}

window.onload = loadCart;
</script>
</body>
</html>