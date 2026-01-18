<?php
session_start();
include "dbconnect.php";
include "villagers_navbar.php";

$message = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Update Villager Profile - Kampung Penia</title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
:root {
    --sapphire-deep: #0B1E3B;
    --sapphire-light: #1e3a8a;
    --champagne: #F3E5AB;
    --bronze: #cd7f32;
    --white: #ffffff;
    --shadow-royal: 0 12px 35px rgba(11, 30, 59, 0.15);
    --radius-lg: 16px;
    --input-icon-color: rgba(243,229,171,0.7);
}

body {
    font-family: 'Lato', sans-serif;
    margin: 0;
    padding: 0;
    background: linear-gradient(180deg, var(--sapphire-light) 0%, var(--sapphire-deep) 100%);
    color: var(--white);
    background-image: url('https://www.transparenttextures.com/patterns/cubes.png');
    background-repeat: repeat;
    background-size: 100px;
}

.container {
    max-width: 600px;
    background: rgba(11, 30, 59, 0.95);
    margin: 80px auto;
    padding: 40px 30px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-royal);
    text-align: center;
    position: relative;
    overflow: hidden;
}

h1 {
    font-family: 'Cinzel', serif;
    font-size: 2rem;
    color: var(--champagne);
    margin-bottom: 30px;
    text-shadow: 2px 2px 8px rgba(0,0,0,0.4);
}

form {
    display: flex;
    flex-direction: column;
    gap: 20px; /* space between inputs */
    position: relative;
    z-index: 1;
}

/* Input group wrapper */
.input-group {
    position: relative;
    width: 100%;
    display: flex;
    align-items: center;
}

label {
    font-weight: bold;
    margin-bottom: 6px;
    color: var(--champagne);
    font-size: 0.95rem;
    width: 120px; /* fixed width for label */
    text-align: left;
}

.input-wrapper {
    position: relative;
    flex: 1;
}

input[type="text"], input[type="email"] {
    width: 100%;
    padding: 12px 12px 12px 40px; /* padding-left for icon */
    border-radius: 12px;
    border: none;
    font-size: 14px;
    background: rgba(255,255,255,0.1);
    color: var(--white);
    outline: none;
    transition: 0.3s;
}

input[type="text"]:focus, input[type="email"]:focus {
    background: rgba(243, 229, 171, 0.15);
    box-shadow: 0 0 10px var(--champagne);
}

.input-icon {
    position: absolute;
    top: 50%;
    left: 12px;
    transform: translateY(-50%);
    font-size: 18px;
    color: var(--input-icon-color);
    pointer-events: none;
}

input[type="submit"] {
    background: linear-gradient(135deg, var(--sapphire-light), var(--sapphire-deep));
    color: var(--champagne);
    font-size: 16px;
    font-weight: bold;
    padding: 12px 25px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    box-shadow: var(--shadow-royal);
    transition: all 0.3s ease;
    letter-spacing: 1px;
}

input[type="submit"]:hover {
    background: linear-gradient(135deg, var(--sapphire-deep), var(--sapphire-light));
    transform: scale(1.05);
}

.message {
    font-size: 16px;
    margin-bottom: 15px;
    font-weight: bold;
}

.success { color: #28a745; }
.error { color: #ff4c4c; }

@media (max-width: 700px) {
    .container { padding: 30px 20px; }
    h1 { font-size: 1.6rem; }
    input[type="submit"] { font-size: 14px; padding: 10px 20px; }
    label { width: 100%; margin-bottom: 4px; }
    .input-group { flex-direction: column; align-items: flex-start; }
    .input-wrapper { width: 100%; }
}
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="container">
    <h1>Update Your Profile</h1>

    <?php
    if (isset($_POST['updateVillagerDetails'])) {

        $villager_name = mysqli_real_escape_string($conn, $_POST['villager_name']);
        $villager_phone = mysqli_real_escape_string($conn, $_POST['villager_phone']);
        $villager_address = mysqli_real_escape_string($conn, $_POST['villager_address']);
        $villager_email = mysqli_real_escape_string($conn, $_POST['villager_email']);

        $sql_update = "UPDATE villagers
                       SET villager_name = '$villager_name',
                           villager_phone = '$villager_phone',
                           villager_address = '$villager_address',
                           villager_email = '$villager_email'
                       WHERE villager_id = '".$_SESSION["villager_id"]."'";

        $update = mysqli_query($conn, $sql_update);

        if ($update) {
            if (mysqli_affected_rows($conn) > 0) {
                $message = "<span class='success'>✅ Updated successfully.</span>";
                $_SESSION['villager_name'] = $villager_name;
            } else {
                $message = "<span class='error'>⚠️ No changes were made.</span>";
            }
        } else {
            $message = "<span class='error'>❌ Error updating details: " . mysqli_error($conn) . "</span>";
        }
    }

    $sql = "SELECT * FROM villagers WHERE villager_id = '".$_SESSION["villager_id"]."'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        ?>

        <?php if ($message != "") echo "<p class='message'>$message</p>"; ?>

        <form method='POST'>
            <div class="input-group">
                <label>Full Name:</label>
                <div class="input-wrapper">
                    <i class="fas fa-user input-icon"></i>
                    <input type='text' name='villager_name' value='<?php echo htmlspecialchars($row['villager_name']); ?>' required>
                </div>
            </div>

            <div class="input-group">
                <label>Phone:</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone input-icon"></i>
                    <input type='text' name='villager_phone' value='<?php echo htmlspecialchars($row['villager_phone']); ?>' required>
                </div>
            </div>

            <div class="input-group">
                <label>Address:</label>
                <div class="input-wrapper">
                    <i class="fas fa-home input-icon"></i>
                    <input type='text' name='villager_address' value='<?php echo htmlspecialchars($row['villager_address']); ?>' required>
                </div>
            </div>

            <div class="input-group">
                <label>Email:</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type='email' name='villager_email' value='<?php echo htmlspecialchars($row['villager_email']); ?>' required>
                </div>
            </div>

            <input type='submit' name='updateVillagerDetails' value='Update Profile'>
        </form>

    <?php
    } else {
        echo "<p class='error'>No record found.</p>";
    }
    ?>

</div>
</body>
</html>
