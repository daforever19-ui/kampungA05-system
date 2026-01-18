<?php
session_start();
include 'dbconnect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Registration Successful - Kampung Penia</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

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

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'Lato', sans-serif;
    }

    body {
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
        /* Matches Dashboard Background */
        background-color: var(--pearl);
        background-image: radial-gradient(circle at 10% 20%, rgba(243, 229, 171, 0.2) 0%, transparent 20%);
        position: relative;
    }

    /* Matches Dashboard Pattern */
    body::before {
        content: '';
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: url('https://www.transparenttextures.com/patterns/cubes.png');
        opacity: 0.05;
        z-index: -1;
    }

    /* CARD - Matches Sapphire Theme from Create Account */
    .card {
        background: linear-gradient(135deg, var(--sapphire-deep), #1a3a5f);
        max-width: 500px;
        width: 100%;
        padding: 50px 40px;
        border-radius: 16px;
        box-shadow: 0 12px 35px rgba(11, 30, 59, 0.3);
        text-align: center;
        border-bottom: 4px solid var(--bronze);
        border-top: 1px solid rgba(243, 229, 171, 0.3);
        animation: fadeIn 0.7s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ICON */
    .check-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 25px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--champagne);
        font-size: 40px;
        border: 2px solid var(--bronze);
        box-shadow: 0 0 15px rgba(205, 127, 50, 0.3);
    }

    /* TITLE - Luxury Style */
    h2 {
        font-family: 'Cinzel', serif;
        font-size: 2.2rem;
        font-weight: 700;
        color: var(--champagne);
        letter-spacing: 2px;
        text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        margin-bottom: 10px;
    }

    .divider {
        width: 60px;
        height: 2px;
        background: var(--bronze);
        margin: 15px auto 25px;
        border-radius: 2px;
    }

    /* TEXT */
    p {
        font-family: 'Playfair Display', serif;
        color: var(--white);
        font-size: 1.1rem;
        line-height: 1.6;
        margin-bottom: 35px;
        font-style: italic;
        opacity: 0.9;
    }

    /* BUTTON - Matches Dashboard Register Button */
    input[type="submit"] {
        padding: 16px 45px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--bronze), var(--champagne));
        color: var(--white);
        font-size: 1rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 8px 20px rgba(205, 127, 50, 0.4);
    }

    input[type="submit"]:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(205, 127, 50, 0.6);
        filter: brightness(1.1);
    }
</style>
</head>

<body>

<div class="card">
    <div class="check-icon">✓</div>

    <h2>Account Created</h2>
    <div class="divider"></div>

    <p>
        Welcome to the community! Your account has been created successfully.<br>
        You may now access the resident portal.
    </p>

    <form action="01-login.php" method="GET">
        <input type="submit" value="Proceed to Login">
    </form>
</div>

</body>
</html>