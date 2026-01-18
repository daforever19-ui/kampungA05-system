<?php
session_start(); // Always start session at the very top
include 'dbconnect.php';

// Check if the user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: 01-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Handle form submission BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['createcommittee2'])) {

    $u_name = $_POST['user_name'];
    $u_ic = $_POST['user_ic'];
    $u_phone = $_POST['user_phone'];
    $u_email = $_POST['user_email'];
    $u_address = $_POST['user_address'];
    $u_gender = $_POST['user_gender'];
    $u_birthday = $_POST['user_birthday'];
    $u_username = $_POST['user_username'];
    $u_password = $_POST['user_password'];

    $hashed_password = password_hash($u_password, PASSWORD_DEFAULT);

    // Check unique phone
    $sql2 = "SELECT * FROM user WHERE user_phone = '$u_phone'";
    $unique_phone = mysqli_query($conn, $sql2);
    if (!$unique_phone) {
        echo "Error executing query: " . mysqli_error($conn);
        exit();
    }

    if (mysqli_num_rows($unique_phone) > 0) {
        $_SESSION['error_message'] = "The phone number is already registered.";
        header("Location: 02.02-create_committee.php");
        exit();
    }

    // Check unique username
    $sql3 = "SELECT * FROM user WHERE user_username = '$u_username'";
    $unique_username = mysqli_query($conn, $sql3);
    if (!$unique_username) {
        echo "Error executing query: " . mysqli_error($conn);
        exit();
    }

    if (mysqli_num_rows($unique_username) > 0) {
        $_SESSION['error_message'] = "The username is already taken.";
        header("Location: 02.02-create_committee.php");
        exit();
    }

    // Insert new committee
    $sql = "INSERT INTO user (user_name, user_ic, user_phone, user_email, user_address, user_gender, user_birthday, user_username, user_password, user_password_status, user_role)
            VALUES ('$u_name', '$u_ic', '$u_phone', '$u_email', '$u_address', '$u_gender','$u_birthday','$u_username','$hashed_password', 'unchanged', 'committee')";

    $executed = mysqli_query($conn, $sql);
    if ($executed && mysqli_affected_rows($conn) > 0) {
        $_SESSION['user_username'] = $u_username; // Set session for the next page
        header('Location: 02.03-created_committee.php'); // Redirect to success page
        exit();
    } else {
        $_SESSION['error_message'] = "Error: " . mysqli_error($conn);
        header("Location: 02.02-create_committee.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Committee - Admin</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Manrope:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        /* ===== PALETTE (Earthy Premium) ===== */
        :root {
            --green-deep: #2d4a3e;
            /* Dark Forest Green */
            --green-lush: #4a7c6a;
            /* Lush Green */
            --brown-clay: #8c7b70;
            /* Earthy Clay */
            --beige-sand: #e6dfd6;
            /* Sand */
            --beige-light: #f4f1ee;
            /* Off-white paper */
            --white: #ffffff;
            --dark: #1f1f1f;

            --status-success: #4a7c6a;
            --status-error: #c94c4c;

            --font-heading: 'DM Serif Display', serif;
            --font-body: 'Manrope', sans-serif;

            --radius: 12px;
            --shadow-soft: 0 4px 20px rgba(45, 74, 62, 0.08);
        }

        /* ===== RESET & BASE ===== */
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: var(--font-body);
            background-color: var(--beige-sand);
            color: var(--dark);
            padding: 30px 20px;
            min-height: 100vh;
        }

        /* ===== LAYOUT ===== */
        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        /* ===== COMPONENTS ===== */
        .card-header {
            background: var(--green-deep);
            color: var(--beige-light);
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-soft);
        }

        .card-header h1 {
            font-family: var(--font-heading);
            font-size: 2.5rem;
            margin: 0;
            font-weight: 400;
        }

        .card-header p {
            color: rgba(244, 241, 238, 0.8);
            margin: 5px 0 0 0;
            letter-spacing: 0.5px;
        }

        .main-content {
            background: var(--white);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow-soft);
        }

        .section-title {
            font-family: var(--font-heading);
            font-size: 1.8rem;
            color: var(--green-deep);
            margin-bottom: 25px;
            border-bottom: 2px solid var(--beige-sand);
            padding-bottom: 15px;
        }

        /* ===== FORM STYLES ===== */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--green-deep);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="date"],
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--brown-clay);
            border-radius: 8px;
            font-family: var(--font-body);
            font-size: 1rem;
            color: var(--dark);
            background: var(--beige-light);
            transition: all 0.2s ease;
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: var(--green-lush);
            box-shadow: 0 0 0 3px rgba(74, 124, 106, 0.1);
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 5px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-option input {
            width: 18px;
            height: 18px;
            accent-color: var(--green-lush);
        }

        /* ===== BUTTONS ===== */
        .btn {
            padding: 14px 28px;
            border-radius: 8px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 1rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 10px;
        }

        .btn-submit {
            background: var(--green-deep);
            color: var(--white);
        }

        .btn-submit:hover {
            background: var(--green-lush);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45, 74, 62, 0.2);
        }

        .error-message {
            background: #fef2f2;
            color: var(--status-error);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid var(--status-error);
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>

<body>

    <?php include 'admin_navbar.php'; ?>

    <div class="container">

        <!-- HEADER -->
        <div class="card-header">
            <div>
                <h1>Create Committee</h1>
                <p>Onboard a new member to the management team</p>
            </div>
            <a href="02.03-created_committee.php" style="text-decoration:none;">
                <button class="btn"
                    style="background:var(--beige-light); color:var(--green-deep); width:auto; padding: 10px 20px; font-size:0.8rem;">View
                    All Members</button>
            </a>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <h2 class="section-title">New Member Registration</h2>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="error-message">
                    <?php echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-grid">
                    <!-- Row 1 -->
                    <div class="form-group full-width">
                        <label for="user_name">Full Name</label>
                        <input type="text" id="user_name" name="user_name" placeholder="Enter full legal name" required>
                    </div>

                    <!-- Row 2 -->
                    <div class="form-group">
                        <label for="user_ic">IC Number</label>
                        <input type="text" id="user_ic" name="user_ic" placeholder="e.g. 900101-01-1234" required>
                    </div>
                    <div class="form-group">
                        <label for="user_phone">Phone Number</label>
                        <input type="text" id="user_phone" name="user_phone" placeholder="e.g. 012-3456789" required>
                    </div>

                    <!-- Row 3 -->
                    <div class="form-group">
                        <label for="user_email">Email Address</label>
                        <input type="email" id="user_email" name="user_email" placeholder="email@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="user_birthday">Birthday</label>
                        <input type="date" id="user_birthday" name="user_birthday" required>
                    </div>

                    <!-- Row 4 -->
                    <div class="form-group full-width">
                        <label for="user_address">Residential Address</label>
                        <textarea id="user_address" name="user_address" rows="3" placeholder="Enter full address"
                            required></textarea>
                    </div>

                    <!-- Row 5 -->
                    <div class="form-group">
                        <label>Gender</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="user_gender" value="male" required> Male
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="user_gender" value="female" required> Female
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <!-- Placeholder to keep grid alignment -->
                    </div>

                    <!-- Row 6 -->
                    <div class="form-group">
                        <label for="user_username">System Username</label>
                        <input type="text" id="user_username" name="user_username" placeholder="e.g. ahmad_committee"
                            required>
                    </div>
                    <div class="form-group">
                        <label for="user_password">Temporary Password</label>
                        <input type="password" id="user_password" name="user_password" required>
                    </div>
                </div>

                <button type="submit" name="createcommittee2" class="btn btn-submit">
                    ✨ Create Committee Member
                </button>
            </form>
        </div>
    </div>

</body>

</html>