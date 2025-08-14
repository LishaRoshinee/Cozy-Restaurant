<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "myrestaurant";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$error = "";
$success = "";
$type = $_GET['type'] ?? 'online'; // Default to 'online' for registration form

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    // User type from form, ensure it's 'online' for this registration context,
    // as 'walk-in' users are typically registered differently (e.g., by staff or QR scan)
    // Or, if you allow selecting 'walk-in' during self-registration:
    $user_type = in_array($_POST['user_type'], ['walk-in', 'online']) ? $_POST['user_type'] : 'online';


    if (empty($full_name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) { // Basic password strength
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $stmt_check_email = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        if (!$stmt_check_email) {
            error_log("Prepare failed (email check): " . $conn->error);
            $error = "An error occurred. Please try again later.";
        } else {
            $stmt_check_email->bind_param("s", $email);
            $stmt_check_email->execute();
            $stmt_check_email->store_result();

            if ($stmt_check_email->num_rows > 0) {
                $error = "Email already registered.";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // 'online' users should have a password. 'walk-in' might not,
                // but since we added a password field, we'll store it.
                // The 'role' defaults to 'customer' in the DB schema.
                $stmt_insert = $conn->prepare("INSERT INTO users (full_name, email, phone, password, user_type) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt_insert) {
                    error_log("Prepare failed (insert user): " . $conn->error);
                    $error = "An error occurred during registration. Please try again later.";
                } else {
                    $stmt_insert->bind_param("sssss", $full_name, $email, $phone, $hashed_password, $user_type);
                    if ($stmt_insert->execute()) {
                        $success = "Registration successful! Redirecting to login...";
                        // Redirect to login, ensuring the type parameter matches the registered user_type
                        // or a generic 'online' type if that's the desired login flow.
                        header("refresh:2;url=login.php?type=" . urlencode($user_type === 'walk-in' ? 'online' : $user_type));
                        exit();
                    } else {
                        error_log("Execute failed (insert user): " . $stmt_insert->error);
                        $error = "Registration failed. Please try again.";
                    }
                    $stmt_insert->close();
                }
            }
            $stmt_check_email->close();
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration</title>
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
            background: url('images/bgrestaurant.jpg') no-repeat center center/cover fixed; /* Background image */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px 0; /* Add some padding for scroll on small screens */
            position: relative;
            color: #333;
        }

        body::before {
            content: "";
            position: fixed; /* Fixed to cover viewport */
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.65); /* Slightly increased overlay */
            z-index: -1; /* Behind the content */
        }

        .register-box {
            background: rgba(255, 255, 255, 0.97); /* Slightly more opaque */
            padding: 35px 45px; /* Increased padding */
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 500px; /* Slightly wider for more fields */
            z-index: 1;
            position: relative;
            animation: fadeIn 0.8s ease-out;
            margin: 20px; /* Margin for smaller viewports */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .register-box h2 {
            text-align: center;
            color: #ff6f00;
            margin-bottom: 30px; /* Increased margin */
            font-size: 2em; /* Adjusted size */
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        label {
            display: block;
            margin-top: 18px; /* Increased margin */
            font-weight: 600;
            color: #555;
            margin-bottom: 6px; /* Space between label and input */
        }

        input[type="text"], input[type="email"], input[type="password"], select {
            width: 100%;
            padding: 12px 15px; /* Consistent padding */
            border: 1px solid #ddd;
            border-radius: 8px; /* Consistent border-radius */
            font-size: 1em; /* Adjusted font size */
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background-color: #fdfdfd; /* Slightly off-white background */
        }

        input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus, select:focus {
            outline: none;
            border-color: #ff6f00;
            box-shadow: 0 0 0 3px rgba(255, 111, 0, 0.25); /* Softer focus shadow */
        }
        
        /* --- JAVASCRIPT VALIDATION STYLES --- */
        .input-error {
            border-color: #d32f2f !important; /* Highlight input with error */
            box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.25) !important;
        }

        .error-text {
            color: #d32f2f;
            font-size: 0.875em;
            display: block;
            margin-top: 4px;
            height: 1em; /* Reserve space to prevent layout shift */
        }
        /* --- END JAVASCRIPT VALIDATION STYLES --- */

        button[type="submit"] {
            margin-top: 30px; /* Increased margin */
            width: 100%;
            padding: 14px; /* Increased padding */
            background-color: #ff6f00;
            color: white;
            border: none;
            border-radius: 8px; /* Consistent border-radius */
            font-weight: bold;
            font-size: 1.1em; /* Adjusted font size */
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        button[type="submit"]:hover {
            background-color: #e65c00;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.25);
        }

        .error-msg, .success-msg {
            text-align: center;
            margin-top: 20px; /* Increased margin */
            padding: 12px; /* Increased padding */
            border-radius: 6px; /* Consistent border-radius */
            font-weight: 500;
        }
        .error-msg {
            color: #d32f2f;
            background-color: #ffebee;
            border: 1px solid #ef9a9a;
        }
        .success-msg {
            color: #2e7d32; /* Darker green */
            background-color: #e8f5e9; /* Lighter green background */
            border: 1px solid #a5d6a7; /* Green border */
        }

        .login-link {
            margin-top: 25px; /* Increased margin */
            text-align: center;
            font-size: 0.95em; /* Adjusted font size */
            color: #666;
        }

        .login-link a {
            color: #ff6f00;
            text-decoration: none;
            font-weight: 700;
            transition: color 0.3s ease, text-decoration 0.3s ease;
        }

        .login-link a:hover {
            text-decoration: underline;
            color: #e65c00;
        }
        .back-link {
            margin-top: 15px;
            text-align: center;
            font-size: 0.95em;
        }
        .back-link a {
            color: #ffc107; /* Amber color for back link */
            text-decoration: none;
            font-weight: 600;
        }
        .back-link a:hover {
            text-decoration: underline;
            color: #ffb300; /* Darker amber */
        }

        @media (max-width: 600px) {
            .register-box {
                padding: 25px 30px; /* Adjust padding for smaller screens */
                margin: 15px;
            }
            .register-box h2 {
                font-size: 1.8em;
                margin-bottom: 20px;
            }
            input[type="text"], input[type="email"], input[type="password"], select, button[type="submit"] {
                padding: 10px 12px;
                font-size: 0.95em;
            }
            label {
                margin-top: 15px;
            }
            button[type="submit"] {
                margin-top: 25px;
                padding: 12px;
            }
        }
    </style>
</head>
<body>

<div class="register-box">
    <h2>Create Your Account</h2>

    <!-- ADDED id="registerForm" and novalidate -->
    <form id="registerForm" method="POST" action="customer_register.php?type=<?= htmlspecialchars($type) ?>" novalidate>
        <input type="hidden" name="user_type_fixed" value="<?= htmlspecialchars($type) ?>"> <!-- To pass the initial type if needed -->

        <label for="full_name">Full Name:</label>
        <input type="text" name="full_name" id="full_name" value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>" required>
        <span class="error-text" id="name-error"></span> <!-- ADDED for JS error message -->

        <label for="email">Email:</label>
        <input type="email" name="email" id="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
        <span class="error-text" id="email-error"></span> <!-- ADDED for JS error message -->
        
        <label for="phone">Phone Number:</label>
        <input type="text" name="phone" id="phone" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>" required>
        <span class="error-text" id="phone-error"></span> <!-- ADDED for JS error message -->

        <label for="password">Password:</label>
        <input type="password" name="password" id="password" required>
        <span class="error-text" id="password-error"></span> <!-- ADDED for JS error message -->

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" name="confirm_password" id="confirm_password" required>
        <span class="error-text" id="confirm-password-error"></span> <!-- ADDED for JS error message -->

        <label for="user_type">Registering as:</label>
        <select name="user_type" id="user_type" required>
            <!--
                If registering from a specific context (e.g., staff creating a walk-in, or customer self-registering as online),
                you might want to pre-select or even hide this.
                For general self-registration, 'online' is typical.
            -->
            <option value="online" <?= (isset($_POST['user_type']) && $_POST['user_type'] == 'online') || $type == 'online' ? 'selected' : '' ?>>Online Customer</option>
            <option value="walk-in" <?= (isset($_POST['user_type']) && $_POST['user_type'] == 'walk-in') || $type == 'walk-in' ? 'selected' : '' ?>>Walk-in Customer (Password Optional/Managed)</option>
        </select>
        <!-- No error span needed for select as it's a required field with a default -->

        <button type="submit">Register</button>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
            <div class="success-msg"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php?type=<?= htmlspecialchars($type == 'walk-in' ? 'online' : $type) ?>">Login here</a>
    </div>
    <div class="back-link">
        <a href="index.php">← Back to Home</a>
    </div>
</div>

<!-- ================================== -->
<!-- JAVASCRIPT VALIDATION SCRIPT -->
<!-- ================================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registerForm');
    const fullName = document.getElementById('full_name');
    const email = document.getElementById('email');
    const phone = document.getElementById('phone');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    const nameError = document.getElementById('name-error');
    const emailError = document.getElementById('email-error');
    const phoneError = document.getElementById('phone-error');
    const passwordError = document.getElementById('password-error');
    const confirmPasswordError = document.getElementById('confirm-password-error');

    // This function sets an error message and styles the input
    const setError = (inputElement, errorElement, message) => {
        inputElement.classList.add('input-error');
        errorElement.textContent = message;
    };

    // This function clears a single error
    const clearError = (inputElement, errorElement) => {
        inputElement.classList.remove('input-error');
        errorElement.textContent = '';
    };

    // Email validation regex
    const validateEmail = (email) => {
        const re = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    };
    
    form.addEventListener('submit', function(e) {
        // Prevent form from submitting to run validation
        e.preventDefault();

        let isValid = true;

        // Clear all previous errors before re-validating
        clearError(fullName, nameError);
        clearError(email, emailError);
        clearError(phone, phoneError);
        clearError(password, passwordError);
        clearError(confirmPassword, confirmPasswordError);
        
        // 1. Full Name Validation
        if (fullName.value.trim() === '') {
            setError(fullName, nameError, 'Full Name is required.');
            isValid = false;
        }

        // 2. Email Validation
        if (email.value.trim() === '') {
            setError(email, emailError, 'Email is required.');
            isValid = false;
        } else if (!validateEmail(email.value)) {
            setError(email, emailError, 'Please enter a valid email address.');
            isValid = false;
        }

        // 3. Phone Number Validation (simple check)
        if (phone.value.trim() === '') {
            setError(phone, phoneError, 'Phone number is required.');
            isValid = false;
        }

        // 4. Password Validation
        if (password.value.trim() === '') {
            setError(password, passwordError, 'Password is required.');
            isValid = false;
        } else if (password.value.length < 6) {
            setError(password, passwordError, 'Password must be at least 6 characters long.');
            isValid = false;
        }

        // 5. Confirm Password Validation
        if (confirmPassword.value.trim() === '') {
            setError(confirmPassword, confirmPasswordError, 'Please confirm your password.');
            isValid = false;
        } else if (password.value !== confirmPassword.value) {
            setError(confirmPassword, confirmPasswordError, 'Passwords do not match.');
            isValid = false;
        }

        // If all fields are valid, submit the form
        if (isValid) {
            form.submit();
        }
    });
});
</script>

</body>
</html>