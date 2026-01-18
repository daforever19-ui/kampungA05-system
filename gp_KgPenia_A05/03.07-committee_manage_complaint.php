<?php
session_start();
include 'dbconnect.php';

// ✅ ACCESS CONTROL
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// ✅ INCLUDE NAVBAR
include 'committee_navbar.php';

$message = '';

/* =====================
   HANDLE UPDATES
===================== */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $issue_id = $_POST['issue_id'] ?? '';

    // Get villager ID for this issue
    $v_result = mysqli_query($conn, "SELECT villager_id FROM issue_reporting WHERE issue_id='$issue_id'");
    $v_row = mysqli_fetch_assoc($v_result);
    $villager_id = $v_row['villager_id'] ?? 0;

    // ===== Update Status =====
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['current_status'];
        mysqli_query($conn, "UPDATE issue_reporting SET current_status='$new_status' WHERE issue_id='$issue_id'");
        $message = "Status updated successfully!";

        // Insert notification safely
        $title = "Your complaint #$issue_id status updated";
        $desc = "The status of your complaint has been updated to '".ucwords(str_replace('_',' ',$new_status))."'.";

        $title_safe = mysqli_real_escape_string($conn, $title);
        $desc_safe = mysqli_real_escape_string($conn, $desc);

        mysqli_query($conn, "INSERT INTO issue_notification (villager_id, notification_title, notification_description) 
                             VALUES ('$villager_id','$title_safe','$desc_safe')");
    }

    // ===== Update Progress Notes =====
    if (isset($_POST['update_progress'])) {
        $progress = mysqli_real_escape_string($conn, $_POST['progress_notes']);
        mysqli_query($conn, "UPDATE issue_reporting SET progress_notes='$progress' WHERE issue_id='$issue_id'");
        $message = "Progress updated successfully!";

        $title = "Your complaint #$issue_id progress updated";
        $desc = "The committee has updated the progress of your complaint.";

        $title_safe = mysqli_real_escape_string($conn, $title);
        $desc_safe = mysqli_real_escape_string($conn, $desc);

        mysqli_query($conn, "INSERT INTO issue_notification (villager_id, notification_title, notification_description) 
                             VALUES ('$villager_id','$title_safe','$desc_safe')");
    }

    // ===== Update Expected Reply Date =====
    if (isset($_POST['update_expected'])) {
        $expected_date = mysqli_real_escape_string($conn, $_POST['expected_date']);
        mysqli_query($conn, "UPDATE issue_reporting SET expected_reply_date='$expected_date' WHERE issue_id='$issue_id'");
        $message = "Expected reply date updated!";

        $title = "Your complaint #$issue_id expected reply date set";
        $desc = "The expected reply date for your complaint is ".date('d M Y', strtotime($expected_date)).".";

        $title_safe = mysqli_real_escape_string($conn, $title);
        $desc_safe = mysqli_real_escape_string($conn, $desc);

        mysqli_query($conn, "INSERT INTO issue_notification (villager_id, notification_title, notification_description) 
                             VALUES ('$villager_id','$title_safe','$desc_safe')");
    }
}

/* =====================
   FILTER
===================== */
$filter_status = $_POST['filter_status'] ?? '';
$where_sql = $filter_status ? "WHERE current_status='$filter_status'" : '';

$sql = "SELECT issue_id, issue_date, issue_type, current_status, progress_notes, expected_reply_date
        FROM issue_reporting
        $where_sql
        ORDER BY 
            CASE WHEN current_status='in_progress' THEN 0 ELSE 1 END,
            issue_id DESC";
$result = mysqli_query($conn, $sql);

// Status colors for badges
$status_colors = [
    'in_progress' => '#c5a059',
    'approved'    => '#1b4d3e',
    'resolved'    => '#0f3d32',
    'rejected'    => '#8b2c2c'
];
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Issues</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato&display=swap" rel="stylesheet">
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
body { font-family:'Lato',sans-serif; background:var(--ivory); margin:0; padding:40px 20px; }
h2 { text-align:center; font-family:'Playfair Display',serif; font-size:2.6rem; color:var(--emerald-deep); margin-bottom:30px; }
.message { text-align:center; background:rgba(197,160,89,.15); color:var(--emerald-deep); padding:12px; border-radius:30px; max-width:500px; margin:0 auto 25px; font-weight:700; }
.table-container { max-width:1200px; margin:auto; background:#fff; padding:35px; border-radius:var(--radius); box-shadow:var(--shadow); border:1px solid rgba(0,0,0,.05); }
.filter-form { text-align:center; margin-bottom:25px; }
.filter-form label { font-weight:700; color:var(--emerald-deep); margin-right:8px; }
.filter-form select, .filter-form input { padding:10px 18px; border-radius:30px; border:1px solid var(--gold-soft); font-weight:700; }
.filter-form input { background:var(--emerald-deep); color:var(--gold-soft); border:none; cursor:pointer; transition:.3s; }
.filter-form input:hover { background:var(--emerald-light); }
table { width:100%; border-collapse:separate; border-spacing:0; margin-top:15px; }
th { background:linear-gradient(90deg,var(--emerald-deep),var(--emerald-light)); color:var(--gold-soft); padding:14px; text-transform:uppercase; letter-spacing:1px; font-size:13px; }
td { padding:14px; border-bottom:1px solid #eee; text-align:center; vertical-align:top; }
tr:hover { background:#fafafa; }
.status-label { padding:6px 16px; border-radius:30px; font-weight:700; color:#fff; font-size:13px; }
select, textarea, input[type="date"] { width:100%; padding:6px 10px; border-radius:10px; border:1px solid var(--gold-soft); font-family:'Lato'; }
textarea { resize:vertical; }
input[type="submit"] { margin-top:6px; padding:6px 12px; border-radius:30px; border:none; background:var(--emerald-deep); color:var(--gold-soft); font-weight:700; cursor:pointer; transition:.3s; }
input[type="submit"]:hover { background:var(--emerald-light); transform:translateY(-2px); }
.progress-box { padding:12px; border-radius:12px; font-size:13px; text-align:left; box-shadow:inset 0 0 6px rgba(0,0,0,.08); }
@media(max-width:768px){ th,td { font-size:13px; } }
</style>
</head>

<body>
<h2>Manage Community Issues</h2>

<?php if ($message) echo "<div class='message'>$message</div>"; ?>

<div class="table-container">

<form method="POST" class="filter-form">
    <label>Filter Status:</label>
    <select name="filter_status">
        <option value="">All</option>
        <?php foreach ($status_colors as $k=>$v): ?>
            <option value="<?= $k ?>" <?= ($filter_status==$k)?'selected':'' ?>>
                <?= ucfirst(str_replace('_',' ',$k)) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input type="submit" value="Apply">
</form>

<?php if (mysqli_num_rows($result) > 0): ?>
<table>
<tr>
    <th>ID</th>
    <th>Date</th>
    <th>Type</th>
    <th>Status</th>
    <th>Expected Reply Date</th>
    <th>Progress</th>
    <th>Action</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)):
    $color = $status_colors[$row['current_status']] ?? '#777';
?>
<tr>
<td><?= $row['issue_id'] ?></td>
<td><?= $row['issue_date'] ?></td>
<td><?= htmlspecialchars($row['issue_type']) ?></td>
<td>
    <span class="status-label" style="background:<?= $color ?>">
        <?= ucfirst(str_replace('_',' ',$row['current_status'])) ?>
    </span>
</td>

<td>
<form method="POST" style="display:flex; flex-direction:column; gap:4px;">
    <input type="hidden" name="issue_id" value="<?= $row['issue_id'] ?>">
    <input type="date" name="expected_date" value="<?= htmlspecialchars($row['expected_reply_date'] ?? date('Y-m-d')) ?>">
    <input type="submit" name="update_expected" value="Save">
    <span style="font-size:12px; color:#555;">
        <?= !empty($row['expected_reply_date']) ? date('d M Y', strtotime($row['expected_reply_date'])) : '-' ?>
    </span>
</form>
</td>

<td>
<?php if($row['current_status']=='in_progress'): ?>
<form method="POST">
    <input type="hidden" name="issue_id" value="<?= $row['issue_id'] ?>">
    <textarea name="progress_notes" rows="3"><?= htmlspecialchars($row['progress_notes']) ?></textarea>
    <input type="submit" name="update_progress" value="Save">
</form>
<?php else: ?>
<div class="progress-box" style="background:<?= $color ?>22;">
    <?= $row['progress_notes'] ?: '-' ?>
</div>
<?php endif; ?>
</td>

<td>
<form method="POST">
    <input type="hidden" name="issue_id" value="<?= $row['issue_id'] ?>">
    <select name="current_status">
        <?php foreach($status_colors as $k=>$v): ?>
            <option value="<?= $k ?>" <?= ($row['current_status']==$k)?'selected':'' ?>>
                <?= ucfirst(str_replace('_',' ',$k)) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input type="submit" name="update_status" value="Update">
</form>
</td>
</tr>
<?php endwhile; ?>
</table>

<?php else: ?>
<p style="text-align:center;font-weight:700;color:var(--emerald-deep);">
    No issues found.
</p>
<?php endif; ?>

</div>
</body>
</html>