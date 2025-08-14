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

// Date Range Filter
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Validate date inputs (basic validation)
if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/", $date_from)) {
    $date_from = date('Y-m-d'); // Default to today if invalid
}
if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/", $date_to)) {
    $date_to = date('Y-m-d'); // Default to today if invalid
}
// Ensure date_to is not before date_from
if (strtotime($date_to) < strtotime($date_from)) {
    $date_to = $date_from;
}


// --- Sales in Selected Date Range ---
$total_sales_range = 0;
$total_orders_range = 0;
$start_datetime_range = $date_from . ' 00:00:00';
$end_datetime_range = $date_to . ' 23:59:59';

$stmt_range_sales = $conn->prepare("SELECT SUM(total_price) as range_total, COUNT(order_id) as order_count FROM orders WHERE order_status = 'Completed' AND order_time BETWEEN ? AND ?");
if ($stmt_range_sales) {
    $stmt_range_sales->bind_param("ss", $start_datetime_range, $end_datetime_range);
    $stmt_range_sales->execute();
    $result_range_sales = $stmt_range_sales->get_result();
    if($row_range = $result_range_sales->fetch_assoc()){
        $total_sales_range = $row_range['range_total'] ?? 0;
        $total_orders_range = $row_range['order_count'] ?? 0;
    }
    $stmt_range_sales->close();
} else {
    error_log("Prepare failed (range sales): " . $conn->error);
}

// --- Popular Items (Top 5 in selected date range) ---
$popular_items_range = [];
$stmt_popular_range = $conn->prepare(
    "SELECT mi.item_name, SUM(oi.quantity) as total_sold
     FROM order_items oi
     JOIN menu_items mi ON oi.item_id = mi.item_id
     JOIN orders o ON oi.order_id = o.order_id
     WHERE o.order_status = 'Completed' AND o.order_time BETWEEN ? AND ?
     GROUP BY oi.item_id, mi.item_name
     ORDER BY total_sold DESC
     LIMIT 5"
);
if($stmt_popular_range){
    $stmt_popular_range->bind_param("ss", $start_datetime_range, $end_datetime_range);
    $stmt_popular_range->execute();
    $result_popular_range = $stmt_popular_range->get_result();
    while($row_popular_range = $result_popular_range->fetch_assoc()){
        $popular_items_range[] = $row_popular_range;
    }
    $stmt_popular_range->close();
} else {
     error_log("Prepare failed (popular items range): " . $conn->error);
}

// --- Sales Data for Chart (last 7 days, for example) ---
$chart_labels = [];
$chart_data_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days", strtotime($date_to))); // Base chart on the 'date_to'
    $chart_labels[] = date('M d', strtotime($day)); // Format: Jan 01

    $day_start = $day . ' 00:00:00';
    $day_end = $day . ' 23:59:59';
    $daily_total_for_chart = 0;

    $stmt_chart_day = $conn->prepare("SELECT SUM(total_price) as daily_total FROM orders WHERE order_status = 'Completed' AND order_time BETWEEN ? AND ?");
    if ($stmt_chart_day) {
        $stmt_chart_day->bind_param("ss", $day_start, $day_end);
        $stmt_chart_day->execute();
        $result_chart_day = $stmt_chart_day->get_result();
        if ($row_chart_day = $result_chart_day->fetch_assoc()) {
            $daily_total_for_chart = $row_chart_day['daily_total'] ?? 0;
        }
        $stmt_chart_day->close();
    }
    $chart_data_sales[] = $daily_total_for_chart;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Restaurant Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Roboto', sans-serif; background-color: #fdf8f2; }
        .top-header-bar { background-color: #6D4C41; color: #fdf8f2; padding: 1rem 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .top-header-bar h1 { font-family: 'Merriweather', serif; font-size: 1.75rem; font-weight: 700; }
        .top-header-bar .user-info p { margin-bottom: 0.1rem; }
        .top-header-bar .user-info .staff-name { color: #ffab40; }
        .top-header-bar .user-info .logout-link { color: #ffcc80; transition: color 0.2s ease; }
        .top-header-bar .user-info .logout-link:hover { color: #ffffff; }

        .admin-container { max-width: 72rem; /* max-w-6xl */ margin: 2rem auto; padding: 2rem; }
        .page-section-header { display: flex; flex-direction: column; sm:flex-direction: row; justify-content: space-between; align-items: flex-start; sm:align-items: center; margin-bottom: 1.5rem; }
        .page-title-main { font-family: 'Merriweather', serif; color: #8D6E63; font-size: 2rem; margin-bottom: 0.25rem; }
        .page-subtitle-main { font-size: 0.95rem; color: #757575; }
        .btn-link-header { background-color: #FF8F00; color: white; padding: 0.625rem 1.25rem; border-radius: 0.5rem; text-decoration: none; display: inline-flex; align-items: center; font-weight: 500; transition: background-color 0.2s ease, transform 0.15s ease; margin-top: 0.5rem; sm:margin-top: 0; }
        .btn-link-header:hover { background-color: #FF6F00; transform: translateY(-1px); }
        .btn-link-header i { margin-right: 0.5rem; }

        .form-section, .report-section { background-color: white; padding: 1.5rem 2rem; border-radius: 0.75rem; box-shadow: 0 6px 18px rgba(0,0,0,0.07); margin-bottom: 2rem; }
        .section-title { font-family: 'Merriweather', serif; color: #6D4C41; font-size: 1.375rem; font-weight: 700; margin-bottom: 1.25rem; border-bottom: 1px solid #E0E0E0; padding-bottom: 0.625rem; }
        
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: #555555; margin-bottom: 0.375rem; }
        .form-input { width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #BDBDBD; border-radius: 0.375rem; background-color: #fff; color: #424242; font-size: 0.9rem; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
        .form-input:focus { outline: 2px solid transparent; outline-offset: 2px; border-color: #FF8F00; box-shadow: 0 0 0 2px rgba(255, 143, 0, 0.3); }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.625rem 1.25rem; border-radius: 0.5rem; font-weight: 500; text-decoration: none; transition: all 0.2s ease; border: none; cursor: pointer; }
        .btn-primary { background-color: #FF8F00; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .btn-primary:hover { background-color: #FF6F00; transform: translateY(-1px); box-shadow: 0 3px 6px rgba(0,0,0,0.15); }
        .btn i { margin-right: 0.5rem; }

        .stat-card { background-color: #f9f9f7; border: 1px solid #E0E0E0; padding: 1.25rem; border-radius: 0.5rem; text-align: center; }
        .stat-card h4 { font-size: 0.9rem; color: #757575; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .stat-card .stat-value { font-size: 2rem; font-weight: 700; color: #FF6F00; line-height: 1.1; }
        .stat-card .stat-icon { font-size: 1.5rem; color: #FF8F00; margin-bottom: 0.75rem; }
        
        .list-item { border-bottom: 1px dashed #eee; padding: 0.5rem 0; }
        .list-item:last-child { border-bottom: none; }
        .list-item .item-name { font-weight: 500; color: #424242; }
        .list-item .item-count { color: #FF6F00; font-weight: bold; }

        #salesTrendChart { max-height: 350px; }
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
                <h1 class="page-title-main">Restaurant Performance Reports</h1>
                <p class="page-subtitle-main">Analyze sales data and key performance indicators.</p>
            </div>
            <a href="staff_dashboard.php" class="btn-link-header"><i class="fas fa-arrow-left"></i>Back to Dashboard</a>
        </div>

        <!-- Date Range Filter Form -->
        <div class="form-section">
            <h2 class="section-title"><i class="fas fa-calendar-alt mr-2 text-gray-500"></i>Filter by Date Range</h2>
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="date_from" class="form-label">From Date:</label>
                    <input type="date" name="date_from" id="date_from" value="<?= htmlspecialchars($date_from) ?>" class="form-input">
                </div>
                <div>
                    <label for="date_to" class="form-label">To Date:</label>
                    <input type="date" name="date_to" id="date_to" value="<?= htmlspecialchars($date_to) ?>" class="form-input">
                </div>
                <button type="submit" class="btn btn-primary md:mt-0 mt-4"><i class="fas fa-filter"></i>Apply Filter</button>
            </form>
        </div>

        <!-- Key Metrics Section -->
        <div class="report-section">
            <h2 class="section-title"><i class="fas fa-tachometer-alt mr-2 text-gray-500"></i>Key Metrics for Selected Range</h2>
             <p class="text-sm text-gray-500 mb-4">
                Showing data from <strong class="text-gray-700"><?= date('d M Y', strtotime($date_from)) ?></strong> to <strong class="text-gray-700"><?= date('d M Y', strtotime($date_to)) ?></strong>.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                    <h4>Total Sales</h4>
                    <p class="stat-value">RM <?= number_format($total_sales_range, 2) ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                    <h4>Total Orders (Completed)</h4>
                    <p class="stat-value"><?= number_format($total_orders_range) ?></p>
                </div>
            </div>
        </div>

        <!-- Popular Items Section -->
        <div class="report-section">
            <h2 class="section-title"><i class="fas fa-star mr-2 text-gray-500"></i>Top 5 Popular Items</h2>
            <?php if(!empty($popular_items_range)): ?>
            <ul class="list-none p-0">
                <?php foreach($popular_items_range as $item_pop): ?>
                    <li class="list-item flex justify-between items-center">
                        <span class="item-name"><?= htmlspecialchars($item_pop['item_name']) ?></span>
                        <span class="item-count"><?= (int)$item_pop['total_sold'] ?> sold</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
                <p class="text-gray-500 italic">No sales data for popular items in the selected date range.</p>
            <?php endif; ?>
        </div>

        <!-- Sales Trend Chart Section -->
        <div class="report-section">
            <h2 class="section-title"><i class="fas fa-chart-line mr-2 text-gray-500"></i>Sales Trend (Last 7 Days from 'To Date')</h2>
            <canvas id="salesTrendChart"></canvas>
        </div>

    </div>
    <?php $conn->close(); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const salesCtx = document.getElementById('salesTrendChart')?.getContext('2d');
            if (salesCtx) {
                const salesChart = new Chart(salesCtx, {
                    type: 'line', // 'bar' or 'line'
                    data: {
                        labels: <?= json_encode($chart_labels) ?>,
                        datasets: [{
                            label: 'Daily Sales (RM)',
                            data: <?= json_encode($chart_data_sales) ?>,
                            backgroundColor: 'rgba(255, 143, 0, 0.2)', // Light Amber fill
                            borderColor: '#FF8F00', // Vibrant Amber line
                            borderWidth: 2,
                            tension: 0.3, // Makes the line a bit curvy
                            pointBackgroundColor: '#FF6F00', // Darker Amber for points
                            pointBorderColor: '#fff',
                            pointHoverBackgroundColor: '#fff',
                            pointHoverBorderColor: '#FF6F00'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value, index, values) {
                                        return 'RM ' + value.toLocaleString();
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            label += 'RM ' + context.parsed.y.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                        }
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>