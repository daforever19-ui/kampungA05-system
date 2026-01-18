<?php
session_start();
include "dbconnect.php";
include "committee_navbar.php";

/* =====================
   ACCESS CONTROL
===================== */
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'committee') {
    header("Location: 01-login.php");
    exit();
}

$message = "";

/* =====================
   UPDATE DETAILS
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateCommitteeDetails'])) {

    $name    = mysqli_real_escape_string($conn, $_POST['committeename']);
    $phone   = mysqli_real_escape_string($conn, $_POST['committeephone']);
    $address = mysqli_real_escape_string($conn, $_POST['committeeaddress']);
    $email   = mysqli_real_escape_string($conn, $_POST['committeeemail']);

    $sql_update = "
        UPDATE user SET
            user_name    = '$name',
            user_phone   = '$phone',
            user_address = '$address',
            user_email   = '$email'
        WHERE user_id = '".$_SESSION['user_id']."'
    ";

    if (mysqli_query($conn, $sql_update)) {
        $message = "<div class='message success'>Profile updated successfully ✔</div>";
    } else {
        $message = "<div class='message warning'>Update failed. Please try again.</div>";
    }
}

/* =====================
   FETCH CURRENT USER
===================== */
$sql = "SELECT * FROM user WHERE user_id = '".$_SESSION['user_id']."'";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Update Committee Profile</title>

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

h1 {
    font-family: 'Playfair Display', serif;
    text-align: center;
    color: var(--emerald-deep);
    margin: 40px 0 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 35px;
}

.form-container {
    max-width: 600px;
    margin: 0 auto 60px;
    padding: 40px;
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

label {
    font-weight: 700;
    color: var(--emerald-deep);
}

input[type="text"],
input[type="email"] {
    width: 100%;
    padding: 14px;
    margin-top: 8px;
    margin-bottom: 22px;
    border-radius: 10px;
    border: 1px solid #ddd;
    font-size: 15px;
    background-color: #f9fdfb;
}

input:focus {
    outline: none;
    border-color: var(--gold-mute);
    box-shadow: 0 0 0 2px rgba(197,160,89,0.2);
}

input[type="submit"] {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--emerald-deep), var(--emerald-light));
    border: none;
    border-radius: 30px;
    color: var(--gold-light);
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s;
}

input[type="submit"]:hover {
    opacity: 0.95;
}

.message {
    text-align: center;
    font-weight: 700;
    margin-top: 22px;
}

.message.success {
    color: #27ae60;
}

.message.warning {
    color: #c0392b;
}
</style>

</head>
<body>

<h1>Update Committee Profile</h1>
<div class="subtitle">Keep your committee information up to date</div>

<div class="form-container">

<form method="POST">

    <label>Full Name</label>
    <input type="text" name="committeename" value="<?= $user['user_name']; ?>" required>

    <label>Phone</label>
    <input type="text" name="committeephone" value="<?= $user['user_phone']; ?>" required>

    <label>Address</label>
    <input type="text" name="committeeaddress" value="<?= $user['user_address']; ?>">

    <label>Email</label>
    <input type="email" name="committeeemail" value="<?= $user['user_email']; ?>" required>

    <input type="submit" name="updateCommitteeDetails" value="Update Details">

</form>

<?php if (!empty($message)) echo $message; ?>

</div>
</body>
</html>
