<?php
session_start();
include "dbconnect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'committee') {
    header("Location: 01-login.php");
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updatePassword2'])) {

    $current_password = $_POST['current_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $user_id          = $_SESSION['user_id'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = "All fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $message = "New password and confirmation password do not match.";
    } else {
        $check = mysqli_query($conn, "SELECT user_password FROM user WHERE user_id = '$user_id'");
        if ($check && mysqli_num_rows($check) === 1) {
            $row = mysqli_fetch_assoc($check);
            if (password_verify($current_password, $row['user_password'])) {

                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                mysqli_query($conn, "
                    UPDATE user 
                    SET user_password='$hashed', user_password_status='CHANGED' 
                    WHERE user_id='$user_id'
                ");

                session_unset();
                session_destroy();

                header("Location: 03.02-updated_committee_password.php");
                exit();
            } else {
                $message = "Current password is incorrect.";
            }
        } else {
            $message = "User not found.";
        }
    }
}
?>

<?php include "committee_navbar.php"; ?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Update Password</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
:root {
    --emerald-deep: #0f3d32;
    --emerald-light: #1b4d3e;
    --gold-mute: #c5a059;
    --gold-light: #e6d5b8;
    --ivory: #fcfbf8;
    --white: #ffffff;
    --radius: 14px;
    --shadow: 0 10px 40px rgba(15,61,50,0.15);
}

body {
    font-family: 'Lato', sans-serif;
    background: var(--ivory);
    margin: 0;
}

.page-wrap {
    max-width: 600px;
    margin: 80px auto;
    padding: 40px;
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

h1 {
    font-family: 'Playfair Display', serif;
    text-align: center;
    color: var(--emerald-deep);
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 35px;
}

label {
    font-weight: 700;
    color: var(--emerald-deep);
}

input {
    width: 100%;
    padding: 14px;
    margin-top: 8px;
    margin-bottom: 22px;
    border-radius: 10px;
    border: 1px solid #ddd;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: var(--gold-mute);
}

button {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--emerald-deep), var(--emerald-light));
    border: none;
    border-radius: 30px;
    color: var(--gold-light);
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    opacity: 0.95;
}

.msg {
    text-align: center;
    color: #c0392b;
    margin-bottom: 20px;
    font-weight: 700;
}
</style>
</head>

<body>

<div class="page-wrap">
    <h1>Update Password</h1>
    <div class="subtitle">Secure your committee account</div>

    <?php if ($message): ?>
        <div class="msg"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Current Password</label>
        <input type="password" name="current_password" required>

        <label>New Password</label>
        <input type="password" name="new_password" required>

        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" required>

        <button type="submit" name="updatePassword2">Update Password</button>
    </form>
</div>

</body>
</html>
