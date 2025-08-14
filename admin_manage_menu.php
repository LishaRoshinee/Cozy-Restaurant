<?php
session_start();

// Admin Role Protection
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'staff' || $_SESSION['role'] != 'admin') {
    $_SESSION['error_message'] = "You are not authorized to access this page.";
    header("Location: staff_dashboard.php");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("Database connection error. Please try again later.");
}

$message = '';
$error_message = ''; // Initialize to avoid undefined variable notices
if (isset($_SESSION['admin_menu_message'])) {
    $message = $_SESSION['admin_menu_message'];
    unset($_SESSION['admin_menu_message']);
}
if (isset($_SESSION['admin_menu_error'])) {
    $error_message = $_SESSION['admin_menu_error'];
    unset($_SESSION['admin_menu_error']);
}


$edit_mode = false;
$menu_item_to_edit = null;
$upload_dir = 'images/menu_items/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0775, true); // Create directory if it doesn't exist
}

// Fetch categories for dropdown
$categories = [];
$cat_result = $conn->query("SELECT DISTINCT item_category FROM menu_items WHERE item_category IS NOT NULL AND item_category != '' ORDER BY item_category ASC");
if ($cat_result) {
    while ($cat_row = $cat_result->fetch_assoc()) {
        $categories[] = $cat_row['item_category'];
    }
}

// Handle Add/Edit Menu Item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0; // Ensure price is set
    $item_category_select = $_POST['item_category_select'] ?? '';
    $item_category_new = trim($_POST['item_category_new'] ?? '');

    if ($item_category_select === '_new_category_' && !empty($item_category_new)) {
        $item_category = $item_category_new;
    } else {
        $item_category = $item_category_select;
    }

    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $item_id_to_update = isset($_POST['item_id']) ? (int)$_POST['item_id'] : null;
    $current_image_url = $_POST['current_image_url'] ?? '';
    $local_error_message = ''; // Use local error for this block to avoid overwriting session error

    if (empty($item_name) || $price <= 0 || empty($item_category)) {
        $local_error_message = "Item Name, a valid Price (greater than 0), and Category are required.";
    } else {
        $image_url_to_save = $current_image_url;

        if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == UPLOAD_ERR_OK) {
            $file_tmp_name = $_FILES['item_image']['tmp_name'];
            $file_name_original = basename($_FILES['item_image']['name']);
            $file_ext = strtolower(pathinfo($file_name_original, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp']; // Added webp

            if (in_array($file_ext, $allowed_ext)) {
                if ($_FILES['item_image']['size'] < 5000000) { // Max 5MB
                    $new_file_name = str_replace(' ', '_', $item_name) . '_' . time() . '.' . $file_ext; // More descriptive name
                    $destination = $upload_dir . $new_file_name;
                    if (move_uploaded_file($file_tmp_name, $destination)) {
                        if ($item_id_to_update && !empty($current_image_url) && file_exists($current_image_url) && $current_image_url !== $destination) {
                            @unlink($current_image_url);
                        }
                        $image_url_to_save = $destination;
                    } else { $local_error_message = "Failed to move uploaded file. Check directory permissions."; }
                } else { $local_error_message = "File is too large. Max 5MB."; }
            } else { $local_error_message = "Invalid file type. Allowed: JPG, JPEG, PNG, GIF, WEBP."; }
        } elseif (isset($_FILES['item_image']) && $_FILES['item_image']['error'] != UPLOAD_ERR_OK && $_FILES['item_image']['error'] != UPLOAD_ERR_NO_FILE) {
            $local_error_message = "Error uploading image. Code: " . $_FILES['item_image']['error'];
        }

        if (empty($local_error_message)) {
            if ($item_id_to_update) {
                $stmt = $conn->prepare("UPDATE menu_items SET item_name = ?, description = ?, price = ?, item_category = ?, is_available = ?, image_url = ? WHERE item_id = ?");
                if ($stmt) {
                    $stmt->bind_param("ssdsssi", $item_name, $description, $price, $item_category, $is_available, $image_url_to_save, $item_id_to_update);
                    if ($stmt->execute()) {
                        $_SESSION['admin_menu_message'] = "Menu item updated successfully.";
                    } else { $_SESSION['admin_menu_error'] = "Error updating menu item: " . $stmt->error; }
                    $stmt->close();
                } else { $_SESSION['admin_menu_error'] = "Prepare failed (update menu): " . $conn->error; }
            } else {
                $stmt = $conn->prepare("INSERT INTO menu_items (item_name, description, price, item_category, is_available, image_url) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("ssdsss", $item_name, $description, $price, $item_category, $is_available, $image_url_to_save);
                    if ($stmt->execute()) {
                        $_SESSION['admin_menu_message'] = "New menu item added successfully.";
                    } else { $_SESSION['admin_menu_error'] = "Error adding menu item: " . $stmt->error; }
                    $stmt->close();
                } else { $_SESSION['admin_menu_error'] = "Prepare failed (add menu): " . $conn->error; }
            }
            // Redirect to clear POST data and show message
            header("Location: admin_manage_menu.php");
            exit();
        } else {
             // If there was an error processing the form, store it in session to display after potential redirect or on reload
            $_SESSION['admin_menu_error'] = $local_error_message;
            // To retain form values on error without redirect, we'd need to set $error_message here
            // and not redirect. For simplicity with file uploads and PRG pattern, redirect is often preferred.
            // However, if we don't redirect, then we can show $local_error_message directly.
            // For this iteration, if $local_error_message is set, we will display it directly.
            $error_message = $local_error_message;
        }
    }
     // If there was an error, we need to repopulate $menu_item_to_edit for the form
    if (!empty($error_message) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $menu_item_to_edit = [
            'item_id' => $item_id_to_update, // Might be null if adding
            'item_name' => $item_name,
            'description' => $description,
            'price' => $price,
            'item_category' => $item_category,
            'is_available' => $is_available,
            'image_url' => $current_image_url // Keep current image if upload failed for an edit
        ];
        if($item_id_to_update) $edit_mode = true; // Stay in edit mode if it was an update attempt
    }
}


// Handle Delete Menu Item
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $item_id_to_delete = (int)$_GET['id'];
    $image_to_delete_url = null;
    $stmt_select_img = $conn->prepare("SELECT image_url FROM menu_items WHERE item_id = ?");
    if ($stmt_select_img) {
        $stmt_select_img->bind_param("i", $item_id_to_delete);
        $stmt_select_img->execute();
        $result_img = $stmt_select_img->get_result();
        if ($row_img = $result_img->fetch_assoc()) {
            $image_to_delete_url = $row_img['image_url'];
        }
        $stmt_select_img->close();
    }

    $stmt_delete = $conn->prepare("DELETE FROM menu_items WHERE item_id = ?");
    if ($stmt_delete) {
        $stmt_delete->bind_param("i", $item_id_to_delete);
        if ($stmt_delete->execute()) {
            if (!empty($image_to_delete_url) && file_exists($image_to_delete_url)) {
                @unlink($image_to_delete_url);
            }
            $_SESSION['admin_menu_message'] = "Menu item deleted successfully.";
        } else {
            $_SESSION['admin_menu_error'] = "Error deleting menu item: " . $stmt_delete->error;
        }
        $stmt_delete->close();
    } else {
        $_SESSION['admin_menu_error'] = "Prepare failed (delete menu): " . $conn->error;
    }
    header("Location: admin_manage_menu.php");
    exit();
}

// Handle Edit Request (to populate form)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_mode = true;
    $item_id_to_edit_get = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM menu_items WHERE item_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $item_id_to_edit_get);
        $stmt->execute();
        $result = $stmt->get_result();
        $menu_item_to_edit = $result->fetch_assoc();
        if (!$menu_item_to_edit) {
            $_SESSION['admin_menu_error'] = "Menu item not found for editing.";
            $edit_mode = false; // Reset edit mode
            header("Location: admin_manage_menu.php"); // Redirect if not found
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['admin_menu_error'] = "Prepare failed (fetch menu for edit): " . $conn->error;
        $edit_mode = false;
        header("Location: admin_manage_menu.php"); // Redirect on error
        exit();
    }
}


// Fetch all menu items for display
$menu_items_display = []; // Use a different variable name to avoid conflict
$result_display = $conn->query("SELECT * FROM menu_items ORDER BY item_category, item_name ASC");
if ($result_display) {
    while ($row_display = $result_display->fetch_assoc()) {
        $menu_items_display[] = $row_display;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fdf8f2; /* Warm off-white */
        }
        .top-header-bar {
            background-color: #6D4C41; /* Deep Warm Brown */
            color: #fdf8f2;
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .top-header-bar h1 { font-family: 'Merriweather', serif; font-size: 1.75rem; font-weight: 700; }
        .top-header-bar .user-info p { margin-bottom: 0.1rem; }
        .top-header-bar .user-info .staff-name { color: #ffab40; }
        .top-header-bar .user-info .logout-link { color: #ffcc80; transition: color 0.2s ease; }
        .top-header-bar .user-info .logout-link:hover { color: #ffffff; }

        .admin-container {
            max-width: 64rem; /* max-w-6xl */
            margin: 2rem auto;
            padding: 2rem; /* p-8 */
        }

        .page-section-header {
            display: flex;
            flex-direction: column;
            sm:flex-direction: row;
            justify-content: space-between;
            align-items: flex-start;
            sm:align-items: center;
            margin-bottom: 1.5rem; /* mb-6 */
        }
        .page-title-main {
            font-family: 'Merriweather', serif;
            color: #8D6E63; /* Lighter Warm Brown */
            font-size: 2rem; /* text-3xl */
            margin-bottom: 0.25rem;
        }
        .page-subtitle-main {
            font-size: 0.95rem;
            color: #757575;
        }
        .btn-link-header {
            background-color: #FF8F00;
            color: white;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.15s ease;
            margin-top: 0.5rem; /* For mobile stacking */
            sm:margin-top: 0;
        }
        .btn-link-header:hover { background-color: #FF6F00; transform: translateY(-1px); }
        .btn-link-header i { margin-right: 0.5rem; }


        .form-section {
            background-color: white;
            padding: 2rem; /* p-8 */
            border-radius: 0.75rem; /* rounded-xl */
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            margin-bottom: 2.5rem; /* mb-10 */
        }
        .form-section h2 {
            font-family: 'Merriweather', serif;
            color: #6D4C41; /* Deep Warm Brown */
            font-size: 1.5rem; /* text-2xl */
            font-weight: 700;
            margin-bottom: 1.5rem; /* mb-6 */
            border-bottom: 1px solid #E0E0E0;
            padding-bottom: 0.75rem;
        }
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: #555555; margin-bottom: 0.375rem; }
        .form-input, .form-textarea, .form-select {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border: 1px solid #BDBDBD;
            border-radius: 0.375rem; /* rounded-md */
            background-color: #fff;
            color: #424242;
            font-size: 0.9rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .form-input:focus, .form-textarea:focus, .form-select:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            border-color: #FF8F00;
            box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3);
        }
        .form-textarea { min-height: 100px; }
        .form-checkbox { height: 1.125rem; width: 1.125rem; border-radius: 0.25rem; border-color: #BDBDBD; color: #FF8F00; focus:ring-offset-0 focus:ring-2 focus:ring-opacity-50 focus:ring-FF8F00; }

        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.625rem 1.25rem; border-radius: 0.5rem; font-weight: 500; text-decoration: none; transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease; border: none; cursor: pointer; }
        .btn-primary { background-color: #FF8F00; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn-primary:hover { background-color: #FF6F00; transform: translateY(-1px); box-shadow: 0 3px 6px rgba(0,0,0,0.15); }
        .btn-secondary { background-color: #E0E0E0; color: #424242; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .btn-secondary:hover { background-color: #BDBDBD; transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn i { margin-right: 0.5rem; }

        .table-wrapper { overflow-x: auto; background-color: white; border: 1px solid #E0E0E0; border-radius: 0.75rem; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        table { min-width: 100%; }
        th { background-color: #F5F5F5; padding: 0.875rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; color: #757575; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 2px solid #E0E0E0;}
        td { padding: 0.875rem 1rem; font-size: 0.875rem; color: #424242; border-bottom: 1px solid #EEEEEE; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #FAFAFA; }
        tbody tr:hover { background-color: #FFF8E1; }

        .item-image-preview-sm { width: 50px; height: 50px; object-fit: cover; border-radius: 0.375rem; border: 1px solid #E0E0E0; }
        .item-image-preview-lg { max-width: 100px; max-height: 100px; object-fit: cover; border-radius: 0.375rem; border: 1px solid #E0E0E0; margin-top: 0.5rem; }
        
        .status-badge { padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; line-height: 1; display: inline-block; }
        .status-yes { background-color: #E8F5E9; color: #2E7D32; } /* Green */
        .status-no { background-color: #FFEBEE; color: #C62828; } /* Red */

        .action-icon { font-size: 1.125rem; transition: color 0.2s ease; }
        .action-edit:hover { color: #FFA000; } /* Amber */
        .action-delete:hover { color: #D32F2F; } /* Red */
        
        /* Notification Styling */
        .notification { padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; border-left-width: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .notification-success { background-color: #E8F5E9; border-color: #4CAF50; color: #2E7D32; }
        .notification-error { background-color: #FFEBEE; border-color: #F44336; color: #C62828; }
        .notification i { margin-right: 0.75rem; }

    </style>
</head>
<body>
    <header class="top-header-bar">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row justify-between items-center">
            <h1>MyRestaurant Admin</h1>
            <div class="user-info text-right mt-3 sm:mt-0 text-sm">
                <p>Logged in as: <strong class="staff-name"><?= htmlspecialchars($_SESSION['full_name']) ?></strong> (Admin)</p>
                <a href="logout.php" class="logout-link text-xs"><i class="fas fa-sign-out-alt mr-1"></i>Logout</a>
            </div>
        </div>
    </header>

    <div class="admin-container">
        <div class="page-section-header">
            <div>
                <h1 class="page-title-main">Menu Management</h1>
                <p class="page-subtitle-main">Add, edit, and manage all restaurant menu items.</p>
            </div>
            <a href="staff_dashboard.php" class="btn-link-header"><i class="fas fa-arrow-left"></i>Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="notification notification-success" role="alert">
                <p><i class="fas fa-check-circle"></i><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="notification notification-error" role="alert">
                <p><i class="fas fa-exclamation-triangle"></i><?= htmlspecialchars($error_message) ?></p>
            </div>
        <?php endif; ?>

        <div class="form-section" id="menu-form-section">
            <h2><?= $edit_mode ? 'Edit Menu Item' : 'Add New Menu Item' ?></h2>
            <form action="admin_manage_menu.php<?= $edit_mode && isset($menu_item_to_edit['item_id']) ? '#menu-item-'.$menu_item_to_edit['item_id'] : '' ?>" method="POST" enctype="multipart/form-data">
                <?php if ($edit_mode && isset($menu_item_to_edit['item_id'])): ?>
                    <input type="hidden" name="item_id" value="<?= htmlspecialchars($menu_item_to_edit['item_id']) ?>">
                    <input type="hidden" name="current_image_url" value="<?= htmlspecialchars($menu_item_to_edit['image_url'] ?? '') ?>">
                <?php endif; ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <label for="item_name" class="form-label">Item Name <span class="text-red-500">*</span></label>
                        <input type="text" name="item_name" id="item_name" class="form-input" value="<?= htmlspecialchars($menu_item_to_edit['item_name'] ?? $_POST['item_name'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="price" class="form-label">Price (RM) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" id="price" step="0.01" min="0.01" class="form-input" value="<?= htmlspecialchars($menu_item_to_edit['price'] ?? $_POST['price'] ?? '') ?>" required>
                    </div>
                    <div class="md:col-span-2">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-textarea"><?= htmlspecialchars($menu_item_to_edit['description'] ?? $_POST['description'] ?? '') ?></textarea>
                    </div>
                     <div>
                        <label for="item_category_select" class="form-label">Category <span class="text-red-500">*</span></label>
                        <select name="item_category_select" id="item_category_select" class="form-select">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= (isset($menu_item_to_edit['item_category']) && $menu_item_to_edit['item_category'] == $cat) || (isset($_POST['item_category_select']) && $_POST['item_category_select'] == $cat) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucwords($cat)) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="_new_category_" <?= (isset($_POST['item_category_select']) && $_POST['item_category_select'] == '_new_category_') ? 'selected' : '' ?>>(New Category)</option>
                        </select>
                    </div>
                    <div id="new_category_input_div" style="display:none;">
                        <label for="item_category_new" class="form-label">New Category Name <span class="text-red-500">*</span></label>
                        <input type="text" name="item_category_new" id="item_category_new" class="form-input" value="<?= htmlspecialchars($_POST['item_category_new'] ?? ($edit_mode && isset($menu_item_to_edit['item_category']) && !in_array($menu_item_to_edit['item_category'], $categories) ? $menu_item_to_edit['item_category'] : '') ?? '') ?>">
                    </div>

                    <div>
                        <label for="item_image" class="form-label">Item Image <?= $edit_mode && !empty($menu_item_to_edit['image_url']) ? '(Leave blank to keep current)' : '' ?></label>
                        <input type="file" name="item_image" id="item_image" class="form-input" accept="image/jpeg,image/png,image/gif,image/webp">
                        <?php if ($edit_mode && !empty($menu_item_to_edit['image_url']) && file_exists($menu_item_to_edit['image_url'])): ?>
                            <div class="mt-2">
                                <span class="text-xs text-gray-500">Current:</span>
                                <img src="<?= htmlspecialchars($menu_item_to_edit['image_url']) ?>?t=<?= time() ?>" alt="Current Image" class="item-image-preview-lg">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="md:col-span-2 flex items-center mt-3">
                        <input type="checkbox" name="is_available" id="is_available" value="1" class="form-checkbox" <?= (isset($menu_item_to_edit['is_available']) && $menu_item_to_edit['is_available'] == 1) || (isset($_POST['is_available'])) || (!$edit_mode && !isset($_POST['is_available'])) ? 'checked' : '' ?>>
                        <label for="is_available" class="ml-2 block text-sm text-gray-700">Item is Available</label>
                    </div>
                </div>
                <div class="mt-8 flex justify-end space-x-3">
                     <?php if ($edit_mode): ?>
                        <a href="admin_manage_menu.php" class="btn btn-secondary"><i class="fas fa-times"></i>Cancel Edit</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-<?= $edit_mode ? 'save' : 'plus-circle' ?>"></i><?= $edit_mode ? 'Update Item' : 'Add Item' ?>
                    </button>
                </div>
            </form>
        </div>

        <div class="form-section">
            <h2>Current Menu Items</h2>
            <div class="table-wrapper">
                <table class="min-w-full">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($menu_items_display)): ?>
                            <?php foreach ($menu_items_display as $item): ?>
                                <tr id="menu-item-<?= $item['item_id'] ?>">
                                    <td>
                                        <?php if (!empty($item['image_url']) && file_exists($item['image_url'])): ?>
                                            <img src="<?= htmlspecialchars($item['image_url']) ?>?t=<?= time() ?>" alt="<?= htmlspecialchars($item['item_name']) ?>" class="item-image-preview-sm">
                                        <?php else: ?>
                                            <div class="w-[50px] h-[50px] bg-gray-200 flex items-center justify-center rounded-md text-gray-400 text-xs">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['item_name']) ?></td>
                                    <td><?= htmlspecialchars(ucwords($item['item_category'])) ?></td>
                                    <td class="text-right">RM <?= number_format($item['price'], 2) ?></td>
                                    <td>
                                        <span class="status-badge <?= $item['is_available'] ? 'status-yes' : 'status-no' ?>">
                                            <?= $item['is_available'] ? 'Yes' : 'No' ?>
                                        </span>
                                    </td>
                                    <td class="space-x-3">
                                        <a href="admin_manage_menu.php?action=edit&id=<?= $item['item_id'] ?>#menu-form-section" class="action-edit" title="Edit">
                                            <i class="fas fa-edit action-icon"></i>
                                        </a>
                                        <a href="admin_manage_menu.php?action=delete&id=<?= $item['item_id'] ?>"
                                           class="action-delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete \'<?= htmlspecialchars(addslashes($item['item_name'])) ?>\'? This action cannot be undone.');">
                                            <i class="fas fa-trash-alt action-icon"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-6 text-gray-500">No menu items found. Add one using the form above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categorySelect = document.getElementById('item_category_select');
            const newCategoryInputDiv = document.getElementById('new_category_input_div');
            const newCategoryInput = document.getElementById('item_category_new');

            function toggleNewCategoryInput() {
                if (categorySelect.value === '_new_category_') {
                    newCategoryInputDiv.style.display = 'block';
                    newCategoryInput.required = true;
                } else {
                    newCategoryInputDiv.style.display = 'none';
                    newCategoryInput.required = false;
                    // Do not clear if it's an edit mode and the value is for the current item
                    <?php if (!$edit_mode || (isset($menu_item_to_edit['item_category']) && in_array($menu_item_to_edit['item_category'], $categories))): ?>
                        newCategoryInput.value = '';
                    <?php endif; ?>
                }
            }

            categorySelect.addEventListener('change', toggleNewCategoryInput);
            
            // Initial check on page load
            toggleNewCategoryInput();

             // If an edit populated new_category_input, ensure dropdown is set to "New Category"
            <?php if ($edit_mode && isset($menu_item_to_edit['item_category']) && !in_array($menu_item_to_edit['item_category'], $categories) && !empty($menu_item_to_edit['item_category'])): ?>
                if (newCategoryInput.value.trim() !== '') {
                    categorySelect.value = '_new_category_';
                    toggleNewCategoryInput(); // Re-run to ensure visibility and requirement
                }
            <?php endif; ?>

            // If form submitted with POST and there was an error, check if _new_category_ was selected
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['item_category_select']) && $_POST['item_category_select'] === '_new_category_')): ?>
                categorySelect.value = '_new_category_';
                toggleNewCategoryInput(); // Re-run to ensure visibility and requirement
            <?php endif; ?>

            // Scroll to form if editing or error
            <?php if ($edit_mode || !empty($error_message)): ?>
                const formSection = document.getElementById('menu-form-section');
                if(formSection) {
                    formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            <?php endif; ?>
        });
    </script>
    <?php $conn->close(); ?>
</body>
</html>