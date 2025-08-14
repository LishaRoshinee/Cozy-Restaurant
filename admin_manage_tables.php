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
$error_message = '';
if (isset($_SESSION['admin_table_message'])) {
    $message = $_SESSION['admin_table_message'];
    unset($_SESSION['admin_table_message']);
}
if (isset($_SESSION['admin_table_error'])) {
    $error_message = $_SESSION['admin_table_error'];
    unset($_SESSION['admin_table_error']);
}

$edit_mode = false;
$table_to_edit = null;
$qr_code_image_directory = 'qrcodes/';
if (!is_dir($qr_code_image_directory)) {
    if (!mkdir($qr_code_image_directory, 0775, true) && !is_dir($qr_code_image_directory)) {
        // This will be caught later if QR generation is attempted, but good to log early
        error_log('Failed to create QR code directory: ' . $qr_code_image_directory);
    }
}

// Function to generate and save QR code image (using qrserver.com API)
function generateAndSaveQrImage($table_id_for_filename, $qr_value) {
    global $qr_code_image_directory, $conn; // Pass $conn if needed for DB ops inside, though not for this API version
    $local_error_for_qr = ''; // Use a local variable for errors within this function

    if (empty($qr_value)) {
        $local_error_for_qr = "QR code value (URL) cannot be empty.";
        error_log("QR Generation Error: QR value is empty.");
        return ['path' => null, 'error' => $local_error_for_qr];
    }
    if (filter_var($qr_value, FILTER_VALIDATE_URL) === false) {
        $local_error_for_qr = "Invalid URL provided for QR code: " . htmlspecialchars($qr_value);
        error_log("QR Generation Error: Invalid URL: " . $qr_value);
        return ['path' => null, 'error' => $local_error_for_qr];
    }

    $data_for_api = urlencode($qr_value);
    $size = "300x300";
    $qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size={$size}&data={$data_for_api}&format=png&qzone=1&margin=10";

    if (!is_dir($qr_code_image_directory) || !is_writable($qr_code_image_directory)) {
        $log_msg = 'QR code directory does not exist or is not writable: ' . $qr_code_image_directory;
        error_log($log_msg);
        $local_error_for_qr = $log_msg . " Check server permissions.";
        return ['path' => null, 'error' => $local_error_for_qr];
    }

    $id_part = ($table_id_for_filename > 0) ? $table_id_for_filename : 'temp_new';
    // Use a consistent naming scheme, perhaps based on table_number if available, or a unique ID
    $filename = 'table_qr_' . $id_part . '_' . time() . '.png';
    $file_path = $qr_code_image_directory . $filename;

    try {
        $qr_image_data = @file_get_contents($qr_api_url);
        if ($qr_image_data === false) {
            $last_error = error_get_last();
            $api_error_msg = $last_error ? " (API Error: " . $last_error['message'] . ")" : "";
            $log_msg = "Failed to fetch QR code from API: " . $qr_api_url . $api_error_msg;
            error_log($log_msg);
            $local_error_for_qr = "Failed to retrieve QR code. Check internet or try again later.";
            return ['path' => null, 'error' => $local_error_for_qr];
        }

        if (file_put_contents($file_path, $qr_image_data) === false) {
            $log_msg = "Failed to save QR code image to: " . $file_path;
            error_log($log_msg);
            $local_error_for_qr = "Failed to save QR code image. Check server write permissions for '" . $qr_code_image_directory . "'.";
            return ['path' => null, 'error' => $local_error_for_qr];
        }
        return ['path' => $file_path, 'error' => null];
    } catch (Throwable $e) {
        $log_msg = "Unexpected error during QR Code generation (API method) for (value: $qr_value): " . $e->getMessage();
        error_log($log_msg . "\nStack trace: " . $e->getTraceAsString());
        $local_error_for_qr = "Unexpected QR code generation error: " . htmlspecialchars($e->getMessage());
        return ['path' => null, 'error' => $local_error_for_qr];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $table_number = trim($_POST['table_number']);
    $qr_code_value_input = trim($_POST['qr_code_value']);
    $status = $_POST['status'] ?? 'available';
    $table_id_to_update = isset($_POST['table_id']) ? (int)$_POST['table_id'] : null;
    $current_qr_image_path = $_POST['current_qr_image_path'] ?? '';
    $local_error_message = ''; // Use local error for this block

    if (empty($table_number)) {
        $local_error_message = "Table Number is required.";
    } elseif (empty($qr_code_value_input) || !filter_var($qr_code_value_input, FILTER_VALIDATE_URL)) {
        $local_error_message = "A valid QR Code URL is required (e.g., http://yourrestaurant.com/menu?table_id=XYZ).";
    } else {
        $new_qr_image_path = $current_qr_image_path;
        $regenerate_qr = false;
        $old_qr_to_delete_on_success = null; // Store path of old QR to delete only if new one is successful

        // Determine if QR needs regeneration
        if ($table_id_to_update) { // Editing an existing table
            $stmt_check_url = $conn->prepare("SELECT qr_code_value FROM tables WHERE table_id = ?");
            if ($stmt_check_url) {
                $stmt_check_url->bind_param("i", $table_id_to_update);
                $stmt_check_url->execute();
                $res_check_url = $stmt_check_url->get_result();
                $row_check_url = $res_check_url->fetch_assoc();
                if ($row_check_url && $row_check_url['qr_code_value'] != $qr_code_value_input) {
                    $regenerate_qr = true;
                    if(!empty($current_qr_image_path)) $old_qr_to_delete_on_success = $current_qr_image_path;
                }
                $stmt_check_url->close();
            }
        } else { // Adding a new table
            $regenerate_qr = true;
        }
        if (isset($_POST['force_regenerate_qr'])) { // User explicitly wants to regenerate
            $regenerate_qr = true;
            if(!empty($current_qr_image_path)) $old_qr_to_delete_on_success = $current_qr_image_path;
        }

        if ($regenerate_qr) {
            $qr_result = generateAndSaveQrImage($table_id_to_update ?? 0, $qr_code_value_input);
            if ($qr_result['path']) {
                $new_qr_image_path = $qr_result['path'];
            } else {
                $local_error_message = $qr_result['error'] ?: "Failed to generate new QR code image. Unknown error.";
            }
        }

        if (empty($local_error_message)) {
            if ($table_id_to_update) {
                $stmt = $conn->prepare("UPDATE tables SET table_number = ?, status = ?, qr_code_value = ?, qr_code_image_path = ? WHERE table_id = ?");
                if ($stmt) {
                    $stmt->bind_param("ssssi", $table_number, $status, $qr_code_value_input, $new_qr_image_path, $table_id_to_update);
                    if ($stmt->execute()) {
                        if ($regenerate_qr && $old_qr_to_delete_on_success && file_exists($old_qr_to_delete_on_success) && $old_qr_to_delete_on_success != $new_qr_image_path) {
                            @unlink($old_qr_to_delete_on_success);
                        }
                        $_SESSION['admin_table_message'] = "Table updated successfully." . ($regenerate_qr && $new_qr_image_path ? " New QR code generated." : "");
                    } else { $_SESSION['admin_table_error'] = "Error updating table: " . $stmt->error; }
                    $stmt->close();
                } else { $_SESSION['admin_table_error'] = "Prepare failed (update table): " . $conn->error; }
            } else { // Add new table
                $check_stmt = $conn->prepare("SELECT table_id FROM tables WHERE table_number = ?");
                if ($check_stmt) {
                    $check_stmt->bind_param("s", $table_number);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    if ($check_result->num_rows > 0) {
                        $local_error_message = "Table Number '$table_number' already exists.";
                        if($new_qr_image_path && file_exists($new_qr_image_path) && $new_qr_image_path !== $current_qr_image_path) @unlink($new_qr_image_path); // Clean up newly generated QR if table num exists
                    } else {
                        if ($new_qr_image_path) { // Ensure QR was generated for new table
                            $stmt = $conn->prepare("INSERT INTO tables (table_number, status, qr_code_value, qr_code_image_path) VALUES (?, ?, ?, ?)");
                            if ($stmt) {
                                $stmt->bind_param("ssss", $table_number, $status, $qr_code_value_input, $new_qr_image_path);
                                if ($stmt->execute()) {
                                    $_SESSION['admin_table_message'] = "New table added successfully. QR code generated.";
                                } else {
                                    $_SESSION['admin_table_error'] = "Error adding table: " . $stmt->error;
                                    if($new_qr_image_path && file_exists($new_qr_image_path)) @unlink($new_qr_image_path); // Clean up QR if insert fails
                                }
                                $stmt->close();
                            } else {
                                $_SESSION['admin_table_error'] = "Prepare failed (add table): " . $conn->error;
                                if($new_qr_image_path && file_exists($new_qr_image_path)) @unlink($new_qr_image_path);
                            }
                        } else {
                            $local_error_message = "QR code image path is missing due to earlier error. Could not add table.";
                        }
                    }
                    $check_stmt->close();
                } else { $local_error_message = "Prepare failed (check table num): " . $conn->error; }
            }
        }
    }
    if(!empty($local_error_message)) {
        $_SESSION['admin_table_error'] = $local_error_message;
    }
    if(empty($local_error_message)) {
        header("Location: admin_manage_tables.php");
        exit();
    } else {
        $error_message = $local_error_message;
        $table_to_edit = [
            'table_id' => $table_id_to_update,
            'table_number' => $table_number,
            'qr_code_value' => $qr_code_value_input,
            'status' => $status,
            'qr_code_image_path' => $current_qr_image_path // Keep old path if new one failed
        ];
        if($table_id_to_update) $edit_mode = true;
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $table_id_to_delete = (int)$_GET['id'];
    $qr_image_to_delete_path = null;
    $stmt_get_qr = $conn->prepare("SELECT qr_code_image_path FROM tables WHERE table_id = ?");
    if($stmt_get_qr){
        $stmt_get_qr->bind_param("i", $table_id_to_delete);
        $stmt_get_qr->execute();
        $res_get_qr = $stmt_get_qr->get_result();
        if($row_get_qr = $res_get_qr->fetch_assoc()){ $qr_image_to_delete_path = $row_get_qr['qr_code_image_path']; }
        $stmt_get_qr->close();
    }
    $stmt_delete = $conn->prepare("DELETE FROM tables WHERE table_id = ?");
    if ($stmt_delete) {
        $stmt_delete->bind_param("i", $table_id_to_delete);
        if ($stmt_delete->execute()) {
            if (!empty($qr_image_to_delete_path) && file_exists($qr_image_to_delete_path)) {
                @unlink($qr_image_to_delete_path);
            }
            $_SESSION['admin_table_message'] = "Table deleted successfully.";
        } else { $_SESSION['admin_table_error'] = "Error deleting table: " . $stmt_delete->error . ". Check for linked orders."; }
        $stmt_delete->close();
    } else { $_SESSION['admin_table_error'] = "Prepare failed (delete table): " . $conn->error; }
    header("Location: admin_manage_tables.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_mode = true;
    $table_id_to_edit_get = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM tables WHERE table_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $table_id_to_edit_get);
        $stmt->execute();
        $result = $stmt->get_result();
        $table_to_edit = $result->fetch_assoc();
        if (!$table_to_edit) {
            $_SESSION['admin_table_error'] = "Table not found for editing.";
            $edit_mode = false;
            header("Location: admin_manage_tables.php"); exit();
        }
        $stmt->close();
    } else {
        $_SESSION['admin_table_error'] = "Prepare failed (fetch table): " . $conn->error;
        $edit_mode = false;
        header("Location: admin_manage_tables.php"); exit();
    }
}

$tables_list = [];
$result_display = $conn->query("SELECT * FROM tables ORDER BY CAST(table_number AS UNSIGNED), table_number ASC"); // Better sorting for numeric table numbers
if ($result_display) {
    while ($row_display = $result_display->fetch_assoc()) {
        $tables_list[] = $row_display;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Tables & QR Codes</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Roboto', sans-serif; background-color: #fdf8f2; }
        .top-header-bar { background-color: #6D4C41; color: #fdf8f2; padding: 1rem 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .top-header-bar h1 { font-family: 'Merriweather', serif; font-size: 1.75rem; font-weight: 700; }
        .top-header-bar .user-info p { margin-bottom: 0.1rem; }
        .top-header-bar .user-info .staff-name { color: #ffab40; }
        .top-header-bar .user-info .logout-link { color: #ffcc80; transition: color 0.2s ease; }
        .top-header-bar .user-info .logout-link:hover { color: #ffffff; }

        .admin-container { max-width: 64rem; margin: 2rem auto; padding: 2rem; }
        .page-section-header { display: flex; flex-direction: column; sm:flex-direction: row; justify-content: space-between; align-items: flex-start; sm:align-items: center; margin-bottom: 1.5rem; }
        .page-title-main { font-family: 'Merriweather', serif; color: #8D6E63; font-size: 2rem; margin-bottom: 0.25rem; }
        .page-subtitle-main { font-size: 0.95rem; color: #757575; }
        .btn-link-header { background-color: #FF8F00; color: white; padding: 0.625rem 1.25rem; border-radius: 0.5rem; text-decoration: none; display: inline-flex; align-items: center; font-weight: 500; transition: background-color 0.2s ease, transform 0.15s ease; margin-top: 0.5rem; sm:margin-top: 0; }
        .btn-link-header:hover { background-color: #FF6F00; transform: translateY(-1px); }
        .btn-link-header i { margin-right: 0.5rem; }

        .form-section { background-color: white; padding: 2rem; border-radius: 0.75rem; box-shadow: 0 6px 18px rgba(0,0,0,0.08); margin-bottom: 2.5rem; }
        .form-section h2 { font-family: 'Merriweather', serif; color: #6D4C41; font-size: 1.5rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid #E0E0E0; padding-bottom: 0.75rem; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: #555555; margin-bottom: 0.375rem; }
        .form-input, .form-select { width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #BDBDBD; border-radius: 0.375rem; background-color: #fff; color: #424242; font-size: 0.9rem; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
        .form-input:focus, .form-select:focus { outline: 2px solid transparent; outline-offset: 2px; border-color: #FF8F00; box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3); }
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
        .qr-code-cell img { width: 50px; height: 50px; object-fit: contain; border: 1px solid #E0E0E0; border-radius: 0.25rem; cursor: pointer; transition: transform 0.2s ease; }
        .qr-code-cell img:hover { transform: scale(1.1); }
        .qr-code-cell .no-qr { width: 50px; height: 50px; background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 0.25rem; color: #aaa; font-size: 0.8rem; }

        .status-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; line-height: 1; display: inline-block; text-transform: capitalize; }
        .status-available { background-color: #E8F5E9; color: #2E7D32; } /* Green */
        .status-occupied { background-color: #FFF8E1; color: #FFA000; } /* Amber */
        .status-reserved { background-color: #FFEBEE; color: #C62828; } /* Red */

        .action-icon { font-size: 1.125rem; transition: color 0.2s ease; }
        .action-edit:hover { color: #FFA000; }
        .action-delete:hover { color: #D32F2F; }

        .notification { padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; border-left-width: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .notification-success { background-color: #E8F5E9; border-color: #4CAF50; color: #2E7D32; }
        .notification-error { background-color: #FFEBEE; border-color: #F44336; color: #C62828; }
        .notification i { margin-right: 0.75rem; }

        .qr-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.75); animation: fadeInModal 0.3s ease-out; }
        .qr-modal-content { background-color: #fff; margin: 10% auto; padding: 25px 30px; border-radius: 10px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.2); position: relative; animation: slideInModal 0.3s ease-out; }
        .qr-modal-content img { max-width: 100%; height: auto; margin-bottom: 20px; border: 1px solid #eee; border-radius: 5px; }
        .close-modal { color: #555; position: absolute; top: 10px; right: 15px; font-size: 30px; font-weight: bold; cursor: pointer; line-height: 1; }
        .close-modal:hover, .close-modal:focus { color: #FF6F00; }
        @keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideInModal { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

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
                <h1 class="page-title-main">Table & QR Code Management</h1>
                <p class="page-subtitle-main">Add, edit, and manage restaurant tables and their associated QR codes.</p>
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

        <div class="form-section" id="table-form-section">
            <h2><?= $edit_mode ? 'Edit Table Details' : 'Add New Table' ?></h2>
            <form action="admin_manage_tables.php<?= $edit_mode && isset($table_to_edit['table_id']) ? '#table-row-'.$table_to_edit['table_id'] : '' ?>" method="POST">
                <?php if ($edit_mode && isset($table_to_edit['table_id'])): ?>
                    <input type="hidden" name="table_id" value="<?= htmlspecialchars($table_to_edit['table_id']) ?>">
                    <input type="hidden" name="current_qr_image_path" value="<?= htmlspecialchars($table_to_edit['qr_code_image_path'] ?? '') ?>">
                <?php endif; ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <label for="table_number" class="form-label">Table Number/Name <span class="text-red-500">*</span></label>
                        <input type="text" name="table_number" id="table_number" class="form-input" value="<?= htmlspecialchars($table_to_edit['table_number'] ?? $_POST['table_number'] ?? '') ?>" required>
                    </div>
                     <div>
                        <label for="status" class="form-label">Status <span class="text-red-500">*</span></label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="available" <?= (isset($table_to_edit['status']) && $table_to_edit['status'] == 'available') || (isset($_POST['status']) && $_POST['status'] == 'available') ? 'selected' : '' ?>>Available</option>
                            <option value="occupied" <?= (isset($table_to_edit['status']) && $table_to_edit['status'] == 'occupied') || (isset($_POST['status']) && $_POST['status'] == 'occupied') ? 'selected' : '' ?>>Occupied</option>
                            <option value="reserved" <?= (isset($table_to_edit['status']) && $table_to_edit['status'] == 'reserved') || (isset($_POST['status']) && $_POST['status'] == 'reserved') ? 'selected' : '' ?>>Reserved</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="qr_code_value" class="form-label">QR Code URL <span class="text-red-500">*</span></label>
                        <input type="url" name="qr_code_value" id="qr_code_value" class="form-input" placeholder="e.g., <?= htmlspecialchars($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF'])) ?>/menu.php?table_id=[TABLE_ID]" value="<?= htmlspecialchars($table_to_edit['qr_code_value'] ?? $_POST['qr_code_value'] ?? '') ?>" required>
                        <p class="text-xs text-gray-500 mt-1">This URL will be encoded. Example: `http://yourdomain.com/menu.php?table_id=TABLE_ID_HERE`</p>
                    </div>
                    <?php if ($edit_mode): ?>
                    <div class="md:col-span-2 flex items-center mt-2">
                        <input type="checkbox" name="force_regenerate_qr" id="force_regenerate_qr" value="1" class="form-checkbox">
                        <label for="force_regenerate_qr" class="ml-2 block text-sm text-gray-700">Force Regenerate QR Code (if URL changed or image missing)</label>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="mt-8 flex justify-end space-x-3">
                    <?php if ($edit_mode): ?>
                        <a href="admin_manage_tables.php" class="btn btn-secondary"><i class="fas fa-times"></i>Cancel Edit</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-<?= $edit_mode ? 'save' : 'plus-circle' ?>"></i><?= $edit_mode ? 'Update Table' : 'Add Table' ?>
                    </button>
                </div>
            </form>
        </div>

        <div class="form-section">
            <h2>Current Restaurant Tables</h2>
            <div class="table-wrapper">
                <table class="min-w-full">
                    <thead>
                        <tr>
                            <th>Table No.</th>
                            <th>QR Code URL</th>
                            <th>QR Image</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($tables_list)): ?>
                            <?php foreach ($tables_list as $table): ?>
                                <tr id="table-row-<?= $table['table_id'] ?>">
                                    <td><?= htmlspecialchars($table['table_number']) ?></td>
                                    <td class="text-xs" style="max-width: 200px; overflow-wrap: break-word;">
                                        <a href="<?= htmlspecialchars($table['qr_code_value']) ?>" target="_blank" class="text-blue-600 hover:underline">
                                            <?= htmlspecialchars($table['qr_code_value']) ?>
                                        </a>
                                    </td>
                                    <td class="qr-code-cell">
                                        <?php if (!empty($table['qr_code_image_path']) && file_exists($table['qr_code_image_path'])): ?>
                                            <img src="<?= htmlspecialchars($table['qr_code_image_path']) ?>?t=<?= time() ?>" alt="QR for <?= htmlspecialchars($table['table_number']) ?>" onclick="showQrModal('<?= htmlspecialchars($table['qr_code_image_path']) ?>?t=<?= time() ?>', '<?= htmlspecialchars($table['table_number']) ?>')">
                                        <?php else: ?>
                                            <div class="no-qr" title="QR code not generated or image file is missing. Edit table to generate/regenerate."><i class="fas fa-qrcode"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower(htmlspecialchars($table['status'])) ?>">
                                            <?= htmlspecialchars(ucfirst($table['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="space-x-3">
                                        <a href="admin_manage_tables.php?action=edit&id=<?= $table['table_id'] ?>#table-form-section" class="action-edit" title="Edit">
                                            <i class="fas fa-edit action-icon"></i>
                                        </a>
                                        <a href="admin_manage_tables.php?action=delete&id=<?= $table['table_id'] ?>"
                                           class="action-delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete table \'<?= htmlspecialchars(addslashes($table['table_number'])) ?>\'? This will also delete its QR code image.');">
                                            <i class="fas fa-trash-alt action-icon"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-6 text-gray-500">No tables found. Add one using the form above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="qrModal" class="qr-modal">
        <div class="qr-modal-content">
            <span class="close-modal" onclick="closeQrModal()" title="Close">×</span>
            <h3 id="qrModalTitle" class="text-xl font-semibold mb-4 text-gray-700">QR Code</h3>
            <img id="qrModalImage" src="" alt="Enlarged QR Code">
            <a id="qrModalDownloadLink" href="#" download="qr_code.png" class="btn btn-primary mt-4"><i class="fas fa-download"></i>Download QR</a>
        </div>
    </div>

    <?php $conn->close(); ?>
    <script>
        const qrModal = document.getElementById('qrModal');
        const qrModalImage = document.getElementById('qrModalImage');
        const qrModalTitle = document.getElementById('qrModalTitle');
        const qrModalDownloadLink = document.getElementById('qrModalDownloadLink');

        function showQrModal(imageSrc, tableNumber) {
            qrModalImage.src = imageSrc;
            qrModalTitle.textContent = 'QR Code for Table ' + tableNumber;
            qrModalDownloadLink.href = imageSrc;
            qrModalDownloadLink.download = 'qr_table_' + tableNumber.replace(/\s+/g, '_') + '.png';
            qrModal.style.display = "flex"; // Use flex for centering
        }

        function closeQrModal() {
            qrModal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == qrModal) {
                closeQrModal();
            }
        }
        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape" && qrModal.style.display === "flex") {
                closeQrModal();
            }
        });
        
        // Scroll to form if editing or error after POST
        <?php if (($edit_mode && $_SERVER['REQUEST_METHOD'] !== 'POST') || (!empty($error_message) && $_SERVER['REQUEST_METHOD'] === 'POST')): ?>
            const formSection = document.getElementById('table-form-section');
            if(formSection) {
                formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        <?php endif; ?>
    </script>
</body>
</html>