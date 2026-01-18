<?php
session_start();
include 'dbconnect.php';

// SESSION CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header("Location: 01-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// =======================
// UPDATE ACTIVITY
// =======================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save'])) {
    $activity_id = $_POST['activity_id'];
    $activity_name = $_POST['activity_name'];
    $activity_details = $_POST['activity_details'];
    $activity_tentative = $_POST['activity_tentative'];
    $activity_datetime = $_POST['activity_datetime'];
    $registration_deadline = $_POST['registration_deadline'];
    $activity_venue = $_POST['activity_venue'];
    $participants = $_POST['participants'];
    $pic_name = $_POST['pic_name'];
    $pic_contact = $_POST['pic_contact'];
    $activity_status = $_POST['activity_status'];

    $stmt = mysqli_prepare($conn, "UPDATE activity SET
        activity_name=?, activity_details=?, activity_tentative=?,
        activity_datetime=?, registration_deadline=?, activity_venue=?,
        participants=?, pic_name=?, pic_contact=?, activity_status=?
        WHERE activity_id=? AND user_id=?");

    // Correct bind_param types: 10 strings (s) + 2 integers (i)
    mysqli_stmt_bind_param($stmt, "ssssssssssii",
        $activity_name, $activity_details, $activity_tentative,
        $activity_datetime, $registration_deadline, $activity_venue,
        $participants, $pic_name, $pic_contact, $activity_status,
        $activity_id, $user_id
    );

    if (mysqli_stmt_execute($stmt)) {
        $message = "✅ Activity updated successfully!";
    } else {
        $message = "❌ Error updating activity: " . mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
}

// =======================
// FETCH ACTIVITIES
// =======================
$sql = "SELECT * FROM activity WHERE user_id=? ORDER BY activity_datetime DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Activities</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
:root {
    --emerald-deep:#0f3d32;
    --emerald-light:#1b4d3e;
    --gold:#c5a059;
    --gold-soft:#e6d5b8;
    --ivory:#fcfbf8;
    --shadow:0 10px 30px rgba(15,61,50,.12);
    --radius:14px;
}

body {
    font-family:'Lato',sans-serif;
    background:var(--ivory);
    margin:0;
    padding:40px 20px;
}

h2 {
    text-align:center;
    font-family:'Playfair Display',serif;
    font-size:2.4rem;
    color:var(--emerald-deep);
    margin-bottom:30px;
}

.table-container {
    max-width:1200px;
    margin:auto;
    background:#fff;
    padding:30px;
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
    font-size:14px;
}

td {
    padding:12px;
    border-bottom:1px solid #e3ece9;
    text-align:center;
    vertical-align:top;
    font-size:14px;
}

td input, td textarea, td select {
    width:100%;
    padding:6px 8px;
    font-size:13px;
    border-radius:8px;
    border:1px solid #ccc;
}

td textarea { resize: vertical; height:60px; }

.btn-save {
    background:var(--emerald-deep);
    color:var(--gold-soft);
    border:none;
    border-radius:20px;
    padding:6px 12px;
    cursor:pointer;
    font-weight:700;
    transition:0.3s;
}
.btn-save:hover { background:var(--emerald-light); transform:translateY(-2px); }

.btn-add {
    background:var(--gold);
    color:#fff;
    padding:8px 16px;
    border-radius:20px;
    font-weight:700;
    text-decoration:none;
    display:inline-block;
    margin-bottom:15px;
    transition:0.3s;
}
.btn-add:hover { background:#c4a058; }

.message {
    padding:12px 20px;
    margin-bottom:15px;
    border-radius:12px;
    font-weight:700;
    color:#fff;
    background:var(--emerald-light);
}
</style>
</head>
<body>

<?php include 'committee_navbar.php'; ?>

<h2>Manage Activities</h2>

<?php if ($message != ""): ?>
<div class="message"><?php echo $message; ?></div>
<?php endif; ?>

<a href="03.09-committee_add_activities.php" class="btn-add">+ Add Activity</a>

<div class="table-container">
<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Details</th>
    <th>Tentative</th>
    <th>Date & Time</th>
    <th>Register Deadline</th>
    <th>Venue</th>
    <th>Limit</th>
    <th>PIC Name</th>
    <th>PIC Contact</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php if(mysqli_num_rows($result) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($result)): ?>
<tr>
    <td><?php echo $row['activity_id']; ?></td>
    <form method="POST">
        <td><input type="text" name="activity_name" value="<?php echo htmlspecialchars($row['activity_name']); ?>"></td>
        <td><textarea name="activity_details"><?php echo htmlspecialchars($row['activity_details']); ?></textarea></td>
        <td><textarea name="activity_tentative"><?php echo htmlspecialchars($row['activity_tentative']); ?></textarea></td>
        <td><input type="datetime-local" name="activity_datetime" value="<?php echo date('Y-m-d\TH:i', strtotime($row['activity_datetime'])); ?>"></td>
        <td><input type="datetime-local" name="registration_deadline" value="<?php echo $row['registration_deadline'] ? date('Y-m-d\TH:i', strtotime($row['registration_deadline'])) : ''; ?>"></td>
        <td><input type="text" name="activity_venue" value="<?php echo htmlspecialchars($row['activity_venue']); ?>"></td>
        <td><input type="number" name="participants" value="<?php echo $row['participants']; ?>"></td>
        <td><input type="text" name="pic_name" value="<?php echo htmlspecialchars($row['pic_name']); ?>"></td>
        <td><input type="text" name="pic_contact" value="<?php echo htmlspecialchars($row['pic_contact']); ?>"></td>
        <td>
            <select name="activity_status">
                <option value="opened" <?php if ($row['activity_status']=='opened') echo 'selected'; ?>>Opened</option>
                <option value="completed" <?php if ($row['activity_status']=='completed') echo 'selected'; ?>>Completed</option>
                <option value="cancelled" <?php if ($row['activity_status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
        </td>
        <td>
            <input type="hidden" name="activity_id" value="<?php echo $row['activity_id']; ?>">
            <button type="submit" name="save" class="btn-save">Save</button>
        </td>
    </form>
</tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="12">No activities found.</td>
</tr>
<?php endif; ?>
</table>
</div>

</body>
</html>