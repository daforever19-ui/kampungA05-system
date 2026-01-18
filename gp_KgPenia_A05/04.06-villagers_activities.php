<?php
session_start();
include 'dbconnect.php';

$user_id = $_SESSION['villager_id'] ?? null;
$userName = $_SESSION['villager_name'] ?? "Elite Resident";

/* =======================
   HANDLE REGISTRATION
======================= */
if (isset($_GET['activity_id']) && $user_id) {
    $activity_id = $_GET['activity_id'];

    $check_sql = "SELECT 1 FROM participant 
                  WHERE villager_id='$user_id'
                  AND activity_id='$activity_id'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) == 0) {
        mysqli_query($conn, "
            INSERT INTO participant (villager_id, activity_id, join_date)
            VALUES ('$user_id', '$activity_id', NOW())
        ");
    }

    header("Location: 04.06-villagers_activities.php");
    exit();
}

/* =======================
   FETCH ONLY OPEN REGISTRATION ACTIVITIES
======================= */
$activities_sql = "
SELECT 
    a.*,
    p.villager_id AS is_registered
FROM activity a
LEFT JOIN participant p 
    ON a.activity_id = p.activity_id 
    AND p.villager_id = '$user_id'
WHERE a.activity_status = 'opened'
  AND (a.registration_deadline IS NULL OR a.registration_deadline >= NOW())
ORDER BY a.activity_datetime ASC
";
$activities_result = mysqli_query($conn, $activities_sql);

/* =======================
   INCLUDE NAVBAR
======================= */
include 'villagers_navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Activities</title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
body { font-family:'Lato',sans-serif; background:#f8f9fa; margin:0; }
.container { max-width:1000px; margin:50px auto; }
h2 { text-align:center; font-family:'Cinzel',serif; color:#0B1E3B; margin-bottom:40px; }

.card {
    background:linear-gradient(135deg,#1e3a8a,#0B1E3B);
    color:#fff;
    border-radius:16px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 8px 25px rgba(11,30,59,.15);
}

.card h3 { font-family:'Cinzel',serif; color:#F3E5AB; }

.card img {
    max-width:60%;
    margin:15px auto;
    display:block;
    border-radius:12px;
}

.info-row {
    background:rgba(255,255,255,.1);
    padding:6px 10px;
    border-radius:8px;
    margin:6px 0;
    display:flex;
}
.info-row .label { width:160px; font-weight:700; color:#F3E5AB; }
.info-row .value { flex:1; white-space: pre-line; }

.register-btn {
    display:inline-block;
    padding:10px 22px;
    border-radius:12px;
    font-weight:700;
    margin-top:15px;
    text-decoration:none;
}

.register-btn.enabled { background:#27ae60; color:#fff; }
.register-btn.disabled { background:#7f8c8d; color:#eee; cursor:not-allowed; }
.register-btn.registered { background:#3498db; color:#fff; cursor:default; }

.empty-text {
    text-align:center;
    font-weight:700;
    color:#0B1E3B;
}
</style>
</head>

<body>

<div class="container">
<h2>All Activities</h2>

<?php if(mysqli_num_rows($activities_result) > 0): ?>
<?php while($row = mysqli_fetch_assoc($activities_result)): ?>
<div class="card">

    <h3><?= htmlspecialchars($row['activity_name']) ?></h3>

    <?php if(!empty($row['activity_photo'])): ?>
        <img src="data:image/jpeg;base64,<?= base64_encode($row['activity_photo']) ?>">
    <?php endif; ?>

    <div class="info-row"><span class="label">📅 Date:</span><span class="value"><?= date("d M Y h:i A", strtotime($row['activity_datetime'])) ?></span></div>
    <div class="info-row"><span class="label">📍 Venue:</span><span class="value"><?= htmlspecialchars($row['activity_venue']) ?></span></div>
    <div class="info-row"><span class="label">📝 Details:</span><span class="value"><?= htmlspecialchars($row['activity_details']) ?></span></div>
    
    <!-- UPDATED TENTATIVE -->
    <div class="info-row"><span class="label">🗓 Tentative:</span><span class="value"><?= htmlspecialchars($row['activity_tentative']) ?></span></div>

    <div class="info-row"><span class="label">💰 Fee (RM):</span><span class="value"><?= number_format($row['activity_fee'],2) ?></span></div>
    <div class="info-row"><span class="label">🎯 Target Participants:</span><span class="value"><?= htmlspecialchars($row['target_participants']) ?></span></div>
    <div class="info-row"><span class="label">📅 Deadline:</span><span class="value"><?= $row['registration_deadline'] ? date("d M Y", strtotime($row['registration_deadline'])) : "No deadline" ?></span></div>
    <div class="info-row"><span class="label">👤 PIC Name:</span><span class="value"><?= htmlspecialchars($row['pic_name']) ?></span></div>
    <div class="info-row"><span class="label">📞 PIC Contact:</span><span class="value"><?= htmlspecialchars($row['pic_contact']) ?></span></div>

    <!-- BUTTON LOGIC -->
    <?php if ($row['is_registered']): ?>
        <span class="register-btn registered">✔ Registered</span>
    <?php else: ?>
        <a href="?activity_id=<?= $row['activity_id'] ?>" class="register-btn enabled">Register</a>
    <?php endif; ?>

</div>
<?php endwhile; ?>
<?php else: ?>
    <div class="empty-text">No activities available.</div>
<?php endif; ?>

</div>

</body>
</html>
