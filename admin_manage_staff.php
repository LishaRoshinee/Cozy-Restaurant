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
if (isset($_SESSION['admin_staff_message'])) {
    $message = $_SESSION['admin_staff_message'];
    unset($_SESSION['admin_staff_message']);
}
if (isset($_SESSION['admin_staff_error'])) {
    $error_message = $_SESSION['admin_staff_error'];
    unset($_SESSION['admin_staff_error']);
}

$edit_mode = false;
$staff_member_to_edit = null;
$available_roles = ['admin', 'waiter', 'kitchen']; // Define available roles

// Handle Add/Edit Staff Member
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $staff_id_to_update = isset($_POST['staff_id']) ? (int)$_POST['staff_id'] : null;
    $local_error_message = '';


    if (empty($name) || empty($email) || empty($role)) {
        $local_error_message = "Name, Email, and Role are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $local_error_message = "Invalid email format.";
    } elseif (!in_array($role, $available_roles)) {
        $local_error_message = "Invalid role selected.";
    } else {
        // Check for email uniqueness if adding, or if email changed during update
        $email_check_sql = "SELECT staff_id FROM staff WHERE email = ?";
        if ($staff_id_to_update) {
            $email_check_sql .= " AND staff_id != ?";
        }
        $stmt_email_check = $conn->prepare($email_check_sql);
        if ($stmt_email_check) {
            if ($staff_id_to_update) {
                $stmt_email_check->bind_param("si", $email, $staff_id_to_update);
            } else {
                $stmt_email_check->bind_param("s", $email);
            }
            $stmt_email_check->execute();
            $email_exists_result = $stmt_email_check->get_result();
            if ($email_exists_result->num_rows > 0) {
                $local_error_message = "This email address is already in use by another staff member.";
            }
            $stmt_email_check->close();
        } else {
            $local_error_message = "Failed to check email uniqueness: " . $conn->error;
        }

        if (empty($local_error_message)) {
            if ($staff_id_to_update) { // --- UPDATE STAFF ---
                $update_sql = "UPDATE staff SET name = ?, email = ?, role = ?";
                $types = "sss";
                $params = [$name, $email, $role];

                if (!empty($password)) {
                    if (strlen($password) < 6) {
                        $local_error_message = "Password must be at least 6 characters long.";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $update_sql .= ", password = ?";
                        $types .= "s";
                        $params[] = $hashed_password;
                    }
                }
                $update_sql .= " WHERE staff_id = ?";
                $types .= "i";
                $params[] = $staff_id_to_update;

                if (empty($local_error_message)) {
                    $stmt = $conn->prepare($update_sql);
                    if ($stmt) {
                        $stmt->bind_param($types, ...$params);
                        if ($stmt->execute()) {
                            $_SESSION['admin_staff_message'] = "Staff member updated successfully.";
                        } else { $_SESSION['admin_staff_error'] = "Error updating staff: " . $stmt->error; }
                        $stmt->close();
                    } else { $_SESSION['admin_staff_error'] = "Prepare failed (update staff): " . $conn->error; }
                }
            } else { // --- ADD NEW STAFF ---
                if (empty($password) || strlen($password) < 6) {
                    $local_error_message = "Password is required and must be at least 6 characters for new staff.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO staff (name, email, role, password) VALUES (?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("ssss", $name, $email, $role, $hashed_password);
                        if ($stmt->execute()) {
                            $_SESSION['admin_staff_message'] = "New staff member added successfully.";
                        } else { $_SESSION['admin_staff_error'] = "Error adding staff: " . $stmt->error; }
                        $stmt->close();
                    } else { $_SESSION['admin_staff_error'] = "Prepare failed (add staff): " . $conn->error; }
                }
            }
        }
    }
    if(!empty($local_error_message)) {
        $_SESSION['admin_staff_error'] = $local_error_message;
    }
    // Redirect to clear POST data and show message, unless there was a local error that should keep form data
    if(empty($local_error_message)) {
        header("Location: admin_manage_staff.php");
        exit();
    } else {
        $error_message = $local_error_message; // Set for display on current page
        // Repopulate $staff_member_to_edit to retain form values on error
        $staff_member_to_edit = [
            'staff_id' => $staff_id_to_update,
            'name' => $name,
            'email' => $email,
            'role' => $role
        ];
        if($staff_id_to_update) $edit_mode = true;
    }
}

// Handle Delete Staff Member
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $staff_id_to_delete = (int)$_GET['id'];
    // Prevent admin from deleting their own account if it's their ID
    if ($staff_id_to_delete == $_SESSION['user_id']) {
         $_SESSION['admin_staff_error'] = "You cannot delete your own account.";
    } else {
        $stmt = $conn->prepare("DELETE FROM staff WHERE staff_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $staff_id_to_delete);
            if ($stmt->execute()) {
                $_SESSION['admin_staff_message'] = "Staff member deleted successfully.";
            } else { $_SESSION['admin_staff_error'] = "Error deleting staff: " . $stmt->error; }
            $stmt->close();
        } else { $_SESSION['admin_staff_error'] = "Prepare failed (delete staff): " . $conn->error; }
    }
    header("Location: admin_manage_staff.php");
    exit();
}

// Handle Edit Request (Load staff member data into form)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $edit_mode = true;
    $staff_id_to_edit_get = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT staff_id, name, email, role FROM staff WHERE staff_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $staff_id_to_edit_get);
        $stmt->execute();
        $result = $stmt->get_result();
        $staff_member_to_edit = $result->fetch_assoc();
        if (!$staff_member_to_edit) {
            $_SESSION['admin_staff_error'] = "Staff member not found for editing.";
            $edit_mode = false;
            header("Location: admin_manage_staff.php");
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['admin_staff_error'] = "Prepare failed (fetch staff for edit): " . $conn->error;
        $edit_mode = false;
        header("Location: admin_manage_staff.php");
        exit();
    }
}

// Fetch all staff members for display
$staff_list = [];
$result_display = $conn->query("SELECT staff_id, name, email, role, created_at FROM staff ORDER BY name ASC");
if ($result_display) {
    while ($row_display = $result_display->fetch_assoc()) {
        $staff_list[] = $row_display;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Staff</title>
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
        
        .role-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; line-height: 1; display: inline-block; text-transform: capitalize; }
        .role-admin { background-color: #FFF8E1; color: #FFA000; } /* Amber */
        .role-waiter { background-color: #E3F2FD; color: #1976D2; } /* Blue */
        .role-kitchen { background-color: #E8F5E9; color: #2E7D32; } /* Green */

        .action-icon { font-size: 1.125rem; transition: color 0.2s ease; }
        .action-edit:hover { color: #FFA000; }
        .action-delete:hover { color: #D32F2F; }
        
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
                <h1 class="page-title-main">Staff Management</h1>
                <p class="page-subtitle-main">Add, edit, and manage staff accounts and roles.</p>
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

        <div class="form-section" id="staff-form-section">
            <h2><?= $edit_mode ? 'Edit Staff Member' : 'Add New Staff Member' ?></h2>
            <form action="admin_manage_staff.php<?= $edit_mode && isset($staff_member_to_edit['staff_id']) ? '#staff-member-'.$staff_member_to_edit['staff_id'] : '' ?>" method="POST">
                <?php if ($edit_mode && isset($staff_member_to_edit['staff_id'])): ?>
                    <input type="hidden" name="staff_id" value="<?= htmlspecialchars($staff_member_to_edit['staff_id']) ?>">
                <?php endif; ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <label for="name" class="form-label">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" class="form-input" value="<?= htmlspecialchars($staff_member_to_edit['name'] ?? $_POST['name'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="email" class="form-label">Email Address <span class="text-red-500">*</span></label>
                        <input type="email" name="email" id="email" class="form-input" value="<?= htmlspecialchars($staff_member_to_edit['email'] ?? $_POST['email'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="role" class="form-label">Role <span class="text-red-500">*</span></label>
                        <select name="role" id="role" class="form-select" required>
                            <?php foreach ($available_roles as $r): ?>
                                <option value="<?= $r ?>" <?= (isset($staff_member_to_edit['role']) && $staff_member_to_edit['role'] == $r) || (isset($_POST['role']) && $_POST['role'] == $r) ? 'selected' : '' ?>>
                                    <?= ucfirst($r) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="password" class="form-label">Password <?= $edit_mode ? '(Leave blank to keep current)' : '<span class="text-red-500">*</span>' ?></label>
                        <input type="password" name="password" id="password" class="form-input" <?= !$edit_mode ? 'required' : '' ?> minlength="6" placeholder="<?= $edit_mode ? 'New password (min. 6 chars)' : 'Min. 6 characters' ?>">
                    </div>
                </div>
                <div class="mt-8 flex justify-end space-x-3">
                    <?php if ($edit_mode): ?>
                        <a href="admin_manage_staff.php" class="btn btn-secondary"><i class="fas fa-times"></i>Cancel Edit</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-<?= $edit_mode ? 'save' : 'user-plus' ?>"></i><?= $edit_mode ? 'Update Staff' : 'Add Staff' ?>
                    </button>
                </div>
            </form>
        </div>

        <div class="form-section">
            <h2>Current Staff Members</h2>
            <div class="table-wrapper">
                <table class="min-w-full">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($staff_list)): ?>
                            <?php foreach ($staff_list as $staff): ?>
                                <tr id="staff-member-<?= $staff['staff_id'] ?>">
                                    <td><?= htmlspecialchars($staff['name']) ?></td>
                                    <td><?= htmlspecialchars($staff['email']) ?></td>
                                    <td>
                                        <span class="role-badge role-<?= strtolower(htmlspecialchars($staff['role'])) ?>">
                                            <?= htmlspecialchars($staff['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($staff['created_at'])) ?></td>
                                    <td class="space-x-3">
                                        <a href="admin_manage_staff.php?action=edit&id=<?= $staff['staff_id'] ?>#staff-form-section" class="action-edit" title="Edit">
                                            <i class="fas fa-edit action-icon"></i>
                                        </a>
                                        <?php if ($staff['staff_id'] != $_SESSION['user_id']): // Prevent admin from deleting self from this interface ?>
                                        <a href="admin_manage_staff.php?action=delete&id=<?= $staff['staff_id'] ?>"
                                           class="action-delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete staff member \'<?= htmlspecialchars(addslashes($staff['name'])) ?>\'? This action cannot be undone.');">
                                            <i class="fas fa-trash-alt action-icon"></i>
                                        </a>
                                        <?php else: ?>
                                            <span class="text-gray-400 cursor-not-allowed" title="Cannot delete own account">
                                                <i class="fas fa-trash-alt action-icon"></i>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-6 text-gray-500">No staff members found. Add one using the form above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll to form if editing or error after POST
        <?php if (($edit_mode && $_SERVER['REQUEST_METHOD'] !== 'POST') || (!empty($error_message) && $_SERVER['REQUEST_METHOD'] === 'POST')): ?>
            const formSection = document.getElementById('staff-form-section');
            if(formSection) {
                formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        <?php endif; ?>
    });
    </script>
    <?php $conn->close(); ?>
</body>
</html>