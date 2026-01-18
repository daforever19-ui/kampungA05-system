<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

$message = '';

if (isset($_POST['add'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    $sql = "INSERT INTO notification (notification_title, notification_description, status, created_at)
            VALUES ('$title', '$description', 'enable', NOW())";

    if (mysqli_query($conn, $sql)) {
        $message = "✅ Notification added successfully!";
    } else {
        $message = "❌ Failed to add notification: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Notification</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
:root {
    --emerald-deep:#0f3d32;
    --emerald-light:#1b4d3e;
    --gold:#c5a059;
    --gold-soft:#e6d5b8;
    --ivory:#fcfbf8;
    --shadow:0 8px 25px rgba(15,61,50,.12);
    --radius:14px;
}
body { font-family:'Lato',sans-serif; background:var(--ivory); padding:40px 20px; }
h2 { font-family:'Playfair Display',serif; color:var(--emerald-deep); font-size:2.4rem; text-align:center; margin-bottom:20px; }

/* Container */
.container {
    max-width:600px; margin:auto;
    background:#fff; padding:30px;
    border-radius:var(--radius); box-shadow:var(--shadow);
}

/* Inputs */
label { font-weight:700; display:block; margin-bottom:6px; font-size:15px; }
input, textarea { width:100%; padding:12px; border-radius:10px; border:1px solid #ccc; margin-bottom:12px; font-size:15px; }
textarea { resize:vertical; height:100px; }
input:focus, textarea:focus { border-color:var(--emerald-light); outline:none; }

/* Buttons */
input[type="submit"] {
    background:var(--emerald-deep); color:var(--gold-soft);
    font-weight:700; border:none; padding:15px;
    width:100%; border-radius:12px; font-size:16px; cursor:pointer; transition:0.3s;
}
input[type="submit"]:hover { background:var(--emerald-light); transform:scale(1.02); }

/* Message */
.message {
    padding:12px 15px; margin-bottom:20px;
    border-radius:12px; font-weight:700; background:#d4edda; color:#155724; border:1px solid #c3e6cb;
}
</style>
</head>
<body>

<div class="container">
<h2>📝 Add New Notification</h2>

<?php if ($message != ''): ?>
    <div class="message"><?php echo $message; ?></div>
<?php endif; ?>

<form method="POST">
    <label>Title 🏷️</label>
    <input type="text" name="title" required placeholder="Enter notification title">

    <label>Description 📄</label>
    <textarea name="description" required placeholder="Enter notification description"></textarea>

    <input type="submit" name="add" value="✅ Add Notification">
</form>
</div>

</body>
</html>
