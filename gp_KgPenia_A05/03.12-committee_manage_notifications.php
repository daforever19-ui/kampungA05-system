<?php
session_start();
include 'dbconnect.php';

// ✅ ACCESS CONTROL
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

include 'committee_navbar.php';

$message = '';

/* =========================
   HANDLE UPDATE / DELETE
========================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ===== UPDATE =====
    if (isset($_POST['update'], $_POST['notification_id'])) {

        $notification_id = intval($_POST['notification_id']);
        $title = mysqli_real_escape_string($conn, $_POST['notification_title']);
        $description = mysqli_real_escape_string($conn, $_POST['notification_description']);
        $status = ($_POST['status'] === 'enable') ? 'enable' : 'disable';

        $update_sql = "
            UPDATE notification 
            SET 
                notification_title='$title',
                notification_description='$description',
                status='$status'
            WHERE notification_id='$notification_id'
        ";

        if (mysqli_query($conn, $update_sql)) {
            $message = "✅ Notification updated successfully!";
        } else {
            $message = "❌ Update failed: " . mysqli_error($conn);
        }
    }

    // ===== DELETE =====
    if (isset($_POST['delete'], $_POST['notification_id'])) {

        $notification_id = intval($_POST['notification_id']);
        $delete_sql = "DELETE FROM notification WHERE notification_id='$notification_id'";

        if (mysqli_query($conn, $delete_sql)) {
            $message = "✅ Notification deleted successfully!";
        } else {
            $message = "❌ Delete failed: " . mysqli_error($conn);
        }
    }
}

/* =========================
   FETCH NOTIFICATIONS
========================= */
$sql = "SELECT * FROM notification ORDER BY created_at DESC";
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
    text-align:center;
    margin-bottom:25px;
}
.message {
    padding:12px 18px;
    margin:0 auto 20px;
    border-radius:12px;
    font-weight:700;
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
    width:fit-content;
}
.table-container {
    max-width:1100px;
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
    vertical-align:top;
}
input[type=text], textarea, select {
    width:95%;
    padding:6px 8px;
    border-radius:10px;
    border:1px solid #ccc;
    font-family:'Lato';
}
textarea {
    resize:vertical;
    min-height:60px;
}
.btn {
    padding:6px 14px;
    border:none;
    border-radius:20px;
    cursor:pointer;
    font-weight:700;
    transition:.3s;
    font-size:14px;
    color:#fff;
}
.btn-update { background:var(--emerald-light); }
.btn-update:hover { background:var(--emerald-deep); transform:translateY(-2px); }
.btn-delete { background:#dc3545; }
.btn-delete:hover { background:#b52a30; transform:translateY(-2px); }
.btn-add {
    display:inline-block;
    margin-bottom:20px;
    background:var(--emerald-light);
    color:#fff;
    padding:8px 20px;
    border-radius:20px;
    text-decoration:none;
    font-weight:700;
}
.btn-add:hover { background:var(--emerald-deep); }
</style>
</head>

<body>

<h2>🔔 Manage Notifications</h2>

<?php if ($message): ?>
    <div class="message"><?= $message ?></div>
<?php endif; ?>

<a href="03.11-committee_add_notifications.php" class="btn-add">➕ Add Notification</a>

<div class="table-container">
<table>
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Details</th>
    <th>Date</th>
    <th>Status</th>
    <th>Actions</th>
</tr>

<?php while ($row = mysqli_fetch_assoc($result)): ?>
<tr>
<form method="POST">
    <td><?= $row['notification_id'] ?></td>

    <td>
        <input type="text" name="notification_title"
               value="<?= htmlspecialchars($row['notification_title']) ?>">
    </td>

    <td>
        <textarea name="notification_description"><?= htmlspecialchars($row['notification_description']) ?></textarea>
    </td>

    <td>
        <?= date("d M Y, H:i", strtotime($row['created_at'])) ?>
    </td>

    <td>
        <select name="status">
            <option value="enable" <?= ($row['status']=='enable')?'selected':'' ?>>Enable ✅</option>
            <option value="disable" <?= ($row['status']=='disable')?'selected':'' ?>>Disable ❌</option>
        </select>
    </td>

    <td>
        <input type="hidden" name="notification_id" value="<?= $row['notification_id'] ?>">
        <button type="submit" name="update" class="btn btn-update">Update 🔄</button><br><br>
        <button type="submit" name="delete" class="btn btn-delete"
                onclick="return confirm('Are you sure you want to delete this notification?')">
            Delete 🗑️
        </button>
    </td>
</form>
</tr>
<?php endwhile; ?>

</table>
</div>

</body>
</html>