<?php
session_start();
include 'dbconnect.php';
include 'villagers_navbar.php';

$user_id = $_SESSION['villager_id'] ?? null;
$userName = $_SESSION['villager_name'] ?? "Elite Resident";

/* =========================
   WITHDRAW REQUEST HANDLER
   ========================= */
$successMsg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['participation_id'])) {

    $participation_id = $_POST['participation_id'];
    $withdraw_reason = $_POST['withdraw_reason'] ?? "";

    // Get activity datetime
    $check = mysqli_query($conn, "
        SELECT a.activity_id, a.activity_datetime
        FROM participant p
        JOIN activity a ON p.activity_id = a.activity_id
        WHERE p.participation_id = '$participation_id'
        AND p.villager_id = '$user_id'
    ");

    if ($row = mysqli_fetch_assoc($check)) {

        $activityDate = strtotime($row['activity_datetime']);
        $now = time();
        $sevenDaysBefore = $activityDate - (7 * 24 * 60 * 60);

        // Backend protection
        if ($now > $sevenDaysBefore) {
            $successMsg = "❌ Withdrawal not allowed within 7 days of activity.";
        } else {

            // Optional file upload
            $fileName = NULL;
            if (!empty($_FILES['withdraw_file']['name'])) {
                $uploadDir = "uploads/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = time() . "_" . $_FILES['withdraw_file']['name'];
                move_uploaded_file($_FILES['withdraw_file']['tmp_name'], $uploadDir . $fileName);
            }

            mysqli_query($conn, "
                INSERT INTO withdraw 
                (villager_id, activity_id, participation_id, withdraw_reason, withdraw_status, withdraw_file)
                VALUES 
                ('$user_id', '{$row['activity_id']}', '$participation_id', '$withdraw_reason', 'pending', '$fileName')
            ");

            $successMsg = "✅ Withdrawal request submitted for committee approval.";
        }
    }
}

/* =========================
   FETCH REGISTERED ACTIVITIES
   ========================= */
$registered_sql = "
SELECT a.*, p.participation_id
FROM participant p
JOIN activity a ON p.activity_id = a.activity_id
WHERE p.villager_id = '$user_id'
ORDER BY a.activity_datetime ASC
";
$registered_result = mysqli_query($conn, $registered_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Registered Activities</title>

<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
body {
    font-family: 'Lato', sans-serif;
    background: #f8f9fa;
    margin: 0;
}
.container {
    max-width: 1000px;
    margin: 50px auto;
}
h2 {
    text-align: center;
    margin-bottom: 40px;
    color: #0B1E3B;
}
.card {
    background: linear-gradient(135deg, #1e3a8a, #0B1E3B);
    color: #fff;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 12px 35px rgba(11, 30, 59, 0.15);
}
.card h3 {
    font-family: 'Cinzel', serif;
    color: #F3E5AB;
}
.card p {
    margin: 6px 0;
}
.activity-img {
    width: 100%;
    max-width: 320px;
    border-radius: 12px;
    margin-bottom: 15px;
}
.btn {
    display: inline-block;
    padding: 12px 25px;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    margin-top: 15px;
    margin-right: 10px;
}
.btn-feedback {
    background: #27ae60;
    color: #fff;
}
.btn-withdraw {
    background: #cd7f32;
    color: #fff;
}
.btn-disabled {
    background: #7f8c8d;
    color: #eee;
    cursor: not-allowed;
}
.empty-text {
    text-align: center;
    padding: 50px;
    color: #999;
}
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    z-index: 999;
}
.modal-content {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    max-width: 500px;
    margin: 100px auto;
    position: relative;
}
.modal-content textarea,
.modal-content input {
    width: 100%;
    padding: 12px;
    margin-top: 12px;
}
.modal-content button {
    margin-top: 15px;
    padding: 12px 25px;
    background: #1e3a8a;
    color: #fff;
    border: none;
    border-radius: 10px;
}
.close-btn {
    position: absolute;
    top: 15px;
    right: 20px;
    cursor: pointer;
    font-size: 1.5rem;
}
</style>
</head>

<body>

<div class="container">
<h2>My Registered Activities</h2>

<?php if ($successMsg): ?>
<div style="background:#eaf7ea;color:#155724;padding:15px;border-radius:10px;margin-bottom:30px;text-align:center;">
<?= $successMsg ?>
</div>
<?php endif; ?>

<?php if(mysqli_num_rows($registered_result) > 0): ?>
<?php while($row = mysqli_fetch_assoc($registered_result)): ?>

<?php
$activityDate = strtotime($row['activity_datetime']);
$now = time();
$sevenDaysBefore = $activityDate - (7 * 24 * 60 * 60);
?>

<div class="card">

<?php if(!empty($row['activity_image'])): ?>
<img src="uploads/<?= htmlspecialchars($row['activity_image']) ?>" class="activity-img">
<?php endif; ?>

<h3><?= htmlspecialchars($row['activity_name']) ?></h3>
<p><strong>Details:</strong> <?= nl2br(htmlspecialchars($row['activity_details'])) ?></p>
<p><strong>Date:</strong> <?= date("l, d F Y h:i A", $activityDate) ?></p>
<p><strong>Venue:</strong> <?= htmlspecialchars($row['activity_venue']) ?></p>

<?php if ($activityDate < $now): ?>

<a href="04.10-villagers_feedback.php?activity_id=<?= $row['activity_id'] ?>" class="btn btn-feedback">
Give Feedback
</a>

<?php elseif ($now <= $sevenDaysBefore): ?>

<a href="javascript:void(0);" class="btn btn-withdraw"
onclick="openWithdrawModal('<?= $row['participation_id'] ?>','<?= htmlspecialchars($row['activity_name']) ?>')">
Withdraw
</a>
<span class="btn btn-disabled">Feedback Locked</span>

<?php else: ?>

<span class="btn btn-disabled">Withdrawal Locked (≤ 7 days)</span>
<span class="btn btn-disabled">Feedback Locked</span>

<?php endif; ?>

</div>

<?php endwhile; ?>
<?php else: ?>
<div class="empty-text">You have not registered for any activities.</div>
<?php endif; ?>

</div>

<!-- Withdraw Modal -->
<div id="withdrawModal" class="modal">
<div class="modal-content">
<span class="close-btn" onclick="closeModal()">&times;</span>
<h3 id="modalTitle"></h3>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="participation_id" id="modalParticipationId">
<textarea name="withdraw_reason" rows="4" placeholder="Reason (optional)"></textarea>
<input type="file" name="withdraw_file">
<button type="submit">Submit Withdrawal</button>
</form>
</div>
</div>

<script>
function openWithdrawModal(id, name){
document.getElementById('modalParticipationId').value = id;
document.getElementById('modalTitle').textContent = 'Withdraw from "' + name + '"';
document.getElementById('withdrawModal').style.display = 'block';
}
function closeModal(){
document.getElementById('withdrawModal').style.display = 'none';
}
</script>

</body>
</html>