<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Restaurant Ordering System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Reset & Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('images/bgrestaurant.jpg') no-repeat center center/cover fixed; /* Consistent background image */
            color: #EAEAEA; /* Default light text color for dark background */
            line-height: 1.6;
            position: relative; /* For the ::before pseudo-element */
            min-height: 100vh;
        }

        body::before {
            content: "";
            position: fixed; /* Fixed to cover viewport */
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(0,0,0,0.70); /* Dark overlay for readability */
            z-index: -1; /* Behind the content */
        }

        /* Header Styles */
        header {
            background-color: rgba(30, 30, 30, 0.85); /* Semi-transparent dark background */
            padding: 20px 40px; /* Increased padding */
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            position: relative;
            z-index: 10; /* Ensure header is above body::before */
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .logo {
            font-size: 30px; /* Slightly larger logo */
            font-weight: bold;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5); /* Subtle shadow for logo */
            color: #ff7f50; /* Coral accent for logo */
        }

        nav a { /* Navigation styling if you re-add it */
            margin-left: 25px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease, text-decoration 0.3s ease;
        }

        nav a:hover {
            text-decoration: underline;
            color: #ffb700; /* Gold color for hover */
        }

        /* Hero Section */
        .hero {
            text-align: center;
            padding: 100px 20px; /* Increased padding */
            color: white;
            min-height: 70vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            z-index: 1; /* Above body::before */
            /* background: rgba(0,0,0,0.1); Optional: slightly darker overlay for hero text if needed */
        }

        .hero h1 {
            font-size: 52px; /* Larger main title */
            margin-bottom: 15px;
            text-shadow: 3px 3px 8px rgba(0,0,0,0.7); /* Stronger shadow for main title */
            font-weight: 700;
        }

        .hero p {
            font-size: 24px; /* Larger subtitle */
            margin-bottom: 35px;
            text-shadow: 2px 2px 5px rgba(0,0,0,0.6);
            font-weight: 300;
        }

        .buttons {
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px; /* Increased space between buttons */
        }

        .btn {
            background-color: #ff6f00; /* Primary orange */
            color: white;
            padding: 16px 35px; /* Increased padding */
            border-radius: 8px; /* Slightly less rounded, more modern */
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.25);
            display: inline-block;
            letter-spacing: 0.8px; /* Slight letter spacing */
            text-transform: uppercase;
            cursor: pointer;
            border: none;
            min-width: 240px; /* Ensure buttons have some minimum width */
            font-size: 1em;
        }

        .btn:hover {
            background-color: #e65c00; /* Darker orange on hover */
            transform: translateY(-4px) scale(1.03); /* Lift and slightly scale */
            box-shadow: 0 8px 20px rgba(0,0,0,0.35); /* Stronger shadow on hover */
        }

        .btn.btn-secondary {
            background-color: #795548; /* Warm, brownish-grey */
            color: white;
        }
        .btn.btn-secondary:hover {
            background-color: #5D4037; /* Darker warm, brownish-grey */
        }

        .dine-in-info {
            background: rgba(255, 255, 255, 0.1); /* Light, transparent background */
            padding: 20px;
            border-radius: 8px;
            margin-top: 40px;
            font-size: 18px;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            max-width: 600px;
            width: 90%;
        }
        .dine-in-info p strong {
            color: #ffb700; /* Gold accent */
        }

        /* Order Tracking Form */
        .order-tracking-form {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 40px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.15); /* Slightly more opaque for form elements */
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 400px;
        }

        .order-tracking-form input[type="text"] {
            padding: 14px 18px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 18px;
            width: 100%;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background-color: #fff; /* Solid background for input */
            color: #333; /* Dark text for input */
        }

        .order-tracking-form input[type="text"]:focus {
            border-color: #ff6f00;
            box-shadow: 0 0 0 3px rgba(255, 111, 0, 0.2);
        }
        .order-tracking-form .btn { /* Ensure track order button matches style */
            min-width: auto;
            width: 100%;
        }


        /* Featured Cards Section */
        .featured {
            padding: 80px 20px;
            text-align: center;
            background-color: #fff8f0; /* Warm off-white background for this section */
            color: #333; /* Dark text for this section */
            position: relative; /* To ensure it's above body::before */
            z-index: 5;
        }

        .featured h2 {
            font-size: 42px; /* Larger heading */
            margin-bottom: 50px;
            color: #c04000; /* Rich, darker orange for contrast */
            position: relative;
            display: inline-block;
            font-weight: 600;
        }

        .featured h2::after {
            content: '';
            display: block;
            width: 100px; /* Wider underline */
            height: 5px;  /* Thicker underline */
            background-color: #ff6f00;
            margin: 12px auto 0;
            border-radius: 3px;
        }

        .card-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 35px; /* Increased gap */
            max-width: 1200px;
            margin: 0 auto;
        }

        .card {
            width: 340px; /* Slightly wider cards */
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1); /* Softer shadow */
            transition: transform 0.4s ease, box-shadow 0.4s ease;
            background-color: white; /* Card background */
            border: 1px solid #e0e0e0; /* Subtle border */
        }

        .card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }

        .card img {
            width: 100%;
            height: 230px; /* Taller images */
            object-fit: cover;
            transition: transform 0.35s ease;
        }

        .card:hover img {
            transform: scale(1.08); /* More pronounced zoom on image hover */
        }

        .card-body {
            padding: 30px; /* Increased padding */
            text-align: left;
        }

        .card-body h3 {
            color: #ff6f00; /* Primary orange for card titles */
            margin-bottom: 15px;
            font-size: 24px;
            font-weight: 600;
        }

        .card-body p {
            font-size: 16px;
            color: #555;
            line-height: 1.7;
        }

        /* Footer Styles */
        footer {
            background-color: rgba(30, 30, 30, 0.9); /* Consistent with header */
            color: #ccc; /* Lighter grey for footer text */
            text-align: center;
            padding: 30px 15px; /* Increased padding */
            position: relative;
            z-index: 10; /* Ensure footer is above body::before */
            font-size: 0.95em;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        footer p {
            text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
                flex-direction: column; /* Stack logo and nav if nav was visible */
            }

            .logo {
                font-size: 26px;
                margin-bottom: 10px; /* Space if nav was below */
            }

            .hero {
                padding: 80px 15px;
            }

            .hero h1 {
                font-size: 40px;
            }

            .hero p {
                font-size: 20px;
            }

            .btn {
                padding: 14px 28px;
                font-size: 0.9em;
                min-width: 200px;
            }

            .featured h2 {
                font-size: 34px;
            }

            .card {
                width: calc(50% - 20px); /* Two cards per row on medium screens */
                max-width: 320px;
            }
            @media (max-width: 600px) { /* Adjust card for even smaller screens */
                .card {
                     width: 90%; /* Make cards take more width on small screens */
                }
            }


            .card img {
                height: 200px;
            }

            .card-body h3 {
                font-size: 20px;
            }

            .order-tracking-form input[type="text"] {
                width: 90%;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 34px;
            }

            .hero p {
                font-size: 18px;
            }

            .buttons {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 85%;
                max-width: 300px;
            }
            .featured {
                padding: 60px 15px;
            }
            .featured h2 {
                font-size: 30px;
            }
            .card {
                width: 90%;
            }
        }
    </style>

</head>
<body>

<header>
    <div class="logo">🍽️ Cozy Restaurant</div>
    <!-- Navigation can be added here if needed -->
</header>

<main>
    <section class="hero">
        <h1>Welcome to Cozy Restaurant</h1>
        <p>Order easily. Dine happily.</p>

        <div class="buttons">
            <a href="menu.php" class="btn">Order Online (Delivery/Pickup)</a>
            <a href="login.php?type=staff" class="btn btn-secondary">Staff Portal</a>
        </div>
         <div class="dine-in-info">
            <p><strong>Dine-In?</strong> Please scan the QR code on your table to view the menu and place your order.</p>
        </div>

        <form action="track_order.php" method="GET" class="order-tracking-form">
            <input type="text" name="order_id" placeholder="Enter Order ID to Track" required>
            <button type="submit" class="btn">Track Order</button>
        </form>
    </section>

    <section class="featured" id="about">
        <h2>Why Choose Us</h2>
        <div class="card-container">
            <div class="card">
                <img src="images/vm.jpg" alt="Fresh vegetables and meat" loading="lazy">
                <div class="card-body">
                    <h3>Fresh Ingredients</h3>
                    <p>We use only the freshest ingredients for every dish we prepare, ensuring quality and taste.</p>
                </div>
            </div>

            <div class="card">
                <img src="images/fast.png" alt="Waiter serving food quickly" loading="lazy">
                <div class="card-body">
                    <h3>Fast Service</h3>
                    <p>We pride ourselves on swift and efficient service, so you can enjoy your delicious meal without delay.</p>
                </div>
            </div>

            <div class="card">
                <img src="images/online.jpeg" alt="Online ordering system on phone" loading="lazy">
                <div class="card-body">
                    <h3>Convenient Online Orders</h3>
                    <p>Easily place your orders through our user-friendly online system for quick pickup or delivery.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<footer id="contact">
    <p>📍 123 Food Street, Durian Tunggal, Malacca, Malaysia | 📞 (012) 345-6789 | © 2025 Cozy Restaurant</p>
</footer>

</body>
</html>