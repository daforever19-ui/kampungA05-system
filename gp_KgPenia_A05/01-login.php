<?php
session_start();
include 'dbconnect.php';

$login_error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE user_username = '$username'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($password, $row['user_password'])) {
            $_SESSION['user_id']   = $row['user_id'];
            $_SESSION['user_name'] = $row['user_name'];
            $_SESSION['user_role'] = $row['user_role'];
            $_SESSION['user_password_status'] = $row['user_password_status'];

            if ($row['user_role'] == 'admin') {
                header("Location: 02.01-admin_profile.php");
                exit();
            }
            if ($row['user_role'] == 'committee') {
                if ($row['user_password_status'] == 'unchanged') {
                    header("Location: 03.01-update_committee_password.php");
                } else {
                    header("Location: 03.03-committee_dashboard.php");
                }
                exit();
            }
        } else {
            $login_error = "Invalid username or password.";
        }
    } else {
        $sql = "SELECT * FROM villagers WHERE villager_username = '$username'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if (password_verify($password, $row['villager_password'])) {
                $_SESSION['villager_id']   = $row['villager_id'];
                $_SESSION['villager_name'] = $row['villager_name'];
                $_SESSION['villager_username'] = $row['villager_username'];
                $_SESSION['user_role']     = 'villager';
                header("Location: 04.03-villagers_dashboard.php");
                exit();
            } else {
                $login_error = "Invalid username or password.";
            }
        } else {
            $login_error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>KAMPUNG PENIA - Login</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin:0; padding:0; font-family:'Poppins', sans-serif; }

body {
    margin:0;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    /* Village Background */
    background: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.3)), 
                url('https://wallpaperaccess.com/full/11723120.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
}

.container {
    background: rgba(255, 255, 255, 0.2); 
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.4);
    border-radius: 30px;
    box-shadow: 0 25px 50px rgba(0,0,0,0.3);
    padding: 50px 40px;
    max-width: 420px;
    width: 90%;
    text-align: center;
    position: relative;
    animation: fadeSlide 0.8s ease-out;
}

@keyframes fadeSlide {
    0% { opacity: 0; transform: translateY(20px); }
    100% { opacity: 1; transform: translateY(0); }
}

h1 {
    font-size: 34px;
    color: #000000; /* Black as requested */
    font-weight: 900;
    margin-bottom: 5px;
    text-shadow: 0px 0px 10px rgba(255,255,255,0.5);
}

.subtitle {
    color: #2e7d32; /* Deep Green as requested */
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 35px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

form { display:flex; flex-direction:column; gap:18px; text-align:left; }
label { font-weight:700; color:#000; font-size:14px; margin-left: 5px; }

input[type="text"], input[type="password"] {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: 1px solid rgba(0,0,0,0.2);
    background: rgba(255, 255, 255, 0.5);
    color: #000;
    font-size: 15px;
    transition: all 0.3s ease;
}

input[type="text"]::placeholder, input[type="password"]::placeholder {
    color: #444;
}

input[type="text"]:focus, input[type="password"]:focus {
    outline: none;
    background: rgba(255, 255, 255, 0.8);
    border-color: #2e7d32;
}

input[type="submit"] {
    margin-top: 10px;
    padding: 16px;
    border-radius: 12px;
    border: none;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    color: #fff;
    background: #2e7d32; /* Green as requested */
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

input[type="submit"]:hover {
    background: #1b5e20;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
}

.signup-btn {
    background: transparent !important;
    color: #000 !important;
    border: 2px solid #000 !important;
    font-weight: 700;
    margin-top: 10px;
}
.signup-btn:hover {
    background: rgba(0,0,0,0.1) !important;
}

.error-msg {
    background: rgba(198, 40, 40, 0.9);
    color: #fff;
    padding: 12px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 20px;
}

p.footer-text {
    margin-top:25px;
    color:#000;
    font-weight: 600;
    font-size: 14px;
}
</style>
</head>
<body>

<div class="container">
    <h1>KAMPUNG PENIA</h1>
    <p class="subtitle">Village Community Reporting and Management System</p>

    <?php if($login_error != "") { ?>
        <div class="error-msg"><?php echo $login_error; ?></div>
    <?php } ?>

    <form action="" method="POST">
        <div>
            <label for="username">Username</label>
            <input type="text" name="username" placeholder="Enter Username" required>
        </div>
        
        <div>
            <label for="password">Password</label>
            <input type="password" name="password" placeholder="Enter Password" required>
        </div>
        
        <input type="submit" name="login" value="Login">
    </form>

    <p class="footer-text">Need an account?</p>
    <form action="04.01-villagers_create_account.php" method="GET">
        <input type="submit" value="Sign Up Now" class="signup-btn">
    </form>
</div>

</body>
</html>