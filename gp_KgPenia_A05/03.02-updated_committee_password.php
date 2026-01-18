<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Password Updated</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
:root {
    --emerald-deep: #0f3d32;
    --emerald-light: #1b4d3e;
    --gold-light: #e6d5b8;
    --ivory: #fcfbf8;
    --white: #ffffff;
}

body {
    font-family: 'Lato', sans-serif;
    background: var(--ivory);
    margin: 0;
}

.success-box {
    max-width: 500px;
    margin: 120px auto;
    background: var(--white);
    padding: 50px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 12px 40px rgba(15,61,50,0.2);
}

h1 {
    font-family: 'Playfair Display', serif;
    color: var(--emerald-deep);
    margin-bottom: 10px;
}

p {
    color: #555;
    margin-bottom: 35px;
}

a button {
    padding: 14px 35px;
    border-radius: 30px;
    border: none;
    background: linear-gradient(135deg, var(--emerald-deep), var(--emerald-light));
    color: var(--gold-light);
    font-weight: 700;
    cursor: pointer;
}
</style>
</head>

<body>

<div class="success-box">
    <h1>Password Updated</h1>
    <p>Your password has been changed successfully.<br>Please login again.</p>

    <a href="01-login.php">
        <button>Go to Login</button>
    </a>
</div>

</body>
</html>
