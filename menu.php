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

// --- Initialize variables ---
$page_title = "Our Menu";
$table_id_from_url = isset($_GET['table_id']) ? (int)$_GET['table_id'] : null;
$is_walk_in_qr_order = false;
$current_table_number = null;
$is_staff_logged_in = (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'staff');
$result_items = null;
$categories = [];
$selectedCategory = 'All';
$invalid_table_id_message = null;


// --- Determine Context (Table, Staff Assist) ---
if (!$table_id_from_url) {
    unset($_SESSION['staff_assisting_order']);
    unset($_SESSION['current_table_id']);
}

if ($table_id_from_url) {
    $table_stmt = $conn->prepare("SELECT table_number FROM tables WHERE table_id = ?");
    if ($table_stmt) {
        $table_stmt->bind_param("i", $table_id_from_url);
        $table_stmt->execute();
        $table_result_db = $table_stmt->get_result();
        if ($table_result_db->num_rows > 0) {
            $table_data = $table_result_db->fetch_assoc();
            $_SESSION['current_table_id'] = $table_id_from_url;
            $current_table_number = $table_data['table_number'];
            $is_walk_in_qr_order = true;

            if ($is_staff_logged_in) {
                $_SESSION['staff_assisting_order'] = true;
            } else {
                unset($_SESSION['staff_assisting_order']);
            }
        } else {
            unset($_SESSION['current_table_id']);
            unset($_SESSION['staff_assisting_order']);
            $invalid_table_id_message = "Error: The specified table ID (" . htmlspecialchars($table_id_from_url) . ") is invalid. Displaying general menu.";
        }
        $table_stmt->close();
    } else {
        error_log("Failed to prepare table statement: " . $conn->error);
        $invalid_table_id_message = "A database error occurred while verifying the table. Please try again later.";
    }
}

// --- Fetch Categories ---
$catSql = "SELECT DISTINCT item_category FROM menu_items WHERE is_available = 1 ORDER BY item_category ASC";
$catResult = $conn->query($catSql);
if ($catResult && $catResult->num_rows > 0) {
    $categories[] = 'All';
    while ($catRow = $catResult->fetch_assoc()) {
        if (!empty($catRow['item_category'])) {
            $categories[] = $catRow['item_category'];
        }
    }
    $categories = array_values(array_unique($categories));
} else {
    $categories[] = 'All';
}


// --- Determine Selected Category ---
if (isset($_GET['category'])) {
    $selectedCategory = urldecode($_GET['category']);
}
if (!in_array($selectedCategory, $categories)) {
    $selectedCategory = 'All';
}


// --- Fetch Menu Items ---
$sql_items = "SELECT item_id, item_name, description, price, image_url FROM menu_items WHERE is_available = 1";
$params_items = [];
$types_items = "";

if ($selectedCategory !== 'All' && !empty($selectedCategory)) {
    $sql_items .= " AND item_category = ?";
    $params_items[] = $selectedCategory;
    $types_items = "s";
}
$sql_items .= " ORDER BY item_name ASC"; // Changed from created_at DESC to item_name ASC for better browsing

$stmt_items = $conn->prepare($sql_items);
if ($stmt_items) {
    if (!empty($params_items)) {
        $stmt_items->bind_param($types_items, ...$params_items);
    }
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
} else {
    error_log("Prepare failed for menu items: " . $conn->error);
    $result_items = false;
}

// --- Set Page Title ---
$is_staff_assisting_order_for_title = isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true;
if ($is_staff_assisting_order_for_title && $current_table_number) {
    $page_title = "Staff Ordering: Table " . htmlspecialchars($current_table_number);
} elseif ($is_walk_in_qr_order && $current_table_number) {
    $page_title = "Menu: Table " . htmlspecialchars($current_table_number);
} elseif ($is_staff_logged_in && !$table_id_from_url) {
    $page_title = "Menu (Staff General View)";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - MyRestaurant</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&family=Material+Icons+Outlined" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff6f00; /* Main orange */
            --primary-darker: #e65c00; /* Darker shade for hover/active */
            --secondary-color: #c04000; /* Rich, darker orange for headings/accents */
            --accent-color: #ffb74d; /* Lighter, warm orange for highlights */
            
            --light-bg: #fdf8f2; /* Very light, warm off-white, slightly creamier */
            --card-bg: #ffffff;
            --sidebar-bg: #fffcf7;

            --dark-text: #4a3b31; /* Dark warm brown */
            --medium-text: #6a5951; /* Medium warm brown */
            --light-text: #8a7971; /* Light warm brown, for less important text */
            
            --border-color: #f5ede5; /* Light warm border */
            --shadow-color-light: rgba(100, 80, 70, 0.08);
            --shadow-color-medium: rgba(100, 80, 70, 0.12);
            --shadow-color-dark: rgba(100, 80, 70, 0.18);

            --header-height-default: 70px; /* Default, will be overridden by JS */
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-text);
            line-height: 1.65;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Header */
        header.site-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 0.8rem 1.5rem; /* Reduced top/bottom padding slightly */
            text-align: center;
            box-shadow: 0 3px 10px var(--shadow-color-medium);
            position: sticky;
            top: 0;
            z-index: 1000;
            min-height: var(--header-height-default);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        header.site-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.7rem, 3.5vw, 2.3rem);
            margin-bottom: 0.2rem;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
            font-weight: 700;
        }
        .header-info {
            font-size: 0.8rem;
            color: var(--accent-color);
            opacity: 0.9;
        }
        .header-info a { color: #fff; text-decoration: none; font-weight: 500; margin: 0 0.3rem; }
        .header-info a:hover { text-decoration: underline; color: var(--accent-color); }
        .header-info strong { color: #ffdd80; font-weight: 600; }

        /* Main Content Area with Sidebar */
        .menu-container {
            display: flex;
            flex-grow: 1;
            max-width: 1600px; /* Wider for spacious layout */
            margin: 1.5rem auto; /* Top/bottom margin */
            width: calc(100% - 2rem); /* Full width with padding */
            gap: 1.8rem; /* Increased gap */
        }

        /* Category Sidebar */
        .category-sidebar {
            flex: 0 0 260px; /* Slightly wider sidebar */
            background-color: var(--sidebar-bg);
            padding: 1.5rem;
            border-radius: 14px; /* More rounded */
            box-shadow: 0 8px 25px var(--shadow-color-light);
            height: fit-content;
            position: sticky;
            top: calc(var(--header-height, var(--header-height-default)) + 1.5rem); /* Sticky position logic */
            border: 1px solid var(--border-color);
        }
        .category-sidebar h2 {
            font-family: 'Playfair Display', serif;
            color: var(--secondary-color);
            font-size: 1.7rem; /* Slightly larger */
            margin-bottom: 1.2rem;
            padding-bottom: 0.6rem;
            border-bottom: 2px solid var(--primary-color);
            font-weight: 600;
        }
        .category-list { list-style: none; padding: 0; }
        .category-list li a {
            display: flex; /* For icon alignment */
            align-items: center;
            padding: 0.8rem 1rem;
            color: var(--medium-text);
            text-decoration: none;
            border-radius: 8px; /* More rounded */
            margin-bottom: 0.4rem;
            font-weight: 500;
            transition: background-color 0.25s ease, color 0.25s ease, transform 0.15s ease;
            border: 1px solid transparent;
        }
        .category-list li a:hover {
            background-color: var(--light-bg);
            color: var(--primary-color);
            border-color: var(--accent-color);
            transform: translateX(3px);
        }
        .category-list li a.active {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            box-shadow: 0 3px 8px rgba(255,111,0,0.3);
            border-color: var(--primary-darker);
        }
        .category-list li a .material-icons-outlined { /* If you add icons */
            margin-right: 0.5rem;
            font-size: 1.2em;
        }

        /* Menu Items Area */
        .menu-items-area { flex-grow: 1; }
        .current-category-title {
            font-family: 'Playfair Display', serif;
            color: var(--secondary-color);
            font-size: clamp(1.8rem, 4vw, 2.4rem);
            margin-bottom: 1.8rem;
            text-align: center;
            font-weight: 700;
        }
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); /* Slightly wider cards */
            gap: 1.8rem; /* Increased gap */
        }
        .menu-item {
            background: var(--card-bg);
            border-radius: 14px;
            box-shadow: 0 8px 20px var(--shadow-color-medium);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-color);
        }
        .menu-item:hover {
            transform: translateY(-8px) scale(1.02); /* Enhanced hover */
            box-shadow: 0 12px 30px var(--shadow-color-dark);
        }
        .menu-item-image-wrapper {
            width: 100%;
            height: 220px; /* Taller image */
            overflow: hidden; /* For image zoom effect */
        }
        .menu-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-bottom: 1px solid var(--border-color);
            transition: transform 0.4s ease;
        }
        .menu-item:hover img { transform: scale(1.1); }

        .menu-details {
            padding: 1.5rem; /* Increased padding */
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .menu-details-content { flex-grow: 1; } /* To push price/controls down */

        .menu-details h3 {
            color: var(--secondary-color);
            font-size: 1.5em; /* Larger title */
            font-weight: 600;
            margin-bottom: 0.6rem;
            line-height: 1.3;
        }
        .menu-details p.description {
            color: var(--medium-text);
            font-size: 0.9em;
            line-height: 1.6;
            margin-bottom: 1.2rem;
            min-height: 54px; /* Approx 3 lines */
        }
        .price {
            font-weight: 700;
            color: var(--dark-text);
            font-size: 1.35em; /* Larger price */
            margin-bottom: 1.2rem;
            text-align: left; /* Or right if preferred */
        }
        .cart-controls {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-top: auto; /* Push to bottom */
        }
        .cart-controls input[type="number"] {
            width: 65px; /* Wider */
            padding: 0.6rem; /* More padding */
            border: 1px solid #ccc;
            border-radius: 8px; /* More rounded */
            text-align: center;
            font-size: 1em;
            font-weight: 500;
            color: var(--dark-text);
        }
        .cart-controls input[type="number"]:focus {
             border-color: var(--primary-color); outline: none;
             box-shadow: 0 0 0 3px rgba(255, 111, 0, 0.2);
        }

        button.add-cart {
            background-color: var(--primary-color);
            color: white;
            padding: 0.7rem 1.2rem; /* Increased padding */
            border: none;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95em; /* Slightly larger */
            transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
            flex-grow: 1; /* Button takes available space */
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        button.add-cart .material-icons-outlined { font-size: 1.1em; }
        button.add-cart:hover {
            background-color: var(--primary-darker);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }
        button.add-cart:active { transform: scale(0.97) translateY(0); }

        /* Floating Action Buttons */
        .floating-buttons-container {
            position: fixed; bottom: 25px; right: 25px; display: flex; flex-direction: column; gap: 1rem; z-index: 999;
        }
        .floating-button {
            width: 60px; height: 60px; border: none; border-radius: 50%; font-size: 1.8em; display: flex; justify-content: center; align-items: center; cursor: pointer; box-shadow: 0 8px 20px var(--shadow-color-dark); transition: all 0.3s ease; position: relative; color: white;
        }
        .floating-button:hover { transform: translateY(-4px) scale(1.08); box-shadow: 0 10px 25px var(--shadow-color-darker, rgba(0,0,0,0.3)); } /* Define --shadow-color-darker or use existing */
        
        .home-btn { background-color: #78909c; } .home-btn:hover { background-color: #607d8b; } /* Cool grey */
        .view-cart-btn { background-color: #66bb6a; } .view-cart-btn:hover { background-color: #57a05a; } /* Softer green */
        .order-history-btn { background-color: #42a5f5; } .order-history-btn:hover { background-color: #3992db; } /* Softer blue */
        
        .cart-badge {
            background-color: #ef5350; /* Softer red */
            color: white; border-radius: 50%; min-width: 24px; height: 24px; padding: 2px; font-size: 0.75em; font-weight: 700; position: absolute; top: -3px; right: -3px; transform: translate(30%, -30%); text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.25); display: flex; justify-content: center; align-items: center; line-height: 1;
        }

        /* Message Box */
        .message-box-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(30,30,30,0.7); display: flex; justify-content: center; align-items: center; z-index: 1001; opacity: 0; visibility: hidden; transition: opacity 0.3s ease, visibility 0s 0.3s linear; }
        .message-box-overlay.show { opacity: 1; visibility: visible; transition-delay: 0s; }
        .message-box { background-color: var(--card-bg); padding: 2rem 2.5rem; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.2); text-align: center; max-width: 420px; width: 90%; transform: scale(0.9) translateY(-10px); transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.3s ease; opacity: 0; }
        .message-box-overlay.show .message-box { transform: scale(1) translateY(0); opacity: 1;}
        .message-box p { font-size: 1.2em; margin-bottom: 1.8rem; color: var(--dark-text); }
        .message-box button { background-color: var(--primary-color); color: white; padding: 0.8rem 1.8rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: background-color 0.2s ease; font-size: 1em; }
        .message-box button:hover { background-color: var(--primary-darker); }

        .status-message { /* Combined class for error/no items */
            grid-column: 1 / -1; /* Span full grid width */
            text-align: center; padding: 1.5rem; border-radius: 8px; margin: 1rem auto;
            max-width: 90%; font-size: 1.1em;
        }
        .error-message { /* Specific for actual errors */
            color: #d32f2f; background-color: #ffebee; border: 1px solid #ef9a9a;
        }
        .no-items-message { /* Specific for no items found */
            color: var(--medium-text); background-color: var(--sidebar-bg); border: 1px dashed var(--border-color);
        }

        /* Responsive Adjustments */
        @media (max-width: 1024px) { /* Tablet and below */
            .menu-container { flex-direction: column; gap: 1.5rem; width: calc(100% - 1.5rem); margin-top:1rem; }
            .category-sidebar {
                width: 100%; margin-bottom: 1rem; position: static; padding: 1.2rem;
                box-shadow: 0 5px 15px var(--shadow-color-light);
            }
            .category-sidebar h2 { font-size: 1.5rem; margin-bottom: 1rem;}
            .category-list { display: flex; flex-wrap: wrap; gap: 0.6rem; justify-content: center; }
            .category-list li a { padding: 0.7rem 1rem; font-size: 0.95rem; flex-grow: 1; text-align: center;}
            .current-category-title { font-size: 2rem; margin-bottom: 1.5rem; }
            .menu-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
        }

        @media (max-width: 768px) {
            header.site-header h1 { font-size: 1.5rem; }
            .header-info { font-size: 0.75rem; }
            .menu-grid { grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.2rem; }
            .menu-item-image-wrapper { height: 200px; }
            .menu-details h3 { font-size: 1.3em; }
            .menu-details p.description { font-size: 0.88em; min-height: 45px;}
            .price { font-size: 1.2em; }
            .cart-controls input[type="number"] { width: 55px; padding: 0.5rem;}
            button.add-cart { padding: 0.6rem 1rem; font-size: 0.9em;}

            .floating-buttons-container { bottom: 15px; right: 15px; gap: 0.8rem; }
            .floating-button { width: 55px; height: 55px; font-size: 1.6em; }
        }
         @media (max-width: 480px) {
            .menu-grid { grid-template-columns: 1fr; } /* Single column */
            .menu-item-image-wrapper { height: 240px; } /* Taller image for single column */
            .current-category-title { font-size: 1.8rem; }
            header.site-header { padding: 0.6rem 1rem; }
            .header-info { display: none; } /* Optionally hide for very small screens */
            .category-list li a { width: 100%; justify-content: center; }
         }
    </style>
</head>
<body>

    <header class="site-header" id="siteHeader">
        <h1><?= htmlspecialchars($page_title) ?></h1>
        <div class="header-info">
            <?php
            $is_staff_assisting_order_for_header = isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true;
            if ($is_staff_logged_in):
            ?>
                Logged in as: <?= htmlspecialchars($_SESSION['full_name']) ?> (<?= htmlspecialchars(ucfirst($_SESSION['role'])) ?>)
                <?php if ($is_staff_assisting_order_for_header && $current_table_number): ?>
                    | Ordering for: <strong>Table <?= htmlspecialchars($current_table_number) ?></strong>
                <?php endif; ?>
                | <a href="staff_dashboard.php">Dashboard</a>
                | <a href="logout.php">Logout</a>
            <?php elseif (isset($_SESSION['user_id']) && ($_SESSION['user_type'] ?? '') === 'online'): ?>
                Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!
                <?php if ($is_walk_in_qr_order && $current_table_number): ?>
                    | Ordering for: <strong>Table <?= htmlspecialchars($current_table_number) ?></strong>
                <?php endif; ?>
                | <a href="logout.php">Logout</a>
            <?php elseif ($is_walk_in_qr_order && $current_table_number): ?>
                Ordering for <strong>Table <?= htmlspecialchars($current_table_number) ?></strong> (Guest)
                | Staff can <a href="login.php?type=staff&return_url=<?= urlencode(basename($_SERVER['PHP_SELF']).'?'.$_SERVER['QUERY_STRING']) ?>">login to assist</a>.
            <?php else: // General guest for online ordering ?>
                <a href="login.php?type=online">Login</a> | <a href="customer_register.php?type=online">Register</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="menu-container">
        <aside class="category-sidebar">
            <h2>Categories</h2>
            <ul class="category-list">
                <?php
                    $base_url_cat = basename($_SERVER['PHP_SELF']);
                    $query_params_cat = $_GET;
                    unset($query_params_cat['category']);
                ?>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat_item): ?>
                        <?php
                            $cat_link_params = $query_params_cat;
                            if ($cat_item !== 'All') {
                                $cat_link_params['category'] = urlencode($cat_item);
                            }
                            $cat_url = $base_url_cat . (empty($cat_link_params) ? '' : '?' . http_build_query($cat_link_params));
                        ?>
                        <li>
                            <a href="<?= htmlspecialchars($cat_url) ?>" class="<?= ($selectedCategory === $cat_item) ? 'active' : '' ?>">
                                <!-- <span class="material-icons-outlined">category</span> Optional icon -->
                                <?= htmlspecialchars($cat_item) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li><p style="padding: 1rem; color: var(--light-text);">No categories found.</p></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="menu-items-area">
            <?php if (isset($invalid_table_id_message)): ?>
                <p class="status-message error-message"><?= htmlspecialchars($invalid_table_id_message) ?></p>
            <?php endif; ?>
            <?php if ($result_items === false && !isset($invalid_table_id_message)) : ?>
                 <p class="status-message error-message">Sorry, we encountered an issue loading the menu. Please try again shortly.</p>
            <?php endif; ?>

            <h2 class="current-category-title"><?= htmlspecialchars($selectedCategory) ?> Dishes</h2>

            <div class="menu-grid">
                <?php if ($result_items && $result_items->num_rows > 0): ?>
                    <?php while ($row = $result_items->fetch_assoc()): ?>
                        <div class="menu-item">
                            <div class="menu-item-image-wrapper">
                                <img src="<?= !empty($row['image_url']) ? htmlspecialchars($row['image_url']) : 'images/placeholder_food_item.png' ?>"
                                     alt="<?= htmlspecialchars($row['item_name']) ?>"
                                     loading="lazy"
                                     onerror="this.onerror=null;this.src='images/placeholder_food_item.png';">
                            </div>
                            <div class="menu-details">
                                <div class="menu-details-content">
                                    <h3><?= htmlspecialchars($row['item_name']) ?></h3>
                                    <p class="description"><?= htmlspecialchars($row['description']) ?></p>
                                </div>
                                <div class="price">RM <?= number_format($row['price'], 2) ?></div>
                                <div class="cart-controls">
                                    <input type="number" min="1" max="99" value="1" id="qty-<?= $row['item_id'] ?>" aria-label="Quantity for <?= htmlspecialchars($row['item_name']) ?>">
                                    <button class="add-cart" onclick="addToCart(<?= $row['item_id'] ?>, '<?= htmlspecialchars(addslashes($row['item_name']), ENT_QUOTES) ?>', <?= $row['price'] ?>)">
                                        <span class="material-icons-outlined" style="font-size: 1.2em; margin-right: 4px;">add_shopping_cart</span> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php elseif ($result_items) : ?>
                    <p class="status-message no-items-message">
                        No menu items found
                        <?= ($selectedCategory !== 'All' && !empty($selectedCategory)) ? ' in the category: "' . htmlspecialchars($selectedCategory) . '"' : ''; ?>.
                        Please try another category.
                    </p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div class="floating-buttons-container">
         <button class="floating-button home-btn" onclick="window.location.href='index.php'" title="Back to Home" aria-label="Back to Home">
             <span class="material-icons-outlined">home</span>
         </button>
        <button class="floating-button view-cart-btn" onclick="handleViewCartClick()" title="View Cart/Confirm Order" aria-label="View Cart">
            <span class="material-icons-outlined">shopping_cart</span>
            <span id="cart-item-count" class="cart-badge" style="display:none;">0</span>
        </button>
        <?php
        $is_staff_assisting_order_for_buttons = isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true;
        // Show history if (logged in online user AND NOT staff assisting) OR (logged in staff AND NOT assisting specific table order)
        $show_order_history = (isset($_SESSION['user_id']) && ($_SESSION['user_type'] ?? '') === 'online' && !$is_staff_assisting_order_for_buttons) ||
                              ($is_staff_logged_in && !$is_staff_assisting_order_for_buttons);

        if ($show_order_history):
        ?>
        <button class="floating-button order-history-btn" onclick="window.location.href='order_history.php'" title="Order History" aria-label="Order History">
            <span class="material-icons-outlined">history</span>
        </button>
        <?php endif; ?>
    </div>

    <div class="message-box-overlay" id="messageBoxOverlay">
        <div class="message-box">
            <p id="messageBoxText"></p>
            <button onclick="closeMessageBox()">OK</button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.getElementById('siteHeader');
            if (header) {
                const headerHeight = header.offsetHeight;
                document.documentElement.style.setProperty('--header-height', headerHeight + 'px');
            } else {
                 document.documentElement.style.setProperty('--header-height', getComputedStyle(document.documentElement).getPropertyValue('--header-height-default'));
            }
             updateCartBadge(); // Initial call
        });

        function showMessageBox(message) {
            document.getElementById('messageBoxText').innerText = message;
            const overlay = document.getElementById('messageBoxOverlay');
            overlay.style.visibility = 'visible';
            overlay.classList.add('show');
        }
        function closeMessageBox() {
            const overlay = document.getElementById('messageBoxOverlay');
            overlay.classList.remove('show');
            overlay.addEventListener('transitionend', function handler() {
                 if (!overlay.classList.contains('show')) {
                    overlay.style.visibility = 'hidden';
                }
                overlay.removeEventListener('transitionend', handler);
            }, { once: true });
        }

        function updateCartBadge() {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            let totalItems = 0;
            cart.forEach(item => { totalItems += parseInt(item.qty) || 0; });
            const cartBadge = document.getElementById('cart-item-count');
            if (cartBadge) {
                cartBadge.innerText = totalItems;
                cartBadge.style.display = totalItems === 0 ? 'none' : 'flex';
            }
        }

        function addToCart(id, name, price) {
            const qtyInput = document.getElementById('qty-' + id);
            const qty = parseInt(qtyInput.value);
            if (isNaN(qty) || qty <= 0) {
                showMessageBox("Quantity must be a positive number.");
                qtyInput.value = 1; return;
            }
            if (qty > 99) {
                showMessageBox("Maximum quantity per item is 99.");
                qtyInput.value = 99; return;
            }
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const index = cart.findIndex(item => item.id === id);
            if (index > -1) { cart[index].qty += qty; }
            else { cart.push({ id, name, price, qty }); }
            localStorage.setItem('cart', JSON.stringify(cart));
            showMessageBox(`${name} (${qty}x) added to cart.`);
            qtyInput.value = 1;
            updateCartBadge();
        }

        function handleViewCartClick() {
            const isStaffAssisting = <?php echo json_encode(isset($_SESSION['staff_assisting_order']) && $_SESSION['staff_assisting_order'] === true); ?>;
            const currentTableId = <?php echo json_encode($_SESSION['current_table_id'] ?? null); ?>;
            // const isStaffLoggedInGeneral = <?php echo json_encode($is_staff_logged_in); ?>; // Not directly used in this version of logic

            if (isStaffAssisting && currentTableId) {
                window.location.href = 'staff_confirm_table_order.php'; // Staff assisting a specific table
            } else if (currentTableId) {
                window.location.href = 'viewcart.php?table_id=' + currentTableId; // Guest or logged-in user at a table
            }
             else {
                window.location.href = 'viewcart.php'; // General online order (not table specific)
            }
        }
    </script>

</body>
</html>