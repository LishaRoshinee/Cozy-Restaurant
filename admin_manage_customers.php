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
    // For a production environment, you might want a more user-friendly error page
    die("Database connection error. Please try again later or contact support.");
}

$customers = [];
$search_query = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Validate sort parameters
$valid_sort_columns = ['user_id', 'full_name', 'email', 'phone', 'created_at'];
$valid_sort_orders = ['ASC', 'DESC'];
if (!in_array($sort_by, $valid_sort_columns)) {
    $sort_by = 'created_at';
}
if (!in_array(strtoupper($sort_order), $valid_sort_orders)) {
    $sort_order = 'DESC';
}


$sql = "SELECT user_id, full_name, email, phone, created_at FROM users WHERE user_type = 'online' AND (role = 'customer' OR role IS NULL)";
$params = [];
$types = "";

if (!empty($search_query)) {
    $sql .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%" . $search_query . "%";
    array_push($params, $search_term, $search_term, $search_term);
    $types .= "sss";
}

$sql .= " ORDER BY " . $conn->real_escape_string($sort_by) . " " . $conn->real_escape_string($sort_order);

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    } else {
        error_log("Error fetching customers: " . $stmt->error);
    }
    $stmt->close();
} else {
    error_log("SQL Prepare Error: " . $conn->error);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Customers</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #fdf8f2; /* Warm off-white, parchment-like */
        }

        .top-header-bar {
            background-color: #6D4C41; /* Deep Warm Brown */
            color: #fdf8f2;
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .top-header-bar h1 {
            font-family: 'Merriweather', serif;
            font-size: 1.75rem;
            font-weight: 700;
        }
        .top-header-bar .user-info p { margin-bottom: 0.1rem; }
        .top-header-bar .user-info .staff-name { color: #ffab40; }
        .top-header-bar .user-info .logout-link { color: #ffcc80; transition: color 0.2s ease; }
        .top-header-bar .user-info .logout-link:hover { color: #ffffff; }


        .admin-container {
            max-width: 72rem; /* max-w-6xl */
            margin: 2rem auto;
            background-color: white;
            padding: 2.5rem; /* Increased padding */
            border-radius: 0.75rem; /* rounded-xl */
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        }

        .page-title {
            font-family: 'Merriweather', serif;
            color: #8D6E63; /* Lighter Warm Brown */
            font-size: 2rem; /* text-3xl */
            margin-bottom: 0.5rem;
        }
        .page-subtitle {
            font-size: 0.95rem;
            color: #757575;
            margin-bottom: 1.5rem;
        }

        .btn-primary {
            background-color: #FF8F00; /* Vibrant Amber/Orange */
            color: white;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border: none;
        }
        .btn-primary:hover {
            background-color: #FF6F00;
            transform: translateY(-1px);
            box-shadow: 0 3px 6px rgba(0,0,0,0.15);
        }
        .btn-primary i { margin-right: 0.5rem; }

        .search-filter-bar {
            background-color: #f9f9f7; /* Very light beige for filter bar */
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #E0E0E0;
        }
        .search-filter-bar input[type="text"], .search-filter-bar select {
            padding: 0.625rem 0.75rem;
            border-radius: 0.375rem;
            border: 1px solid #BDBDBD;
            background-color: white;
            color: #424242;
            font-size: 0.9rem;
        }
        .search-filter-bar input[type="text"]:focus, .search-filter-bar select:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            border-color: #FF8F00;
            box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3);
        }
        .search-filter-bar button {
            padding: 0.625rem 1rem;
        }

        .table-wrapper {
            overflow-x: auto;
            border: 1px solid #E0E0E0;
            border-radius: 0.5rem; /* rounded-lg */
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        table { min-width: 100%; }
        th {
            background-color: #F5F5F5; /* Lighter gray for headers */
            padding: 0.875rem 1rem; /* py-3 px-4 */
            text-align: left;
            font-size: 0.75rem; /* text-xs */
            font-weight: 600; /* font-medium */
            color: #757575; /* text-gray-500 */
            text-transform: uppercase;
            letter-spacing: 0.05em; /* tracking-wider */
            border-bottom: 2px solid #E0E0E0;
        }
        th a { color: #546E7A; transition: color 0.2s ease; } /* Bluish gray for sort links */
        th a:hover { color: #FF8F00; }
        th .sort-icon { font-size: 0.65rem; margin-left: 0.25rem; }

        td {
            padding: 0.875rem 1rem;
            white-space: nowrap;
            font-size: 0.875rem; /* text-sm */
            color: #424242; /* Darker gray for text */
            border-bottom: 1px solid #EEEEEE; /* Lighter border for rows */
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #FAFAFA; } /* Subtle striping */
        tbody tr:hover { background-color: #FFF8E1; } /* Light amber hover */

        .action-link {
            color: #0D47A1; /* Dark Blue */
            font-weight: 500;
            transition: color 0.2s ease;
            font-size: 0.8rem;
        }
        .action-link:hover {
            color: #1976D2; /* Lighter Blue */
            text-decoration: underline;
        }
        .action-link i { margin-right: 0.25rem; }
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
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <h1 class="page-title">Customer Management</h1>
                <p class="page-subtitle">View and manage registered online customers.</p>
            </div>
            <a href="staff_dashboard.php" class="btn-primary btn-sm"><i class="fas fa-arrow-left"></i>Back to Dashboard</a>
        </div>

        <div class="search-filter-bar flex flex-col sm:flex-row gap-3 items-center">
            <form method="GET" action="" class="flex-grow flex gap-3 items-center">
                <div class="flex-grow">
                    <label for="search" class="sr-only">Search Customers</label>
                    <input type="text" name="search" id="search" placeholder="Search by Name, Email, Phone..."
                           value="<?= htmlspecialchars($search_query) ?>" class="w-full">
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-search"></i>Search</button>
                <?php if (!empty($search_query)): ?>
                    <a href="admin_manage_customers.php" class="text-sm text-gray-600 hover:text-red-600 hover:underline">Clear</a>
                <?php endif; ?>
            </form>
        </div>


        <div class="table-wrapper">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th>
                            <a href="?sort_by=user_id&sort_order=<?= ($sort_by == 'user_id' && $sort_order == 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search_query) ?>">
                                ID
                                <?php if ($sort_by == 'user_id') echo $sort_order == 'ASC' ? '<i class="fas fa-sort-up sort-icon"></i>' : '<i class="fas fa-sort-down sort-icon"></i>'; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sort_by=full_name&sort_order=<?= ($sort_by == 'full_name' && $sort_order == 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search_query) ?>">
                                Full Name
                                <?php if ($sort_by == 'full_name') echo $sort_order == 'ASC' ? '<i class="fas fa-sort-up sort-icon"></i>' : '<i class="fas fa-sort-down sort-icon"></i>'; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sort_by=email&sort_order=<?= ($sort_by == 'email' && $sort_order == 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search_query) ?>">
                                Email
                                <?php if ($sort_by == 'email') echo $sort_order == 'ASC' ? '<i class="fas fa-sort-up sort-icon"></i>' : '<i class="fas fa-sort-down sort-icon"></i>'; ?>
                            </a>
                        </th>
                        <th>
                             <a href="?sort_by=phone&sort_order=<?= ($sort_by == 'phone' && $sort_order == 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search_query) ?>">
                                Phone
                                <?php if ($sort_by == 'phone') echo $sort_order == 'ASC' ? '<i class="fas fa-sort-up sort-icon"></i>' : '<i class="fas fa-sort-down sort-icon"></i>'; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sort_by=created_at&sort_order=<?= ($sort_by == 'created_at' && $sort_order == 'ASC') ? 'DESC' : 'ASC' ?>&search=<?= urlencode($search_query) ?>">
                                Registered On
                                <?php if ($sort_by == 'created_at') echo $sort_order == 'ASC' ? '<i class="fas fa-sort-up sort-icon"></i>' : '<i class="fas fa-sort-down sort-icon"></i>'; ?>
                            </a>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (!empty($customers)): ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?= htmlspecialchars($customer['user_id']) ?></td>
                                <td><?= htmlspecialchars($customer['full_name']) ?></td>
                                <td><?= htmlspecialchars($customer['email']) ?></td>
                                <td><?= htmlspecialchars($customer['phone'] ?? 'N/A') ?></td>
                                <td><?= date('d M Y, h:i A', strtotime($customer['created_at'])) ?></td>
                                <td>
                                    <a href="admin_orders.php?customer_id=<?= $customer['user_id'] ?>" class="action-link">
                                        <i class="fas fa-receipt"></i>View Orders
                                    </a>
                                    <!-- Add more actions like Edit Profile if needed -->
                                    <!-- <a href="admin_edit_customer.php?user_id=<?= $customer['user_id'] ?>" class="action-link ml-3">
                                        <i class="fas fa-edit"></i>Edit
                                    </a> -->
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-6 text-gray-500">
                                <?php if (!empty($search_query)): ?>
                                    No customers found matching your search criteria "<?= htmlspecialchars($search_query) ?>".
                                <?php else: ?>
                                    No online customers found.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
         <p class="text-xs text-gray-500 mt-6">
            Note: This page lists registered online customers. For walk-in customer details associated with specific orders, please refer to the "Manage Orders" section.
        </p>
    </div>
    <?php $conn->close(); ?>
</body>
</html>