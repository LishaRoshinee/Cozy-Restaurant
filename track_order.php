<?php
// Enable error reporting for development purposes.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Start session for consistency, though not strictly needed for public tracking

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

// Establish database connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$orders = []; // Will hold the single order if found
$message = '';
$trackOrderId = null;

// Check if an order_id was provided via GET request
if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
    $trackOrderId = (int)$_GET['order_id']; // Sanitize to integer for security

    // Fetch the specific order by order_id
    $stmtOrders = $conn->prepare("SELECT order_id, fullname, shipping_address, payment_method, payment_status, order_status, total_price, order_time FROM orders WHERE order_id = ?");
    $stmtOrders->bind_param("i", $trackOrderId);
    $stmtOrders->execute();
    $resultOrders = $stmtOrders->get_result();

    if ($resultOrders->num_rows > 0) {
        $orderRow = $resultOrders->fetch_assoc();
        $currentOrderId = $orderRow['order_id'];
        $orderItems = [];

        // Fetch items for this specific order
        $stmtItems = $conn->prepare("SELECT oi.quantity, mi.item_name, oi.price
                                      FROM order_items oi
                                      JOIN menu_items mi ON oi.item_id = mi.item_id
                                      WHERE oi.order_id = ?");
        $stmtItems->bind_param("i", $currentOrderId);
        $stmtItems->execute();
        $itemsResult = $stmtItems->get_result();
        while ($itemRow = $itemsResult->fetch_assoc()) {
            $orderItems[] = $itemRow;
        }
        $stmtItems->close();

        $orderRow['items'] = $orderItems; // Add items array to the order row
        $orders[] = $orderRow; // Add the complete order (with items) to the orders array
    } else {
        $message = "Sorry, no order found with Order ID: <strong>" . htmlspecialchars($trackOrderId) . "</strong>. Please check the ID and try again.";
    }
    $stmtOrders->close();

} else {
    $message = "Please enter an Order ID to track your order.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Track Your Order - MyRestaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet" />
    <style>
        /* Custom styles to enhance Tailwind */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f7f3ed; /* Soft cream background */
            background-image: url('images/bgrestaurant.jpg'); /* Your background image */
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .main-container {
            background: rgba(255, 255, 255, 0.95); /* Slightly transparent white */
            padding: 2.5rem; /* Increased padding */
            border-radius: 1rem; /* More rounded corners */
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15); /* Softer, larger shadow */
            max-width: 800px; /* Wider max-width for order list */
            width: 100%;
            animation: fadeIn 0.5s ease-out; /* Simple fade-in animation */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h1 {
            font-family: 'Playfair Display', serif; /* A more elegant font for headings */
            color: #ff6f00; /* Primary orange */
            font-size: 2.5rem; /* Larger heading */
            text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .order-card {
            background-color: #ffffff; /* White background for each order card */
            border: 1px solid #eee;
            border-radius: 0.75rem; /* Rounded corners for cards */
            padding: 1.5rem;
            margin-bottom: 1.5rem; /* Space between cards */
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08); /* Subtle shadow for cards */
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .order-status-badge {
            padding: 0.35rem 0.8rem;
            border-radius: 9999px; /* Fully rounded pills */
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .order-details p strong {
            color: #4a4a4a; /* Darker text for labels */
        }

        .order-items-list {
            list-style-type: disc;
            padding-left: 1.25rem;
        }

        .order-items-list li {
            margin-bottom: 0.3rem;
            line-height: 1.5;
        }

        /* Button styling */
        .btn-primary {
            background: linear-gradient(to right, #ff8a00, #ff6f00); /* Orange gradient */
            color: white;
            border: none;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(255, 111, 0, 0.3);
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: linear-gradient(to right, #ff6f00, #e65c00);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 111, 0, 0.4);
        }
        
        .btn-secondary {
            background: #6B7280; /* Gray color */
            color: white;
            border: none;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #4B5563; /* Darker gray on hover */
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        /* Message styling */
        .info-message {
            background-color: #e0f2f7; /* Light blue background */
            border-left: 4px solid #0288d1; /* Blue border */
            color: #01579b; /* Darker blue text */
            padding: 1rem;
            border-radius: 0.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 1rem;
        }

        .error-message {
            background-color: #fee2e2; /* Light red background */
            border-left: 4px solid #dc2626; /* Red border */
            color: #991b1b; /* Darker red text */
            padding: 1rem;
            border-radius: 0.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 1rem;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-container {
                padding: 1.5rem;
            }
            h1 {
                font-size: 2rem;
            }
            .order-card {
                padding: 1rem;
            }
            .order-card h3 {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body class="flex flex-col items-center py-8">

    <div class="main-container">
        <h1 class="text-center">Track Your Order</h1>

        <?php if (!empty($message)): ?>
            <div class="<?= empty($orders) ? 'error-message' : 'info-message' ?> mb-6">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($orders)): ?>
            <div class="space-y-6">
                <?php foreach ($orders as $order): // There should only be one order here ?>
                    <div class="order-card">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-xl font-semibold text-gray-800 mb-1">Order #<?= htmlspecialchars($order['order_id']) ?></h3>
                                <p class="text-gray-600 text-sm">Placed on: <?= htmlspecialchars(date('F j, Y, g:i a', strtotime($order['order_time']))) ?></p>
                            </div>
                            <div>
                                <?php
                                // Define colors for order status badges
                                $statusColors = [
                                    'Pending' => 'bg-yellow-200 text-yellow-800',
                                    'Processing' => 'bg-blue-200 text-blue-800',
                                    'Completed' => 'bg-green-200 text-green-800',
                                    'Cancelled' => 'bg-red-200 text-red-800',
                                ];
                                $orderStatusClass = $statusColors[$order['order_status']] ?? 'bg-gray-200 text-gray-800';

                                // Colors for payment status badges
                                $paymentColors = [
                                    'Paid' => 'bg-green-300 text-green-900',
                                    'Pending' => 'bg-yellow-300 text-yellow-900',
                                    'Failed' => 'bg-red-300 text-red-900',
                                ];
                                $paymentStatusClass = $paymentColors[$order['payment_status']] ?? 'bg-gray-300 text-gray-700';
                                ?>
                                <span class="order-status-badge <?= $orderStatusClass ?>">
                                    <?= htmlspecialchars($order['order_status']) ?>
                                </span>
                                <br/>
                                <span class="order-status-badge mt-1 <?= $paymentStatusClass ?>">
                                    Payment: <?= htmlspecialchars($order['payment_status']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-details mb-3">
                            <p><strong>Customer:</strong> <?= htmlspecialchars($order['fullname']) ?></p>
                            <p><strong>Shipping Address:</strong> <?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                            <p><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                        </div>

                        <div>
                            <h4 class="font-semibold mb-1">Items:</h4>
                            <ul class="order-items-list">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li>
                                        <?= htmlspecialchars($item['item_name']) ?> x<?= (int)$item['quantity'] ?> - RM <?= number_format($item['price'], 2) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="mt-4 text-right font-semibold text-lg">
                            Total: RM <?= number_format($order['total_price'], 2) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-8 text-center">
            <a href='index.php' class="btn-secondary">← Back to Home</a>
        </div>
    </div>

</body>
</html>