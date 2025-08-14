<?php
session_start(); // Ensure session is started for potential cart functionality

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch distinct categories for nav
$catSql = "SELECT DISTINCT item_category FROM menu_items WHERE is_available = 1 ORDER BY item_category";
$catResult = $conn->query($catSql);
$categories = [];
if ($catResult->num_rows > 0) {
    // Add "All" category at the beginning
    $categories[] = 'All';
    while ($catRow = $catResult->fetch_assoc()) {
        $categories[] = $catRow['item_category'];
    }
}

// Get selected category from URL, default to 'All' if not set or empty
$selectedCategory = $_GET['category'] ?? 'All';
if (!in_array($selectedCategory, $categories) && !empty($categories)) {
    $selectedCategory = 'All'; // Fallback to 'All' if category is invalid
} elseif (empty($categories)) {
    $selectedCategory = ''; // No categories exist
}


// Prepare SQL query for menu items based on selected category
$sql = "SELECT item_id, item_name, description, price, image_url FROM menu_items WHERE is_available = 1";
$params = [];
$types = "";

if ($selectedCategory !== 'All' && !empty($selectedCategory)) {
    $sql .= " AND item_category = ?";
    $params[] = $selectedCategory;
    $types = "s";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Menu</title>
    <style>
        /* Basic Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Body and Background Styling */
        body {
            font-family: 'Inter', sans-serif; /* Using Inter for a modern look */
            background: linear-gradient(to bottom, rgba(255, 248, 240, 0.9), rgba(255, 230, 200, 0.9)),
                        url('images/bgrestaurant.jpg') no-repeat center center/cover fixed;
            color: #333;
            line-height: 1.6;
            padding: 0; /* Remove body padding to allow full-width header/footer */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        

        /* Header Styling */
        header {
            background-color: #ff6f00; /* Primary orange */
            color: white;
            padding: 15px 30px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        header h1 {
            font-size: 2.5em;
            margin: 0;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
        }

        /* Main Content Area */
        main {
            flex-grow: 1; /* Allows main content to take available space */
            padding: 30px 20px; /* Padding for the main content */
            max-width: 1400px; /* Max width for content */
            margin: 0 auto; /* Center the content */
            width: 100%;
        }

        /* Category Dropdown Styling */
        .category-select-container {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
            padding: 15px 20px;
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border: 1px solid #f0f0f0;
        }

        .category-select {
            padding: 12px 20px;
            border: 2px solid #ff6f00; /* Orange border */
            border-radius: 8px; /* Rounded corners for dropdown */
            background-color: white;
            font-size: 1.1em;
            color: #333;
            appearance: none; /* Remove default arrow */
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%20viewBox%3D%220%200%20292.4%20292.4%22%3E%3Cpath%20fill%3D%22%23ff6f00%22%20d%3D%22M287%2C197.973c-3.613%2C3.613-7.89%2C5.42-12.837%2C5.42s-9.224-1.807-12.837-5.42L146.2%2C88.66L31.073%2C197.973c-3.613%2C3.613-7.89%2C5.42-12.837%2C5.42s-9.224-1.807-12.837-5.42c-7.226-7.226-7.226-18.924%2C0-26.15L133.363%2C6.427c7.226-7.226%2C18.924-7.226%2C26.15%2C0l120.487%2C165.396C294.226%2C179.049%2C294.226%2C190.747%2C287%2C197.973z%22%2F%3E%3C%2Fsvg%3E'); /* Custom SVG arrow */
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 15px;
            cursor: pointer;
            outline: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .category-select:hover {
            border-color: #e65c00;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px; /* Increased gap */
        }

        .menu-item {
            background: white;
            border-radius: 15px; /* More rounded corners */
            box-shadow: 0 8px 20px rgba(0,0,0,0.15); /* More pronounced shadow */
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            border: 1px solid #f0f0f0; /* Subtle border */
        }

        .menu-item:hover {
            transform: translateY(-8px); /* Lift effect on hover */
            box-shadow: 0 12px 30px rgba(0,0,0,0.25); /* Stronger shadow on hover */
        }

        .menu-item img {
            width: 100%;
            height: 200px; /* Slightly taller images */
            object-fit: cover; /* Ensure images cover the area */
            border-bottom: 1px solid #eee; /* Separator for image */
        }

        .menu-details {
            padding: 20px; /* Increased padding */
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between; /* Push price/controls to bottom */
        }

        .menu-details h3 {
            margin: 0 0 10px;
            color: #d14900; /* Richer orange for item names */
            font-size: 1.5em;
        }

        .menu-details p {
            margin: 0 0 15px; /* More space below description */
            color: #555;
            font-size: 0.95em;
            line-height: 1.4;
        }

        .price {
            font-weight: bold;
            color: #222;
            font-size: 1.2em;
            margin-top: auto; /* Push price to the bottom */
            margin-bottom: 15px;
        }

        .cart-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px; /* Space above controls */
        }

        input[type="number"] {
            width: 70px; /* Wider input for quantity */
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 8px; /* Rounded input */
            text-align: center;
            font-size: 1em;
        }

        button.add-cart {
            background-color: #ff6f00;
            color: white;
            padding: 8px 15px; /* Smaller padding */
            border: none;
            cursor: pointer;
            border-radius: 8px; /* Rounded button */
            font-weight: bold;
            font-size: 0.9em; /* Smaller font size */
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        button.add-cart:hover {
            background-color: #e65c00;
            transform: translateY(-1px);
        }

        /* Floating action buttons container */
        .floating-buttons-container {
            position: fixed;
            top: 20px; /* Adjust as needed */
            right: 20px; /* Adjust as needed */
            display: flex;
            flex-direction: column; /* Stack buttons vertically */
            gap: 15px; /* Space between buttons */
            z-index: 999;
        }

        .floating-button {
            width: 60px; /* Fixed width for circular button */
            height: 60px; /* Fixed height for circular button */
            border: none;
            border-radius: 50%; /* Circular shape */
            font-size: 1.8em; /* Larger icon size */
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            box-shadow: 0 6px 15px rgba(0,0,0,0.3); /* Stronger shadow */
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            position: relative; /* Needed for badge absolute positioning */
        }

        .floating-button:hover {
            transform: translateY(-3px) scale(1.05); /* Lift and slightly enlarge */
            box-shadow: 0 8px 20px rgba(0,0,0,0.4);
        }

        /* Specific button colors */
        .view-cart-btn {
            background-color: #4CAF50; /* A pleasant green for cart */
            color: white;
        }
        .view-cart-btn:hover {
            background-color: #45a049; /* Darker green on hover */
        }

        .order-history-btn {
            background-color: #007bff; /* A pleasant blue for order history */
            color: white;
            font-size: 1.5em; /* Slightly smaller icon to fit "History" */
        }
        .order-history-btn:hover {
            background-color: #0056b3; /* Darker blue on hover */
        }


        /* Cart Badge Styling */
        .cart-badge {
            background-color: #f44336; /* Red color for notification */
            color: white;
            border-radius: 50%; /* Circular shape */
            min-width: 24px;
            height: 24px;
            padding: 0; /* Remove padding as flex will center content */
            font-size: 0.75em; /* Slightly smaller font for better fit */
            font-weight: bold;
            position: absolute; /* Position relative to the button */
            top: 0; /* Align to top edge of button */
            right: 0; /* Align to right edge of button */
            transform: translate(50%, -50%); /* Shift half its width/height out from the corner */
            text-align: center;
            line-height: 1; /* Adjust line-height for vertical centering */
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            display: flex; /* Use flex for centering content */
            justify-content: center;
            align-items: center;
        }

        /* Message Box Styling (for replacing alert) */
        .message-box-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .message-box-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .message-box {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 400px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .message-box-overlay.show .message-box {
            transform: scale(1);
        }

        .message-box p {
            font-size: 1.2em;
            margin-bottom: 20px;
            color: #333;
        }

        .message-box button {
            background-color: #ff6f00;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .message-box button:hover {
            background-color: #e65c00;
        }


        /* Responsive Adjustments */
        @media (max-width: 768px) {
            header h1 {
                font-size: 2em;
            }

            main {
                padding: 20px 15px;
            }

            .category-select-container {
                margin-bottom: 30px;
                padding: 10px;
            }

            .category-select {
                padding: 10px 15px;
                font-size: 1em;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }

            .menu-item img {
                height: 160px;
            }

            .menu-details {
                padding: 15px;
            }

            .menu-details h3 {
                font-size: 1.3em;
            }

            .menu-details p {
                font-size: 0.9em;
            }

            .price {
                font-size: 1.1em;
            }

            input[type="number"] {
                width: 55px;
                padding: 6px 8px;
            }

            button.add-cart {
                padding: 8px 15px;
                font-size: 0.9em;
            }

            .floating-buttons-container {
                top: 15px; /* Adjust for smaller screens */
                right: 15px; /* Adjust for smaller screens */
                gap: 10px; /* Reduce gap between buttons */
            }

            .floating-button {
                width: 50px; /* Smaller size for mobile */
                height: 50px;
                font-size: 1.5em;
            }
        }

        @media (max-width: 480px) {
            header h1 {
                font-size: 1.8em;
            }

            main {
                padding: 15px 10px;
            }

            .category-select-container {
                flex-direction: column;
                align-items: center;
            }

            .category-select {
                width: 90%;
                max-width: 250px;
            }

            .menu-grid {
                grid-template-columns: 1fr; /* Single column on very small screens */
            }
        }
    </style>
</head>
<body>

    <header>
        <h1>Our Menu</h1>
    </header>

    <main>
        <div class="category-select-container">
            <select class="category-select" onchange="location = this.value;">
                <?php foreach ($categories as $cat): ?>
                    <option value="?category=<?= urlencode($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="menu-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="menu-item">
                        <?php if (!empty($row['image_url'])): ?>
                            <img src="<?= htmlspecialchars($row['image_url']) ?>" alt="<?= htmlspecialchars($row['item_name']) ?>" onerror="this.onerror=null;this.src='https://placehold.co/200x180/E0E0E0/666666?text=Image+Missing';">
                        <?php else: ?>
                            <img src="https://placehold.co/200x180/E0E0E0/666666?text=No+Image" alt="No image available">
                        <?php endif; ?>
                        <div class="menu-details">
                            <div>
                                <h3><?= htmlspecialchars($row['item_name']) ?></h3>
                                <p><?= htmlspecialchars($row['description']) ?></p>
                            </div>
                            <div class="price">RM <?= number_format($row['price'], 2) ?></div>
                            <div class="cart-controls">
                                <input type="number" min="1" value="1" id="qty-<?= $row['item_id'] ?>">
                                <button class="add-cart" onclick="addToCart(<?= $row['item_id'] ?>, '<?= htmlspecialchars($row['item_name'], ENT_QUOTES) ?>', <?= $row['price'] ?>)">Add to Cart</button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; grid-column: 1 / -1;">No menu items available in this category.</p>
            <?php endif; ?>
        </div>
    </main>

    <div class="floating-buttons-container">
        <button class="floating-button view-cart-btn" onclick="window.location.href='viewcart.php'">
            🛒 <span id="cart-item-count" class="cart-badge">0</span>
        </button>
        <button class="floating-button order-history-btn" onclick="window.location.href='order_history.php'">
            📜
        </button>
    </div>


    <div class="message-box-overlay" id="messageBoxOverlay">
        <div class="message-box">
            <p id="messageBoxText"></p>
            <button onclick="closeMessageBox()">OK</button>
        </div>
    </div>

    <script>
        // Function to show custom message box
        function showMessageBox(message) {
            document.getElementById('messageBoxText').innerText = message;
            document.getElementById('messageBoxOverlay').classList.add('show');
        }

        // Function to close custom message box
        function closeMessageBox() {
            document.getElementById('messageBoxOverlay').classList.remove('show');
        }

        // Function to update the cart badge count
        function updateCartBadge() {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            let totalItems = 0;
            cart.forEach(item => {
                totalItems += item.qty;
            });
            const cartBadge = document.getElementById('cart-item-count');
            if (cartBadge) {
                cartBadge.innerText = totalItems;
                // Show/hide badge based on item count
                if (totalItems === 0) {
                    cartBadge.style.display = 'none';
                } else {
                    cartBadge.style.display = 'flex'; /* Use flex to center content in badge */
                }
            }
        }

        // Call updateCartBadge on page load
        document.addEventListener('DOMContentLoaded', updateCartBadge);

        function addToCart(id, name, price) {
            const qtyInput = document.getElementById('qty-' + id);
            const qty = parseInt(qtyInput.value);

            if (isNaN(qty) || qty <= 0) {
                showMessageBox("Quantity must be a positive number.");
                return;
            }

            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const index = cart.findIndex(item => item.id === id);

            if (index > -1) {
                cart[index].qty += qty;
            } else {
                cart.push({ id, name, price, qty });
            }

            localStorage.setItem('cart', JSON.stringify(cart));
            showMessageBox(`${name} (${qty} item(s)) added to cart.`);
            qtyInput.value = 1; // Reset quantity to 1 after adding to cart
            updateCartBadge(); // Call to update the badge after adding to cart
        }
    </script>

</body>
</html>