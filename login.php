<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$error = "";
// $type from the URL determines the form's appearance and initial behavior
$type = $_GET['type'] ?? 'online'; // 'online' or 'staff'

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    // $user_type_from_form is the hidden input value ('staff' or 'online')
    // This ensures the POST request is processed according to the form submitted
    $user_type_from_form = $_POST['user_type'];

    if ($user_type_from_form == 'staff') {
        // --- STAFF LOGIN ---
        $password_attempt = $_POST['password']; // Password entered by staff

        // Query the 'staff' table
        $stmt = $conn->prepare("SELECT staff_id, name, password, role FROM staff WHERE email = ?");
        if (!$stmt) {
            error_log("Prepare failed (staff login): " . $conn->error);
            die("An error occurred. Please try again later.");
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $staff_member = $result->fetch_assoc();
            // Verify password from 'staff' table
            if (password_verify($password_attempt, $staff_member['password'])) {
                $_SESSION['user_id'] = $staff_member['staff_id']; // Store staff_id as user_id for session consistency
                $_SESSION['full_name'] = $staff_member['name'];
                $_SESSION['user_type'] = 'staff'; // Explicitly set session user_type to 'staff'
                $_SESSION['role'] = $staff_member['role']; // e.g., 'waiter', 'admin', 'kitchen'

                // Redirect staff based on role, or to a general staff dashboard
                if ($_SESSION['role'] == 'kitchen') {
                    header("Location: kitchen_view.php");
                } else {
                    header("Location: staff_dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid credentials for staff.";
            }
        } else {
            $error = "Staff account not found or invalid email.";
        }
        $stmt->close();

    } elseif ($user_type_from_form == 'online') {
        // --- CUSTOMER LOGIN ---
        $password_attempt = $_POST['password_customer'] ?? null;

        if ($password_attempt === null) {
            $error = "Password is required for customer login.";
        } else {
            // For online users, we only check 'users' table with user_type = 'online'
            $stmt = $conn->prepare("SELECT user_id, full_name, password, role, user_type FROM users WHERE email = ? AND user_type = 'online'");
            if (!$stmt) {
                error_log("Prepare failed (customer login): " . $conn->error);
                die("An error occurred. Please try again later.");
            }
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $customer = $result->fetch_assoc();
                if (password_verify($password_attempt, $customer['password'])) {
                    $_SESSION['user_id'] = $customer['user_id'];
                    $_SESSION['full_name'] = $customer['full_name'];
                    $_SESSION['user_type'] = $customer['user_type'];
                    $_SESSION['role'] = $customer['role'] ?? 'customer';

                    header("Location: menu.php");
                    exit();
                } else {
                    $error = "Invalid credentials for customer.";
                }
            } else {
                // If not found as 'online' user, check if the email is registered as 'walk-in'
                // to provide a specific message.
                $stmt_walkin_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_type = 'walk-in'");
                if ($stmt_walkin_check) {
                    $stmt_walkin_check->bind_param("s", $email);
                    $stmt_walkin_check->execute();
                    $walkin_result = $stmt_walkin_check->get_result();
                    if ($walkin_result->num_rows > 0) {
                        $error = "This email is registered for walk-in. Please scan a QR code or register as an online user for online orders.";
                    } else {
                        $error = "Online customer account not found or invalid email/password.";
                    }
                    $stmt_walkin_check->close();
                } else {
                     error_log("Prepare failed (walkin_check): " . $conn->error);
                     $error = "Error checking account type. Please try again.";
                }
            }
            if(isset($stmt)) $stmt->close();
        }
    } else {
        $error = "Invalid login type specified.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login</title>
    <style>
        /* Basic Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Body and Background Styling */
        body {
            font-family: 'Segoe UI', sans-serif;
            /* Default background for customer login */
            background: url('images/bgrestaurant.jpg') no-repeat center center/cover fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            position: relative;
            color: #333;
        }

        /* Specific background for staff login */
        body.staff-login-bg {
            background: url('images/staff_background.jpg') no-repeat center center/cover fixed; /* DIFFERENT IMAGE FOR STAFF */
        }

        body::before {
            content: "";
            position: absolute; /* Changed to absolute to be relative to body */
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.6); /* Default overlay */
            z-index: 0; /* Behind login-box, but above background image */
        }

        /* If you want a different overlay for staff, you can do: */
        body.staff-login-bg::before {
            background-color: rgba(20, 20, 40, 0.65); /* Example: a slightly blueish dark overlay */
        }


        .login-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            z-index: 1; /* Above the body::before overlay */
            position: relative;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-box h2 {
            text-align: center;
            color: #ff6f00;
            margin-bottom: 30px;
            font-size: 2.2em;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }
        /* Optional: Different H2 color for staff login if needed */
        body.staff-login-bg .login-box h2 {
            /* color: #4a90e2; */ /* Example: A different color for staff title */
        }


        label {
            display: block;
            margin-top: 20px;
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
        }

        input[type="email"], input[type="password"], select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1.1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background-color: #fcfcfc;
        }

        input[type="email"]:focus, input[type="password"]:focus, select:focus {
            outline: none;
            border-color: #ff6f00;
            box-shadow: 0 0 8px rgba(255, 111, 0, 0.4);
        }
        /* Optional: Different focus color for staff login inputs */
        body.staff-login-bg input[type="email"]:focus,
        body.staff-login-bg input[type="password"]:focus {
            /* border-color: #4a90e2; */
            /* box-shadow: 0 0 8px rgba(74, 144, 226, 0.4); */
        }


        button[type="submit"] {
            margin-top: 30px;
            width: 100%;
            padding: 15px;
            background-color: #ff6f00;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1.2em;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        button[type="submit"]:hover {
            background-color: #e65c00;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.3);
        }
        /* Optional: Different button color for staff login */
        body.staff-login-bg button[type="submit"] {
            /* background-color: #4a90e2; */
        }
        body.staff-login-bg button[type="submit"]:hover {
            /* background-color: #357ABD; */
        }

        .error-msg {
            text-align: center;
            margin-top: 20px;
            color: #d32f2f;
            font-weight: 500;
            background-color: #ffebee;
            border: 1px solid #ef9a9a;
            padding: 10px;
            border-radius: 5px;
        }

        .register-link {
            margin-top: 25px;
            text-align: center;
            font-size: 1em;
            color: #666; /* Text color for links on light background of login-box */
        }

        .register-link a {
            color: #ff6f00; /* Link color on light background */
            text-decoration: none;
            font-weight: 700;
            transition: color 0.3s ease, text-decoration 0.3s ease;
        }

        .register-link a:hover {
            text-decoration: underline;
            color: #e65c00;
        }
        /* Optional: Different link colors if staff login box had a dark background */
        /* body.staff-login-bg .register-link a { color: #6bb5ff; } */
        /* body.staff-login-bg .register-link a:hover { color: #8cc8ff; } */


        @media (max-width: 600px) {
            .login-box { padding: 30px; margin: 20px; }
            .login-box h2 { font-size: 1.8em; margin-bottom: 20px; }
            input[type="email"], input[type="password"], select, button[type="submit"] { padding: 10px; font-size: 1em; }
            label { margin-top: 15px; }
            button[type="submit"] { margin-top: 20px; }
        }
    </style>
</head>
<body class="<?= $type == 'staff' ? 'staff-login-bg' : '' ?>">

<div class="login-box">
    <h2><?= $type == 'staff' ? 'Staff Portal Login' : 'Customer Login' ?></h2>

    <form method="POST" action="login.php?type=<?= htmlspecialchars($type) ?>">
        <input type="hidden" name="user_type" value="<?= htmlspecialchars($type) ?>">

        <label for="email">Email:</label>
        <input type="email" name="email" id="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">

        <?php if ($type == 'staff'): ?>
            <label for="password_staff">Password:</label>
            <input type="password" name="password" id="password_staff" required>
        <?php else: // For 'online' (customer) login ?>
            <label for="password_customer">Password:</label>
            <input type="password" name="password_customer" id="password_customer" required>
        <?php endif; ?>

        <button type="submit">Login</button>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </form>

    <?php if ($type != 'staff'): ?>
    <div class="register-link">
        New here? <a href="customer_register.php?type=online">Register for Online Ordering</a>
    </div>
    <?php endif; ?>
     <div class="register-link" style="margin-top: 10px;">
        <a href="index.php">← Back to Home</a>
    </div>
</div>

</body>
</html>