<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

$updateMessage = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['post']) && isset($_POST['status'])) {
        foreach ($_POST['status'] as $notification_id => $status) {
            $notification_id = intval($notification_id);
            $update_sql = "UPDATE notification SET status='enable' WHERE notification_id='$notification_id'";
            mysqli_query($conn, $update_sql);
        }
        $updateMessage = "✅ Notifications posted successfully!";
    }
    if (isset($_POST['update'])) {
        header("Location: 03.12-committee_manage_notifications.php");
        exit();
    }
}

// Fetch enabled notifications
$sql = "SELECT * FROM notification WHERE status='enable' ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Notifications</title>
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

body {
    font-family:'Lato',sans-serif;
    background:var(--ivory);
    padding:40px 20px;
}
h2 {
    font-family:'Playfair Display',serif;
    color:var(--emerald-deep);
    font-size:2.4rem;
    margin-bottom:25px;
    text-align:center;
}

/* Message */
.message {
    padding:12px 18px;
    margin-bottom:20px;
    border-radius:12px;
    font-weight:700;
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
    width:fit-content;
}

/* Table */
.table-container {
    max-width:1000px;
    margin:auto;
    background:#fff;
    padding:25px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
}
table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    margin-top:15px;
}
th {
    background:linear-gradient(90deg,var(--emerald-deep),var(--emerald-light));
    color:var(--gold-soft);
    padding:12px;
}
td {
    padding:12px;
    text-align:center;
    border-bottom:1px solid #e3ece9;
}

/* Status badge */
.badge-enable {
    background:#27ae60;
    color:#fff;
    padding:4px 10px;
    border-radius:12px;
    font-weight:700;
}

/* Buttons */
.btn {
    padding:8px 16px;
    border:none;
    border-radius:20px;
    cursor:pointer;
    font-weight:700;
    transition:0.3s;
    font-size:14px;
}
.btn-post { background:var(--emerald-deep); color:var(--gold-soft); }
.btn-post:hover { background:var(--emerald-light); transform:translateY(-2px); }
.btn-update { background:var(--gold); color:#fff; }
.btn-update:hover { background:#c4a058; transform:translateY(-2px); }
.btn-add {
    background:var(--emerald-light);
    color:#fff;
    padding:8px 18px;
    border-radius:20px;
    text-decoration:none;
    font-weight:700;
}
.btn-add:hover { background:var(--emerald-deep); }

/* Hidden input */
input[type="hidden"] { display:none; }
</style>
</head>
<body>

<h2>🔔 Manage Enabled Notifications</h2>

<?php if ($updateMessage != ''): ?>
    <div class="message"><?php echo $updateMessage; ?></div>
<?php endif; ?>

<form method="POST">
<div class="table-container">
<table>
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Date</th>
    <th>Status</th>
</tr>

<?php if(mysqli_num_rows($result) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($result)): ?>
<tr>
    <td><?php echo $row['notification_id']; ?></td>
    <td>📌 <?php echo htmlspecialchars($row['notification_title']); ?></td>
    <td>🗓️ <?php echo date("d M Y, H:i", strtotime($row['created_at'])); ?></td>
    <td><span class="badge-enable">Enable</span></td>
    <input type="hidden" name="status[<?php echo $row['notification_id']; ?>]" value="enable">
</tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="4">No notifications available.</td>
</tr>
<?php endif; ?>

<tr>
    <td colspan="4">
        <a href="03.11-committee_add_notifications.php" class="btn-add">➕ Add Notification</a>
    </td>
</tr>
</table>
</div>

<br>

</form>

</body>
</html>
