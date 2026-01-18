<?php
session_start();
include 'dbconnect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['createvillager'])) {
    $_SESSION["villager_name"] = $_POST['villager_name'];
    $_SESSION["villager_ic"] = $_POST['villager_ic'];
    $_SESSION["villager_phone"] = $_POST['villager_phone'];
    $_SESSION["villager_email"] = $_POST['villager_email'];
    $_SESSION["villager_address"] = $_POST['villager_address'];
    $_SESSION["villager_gender"] = $_POST['villager_gender'];
    $_SESSION["villager_birthday"] = $_POST['villager_birthday'];
    $_SESSION["villager_username"] = $_POST['villager_username'];
    $_SESSION["villager_password"] = $_POST['villager_password'];
    $_SESSION["confirm_password"] = $_POST['confirm_password'];

    if ($_SESSION["villager_password"] !== $_SESSION["confirm_password"]) {
        $error = "Passwords do not match.";
    } else {
        $sql_phone = "SELECT * FROM villagers WHERE villager_phone = '" . $_SESSION['villager_phone'] . "'";
        $result_phone = mysqli_query($conn, $sql_phone);
        if (!$result_phone) die("Error executing query: " . mysqli_error($conn));
        if (mysqli_num_rows($result_phone) > 0) {
            $error = "The phone number is already used.";
        } else {
            $sql_username = "SELECT * FROM villagers WHERE villager_username = '" . $_SESSION['villager_username'] . "'";
            $result_username = mysqli_query($conn, $sql_username);
            if (!$result_username) die("Error executing query: " . mysqli_error($conn));
            if (mysqli_num_rows($result_username) > 0) {
                $error = "The username is already used.";
            } else {
                $hashed_password = password_hash($_SESSION["villager_password"], PASSWORD_DEFAULT);
                $sql_insert = "INSERT INTO villagers 
                (villager_name, villager_ic, villager_phone, villager_email, villager_address, villager_gender, villager_birthday, villager_username, villager_password)
                VALUES (
                '".$_SESSION["villager_name"]."',
                '".$_SESSION["villager_ic"]."',
                '".$_SESSION["villager_phone"]."',
                '".$_SESSION["villager_email"]."',
                '".$_SESSION["villager_address"]."',
                '".$_SESSION["villager_gender"]."',
                '".$_SESSION["villager_birthday"]."',
                '".$_SESSION["villager_username"]."',
                '$hashed_password'
                )";

                $executed = mysqli_query($conn, $sql_insert);
                if ($executed) {
                    header('Location: 04.02-villagers_created_account.php');
                    exit();
                } else {
                    $error = "Error: " . mysqli_error($conn);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registration - Kampung Penia</title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Playfair+Display:wght@700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
    /* Dashboard Theme Variables */
    :root {
        --sapphire-deep: #0B1E3B;
        --sapphire-light: #1e3a8a;
        --champagne: #F3E5AB;
        --bronze: #cd7f32;
        --pearl: #f8f9fa;
        --white: #ffffff;
    }

    * { box-sizing: border-box; margin:0; padding:0; font-family: 'Lato', sans-serif; }

    body {
        margin: 0;
        padding: 40px 20px;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        /* Same Background as Dashboard */
        background-color: var(--pearl);
        background-image: radial-gradient(circle at 10% 20%, rgba(243, 229, 171, 0.2) 0%, transparent 20%);
        position: relative;
        overflow-x: hidden;
    }

    /* Same Cubes Pattern as Dashboard */
    body::before {
        content: '';
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: url('https://www.transparenttextures.com/patterns/cubes.png');
        opacity: 0.05;
        z-index: -1;
    }

    .container {
        /* Container matches Dashboard Card Style */
        background: linear-gradient(135deg, var(--sapphire-deep), #1a3a5f);
        border-radius: 16px;
        box-shadow: 0 12px 35px rgba(11, 30, 59, 0.2);
        padding: 40px;
        max-width: 550px;
        width: 100%;
        border-bottom: 4px solid var(--bronze);
        border-top: 1px solid rgba(243, 229, 171, 0.3);
        animation: slideIn 0.6s ease-out;
    }

    @keyframes slideIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    h2 {
        font-family: 'Cinzel', serif;
        font-size: 2.2rem;
        color: var(--champagne);
        text-align: center;
        margin-bottom: 5px;
        letter-spacing: 2px;
        text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    }

    .subtitle {
        font-family: 'Playfair Display', serif;
        text-align: center;
        font-style: italic;
        color: var(--white);
        opacity: 0.9;
        margin-bottom: 35px;
        display: block;
        font-size: 1.1rem;
    }

    .error {
        background: rgba(205, 127, 50, 0.2);
        color: var(--champagne);
        padding: 12px;
        border-radius: 8px;
        font-size: 14px;
        margin-bottom: 20px;
        border: 1px solid var(--bronze);
        text-align: center;
    }

    form { display:flex; flex-direction:column; gap:18px; }
    
    label { 
        font-family: 'Cinzel', serif;
        font-weight: 700; 
        color: var(--champagne); 
        font-size: 0.85rem; 
        letter-spacing: 1px;
        margin-left: 2px;
    }

    input[type="text"], input[type="email"], input[type="password"], input[type="date"], textarea {
        width: 100%;
        padding: 14px;
        border-radius: 8px;
        border: 1px solid rgba(243, 229, 171, 0.2);
        background: rgba(255, 255, 255, 0.1);
        color: var(--white);
        font-size: 1rem;
        transition: 0.3s;
    }

    input:focus, textarea:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.15);
        border-color: var(--champagne);
    }

    .gender-container { 
        display:flex; 
        gap: 20px; 
        align-items:center; 
        color: var(--white);
        padding: 5px;
    }

    /* Submit Button matches Dashboard Register Button */
    input[type="submit"] {
        margin-top: 20px;
        padding: 16px;
        border-radius: 12px;
        border: none;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        color: var(--white);
        background: linear-gradient(135deg, var(--bronze), var(--champagne));
        box-shadow: 0 8px 20px rgba(205, 127, 50, 0.4);
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    input[type="submit"]:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(205, 127, 50, 0.6);
        filter: brightness(1.1);
    }

    .footer-link {
        text-align: center;
        margin-top: 30px;
        color: var(--white);
        font-size: 0.95rem;
        opacity: 0.8;
    }

    .footer-link a { 
        color: var(--champagne); 
        text-decoration: none; 
        font-weight: 700;
        margin-left: 5px;
    }

    .footer-link a:hover { text-decoration: underline; }

    textarea { resize:none; height: 90px; }
</style>
</head>
<body>

<div class="container">
    <h2>Registration</h2>
    <span class="subtitle">Join the Kampung Penia Community ⚜️</span>
    
    <?php if ($error): ?>
        <p class="error"><?php echo $error; ?></p>
    <?php endif; ?>

    <form method="POST">
        <div>
            <label>Full Name</label>
            <input type="text" name="villager_name" placeholder="Enter Full Name" required>
        </div>

        <div>
            <label>IC Number</label>
            <input type="text" name="villager_ic" placeholder="900101-01-1234" required>
        </div>

        <div>
            <label>Phone Number</label>
            <input type="text" name="villager_phone" placeholder="012-3456789" required>
        </div>

        <div>
            <label>Email Address</label>
            <input type="email" name="villager_email" placeholder="resident@gmail.com" required>
        </div>

        <div>
            <label>Residential Address</label>
            <textarea name="villager_address" placeholder="House Number and Street Name" required></textarea>
        </div>

        <div class="gender-container">
            <label style="margin-bottom:0;">Gender:</label>
            <label style="font-family:'Lato'; font-weight:400;"><input type="radio" name="villager_gender" value="male" required> Male</label>
            <label style="font-family:'Lato'; font-weight:400;"><input type="radio" name="villager_gender" value="female" required> Female</label>
        </div>

        <div>
            <label>Date of Birth</label>
            <input type="date" name="villager_birthday" required>
        </div>

        <div>
            <label>Username</label>
            <input type="text" name="villager_username" placeholder="Choose a username" required>
        </div>

        <div>
            <label>Password</label>
            <input type="password" name="villager_password" placeholder="••••••••" required>
        </div>

        <div>
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="••••••••" required>
        </div>

        <input type="submit" name="createvillager" value="Complete Registration">
    </form>
    
    <div class="footer-link">
        Already have an account? <a href="01-login.php">Login Now</a>
    </div>
</div>

</body>
</html>