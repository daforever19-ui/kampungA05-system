<?php
session_start();
include 'dbconnect.php';

$user_id = $_SESSION['villager_id'] ?? null;
$session_name = $_SESSION['villager_name'] ?? null;
$userName = "Elite Resident";

/* ===============================
   HANDLE REGISTRATION CLICK
================================ */
if (isset($_GET['activity_id']) && $user_id) {
    $activity_id = $_GET['activity_id'];

    // Prevent duplicate registration
    $check_sql = "SELECT 1 FROM participant 
                  WHERE villager_id='$user_id' 
                  AND activity_id='$activity_id'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) == 0) {
        $insert_sql = "INSERT INTO participant (villager_id, activity_id, join_date)
                       VALUES ('$user_id', '$activity_id', NOW())";
        mysqli_query($conn, $insert_sql);
    }

    // Redirect to activities page
    header("Location: 04.06-villagers_activities.php");
    exit();
}

/* ===============================
   FETCH UPCOMING ACTIVITIES
================================ */
$activities_sql = "SELECT * FROM activity
                   WHERE activity_status='opened'
                   AND (registration_deadline IS NULL 
                        OR registration_deadline >= NOW())
                   ORDER BY activity_datetime ASC";
$activities_result = mysqli_query($conn, $activities_sql);

/* ===============================
   FETCH ANNOUNCEMENTS
================================ */
$announcements_sql = "SELECT * FROM notification
                      WHERE status='enable'
                      ORDER BY created_at DESC
                      LIMIT 10";
$announcement_result = mysqli_query($conn, $announcements_sql);

/* ===============================
   FETCH ISSUE NOTIFICATIONS
================================ */
$issue_notif_sql = "SELECT * FROM issue_notification
                    WHERE villager_id='$user_id'
                    AND status='enable'
                    ORDER BY created_at DESC
                    LIMIT 10";
$issue_notif_result = mysqli_query($conn, $issue_notif_sql);

/* ===============================
   SET USER NAME
================================ */
if ($session_name) {
    $userName = $session_name;
} elseif ($user_id) {
    $v_query = mysqli_query($conn, "SELECT villager_name FROM villagers WHERE villager_id='$user_id'");
    if ($v_data = mysqli_fetch_assoc($v_query)) {
        $userName = $v_data['villager_name'];
    }
}

/* ===============================
   INCLUDE NAVBAR AFTER LOGIC
================================ */
include 'villagers_navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Welcome to Kampung Penia</title>

<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Playfair+Display&family=Lato&display=swap" rel="stylesheet">

<style>
:root {
    --sapphire-deep:#0B1E3B;
    --champagne:#F3E5AB;
    --bronze:#cd7f32;
    --white:#fff;
}

body {
    font-family:'Lato',sans-serif;
    background:#f8f9fa;
    margin:0;
}

/* Dashboard */
.dashboard-container {
    max-width:1100px;
    margin:40px auto;
    padding:20px;
}

/* Welcome */
.welcome-banner {
    background:linear-gradient(135deg,var(--sapphire-deep),#2A4365);
    padding:40px;
    border-radius:16px;
    color:#fff;
    text-align:center;
    margin-bottom:50px;
}
.welcome-banner h1 {
    font-family:'Cinzel',serif;
    color:var(--champagne);
}

/* Titles */
h2 {
    text-align:center;
    font-family:'Playfair Display',serif;
    margin-bottom:30px;
}

/* Carousel */
.carousel {
    position:relative;
    overflow:hidden;
}
.carousel-track {
    display:flex;
    gap:30px;
    overflow-x:auto;
    scroll-behavior:smooth;
}
.carousel-track::-webkit-scrollbar { display:none; }

.activity-card {
    min-width:420px;
    height:280px;
    border-radius:16px;
    overflow:hidden;
    position:relative;
    box-shadow:0 15px 30px rgba(0,0,0,.3);
}
.activity-card img {
    width:100%;
    height:100%;
    object-fit:cover;
}
.activity-overlay {
    position:absolute;
    inset:0;
    background:linear-gradient(to top,rgba(11,30,59,.95),rgba(11,30,59,.4));
}
.activity-content {
    position:absolute;
    bottom:25px;
    left:25px;
    right:25px;
    color:#fff;
}
.activity-content h3 {
    font-family:'Cinzel',serif;
    color:var(--champagne);
}

.register-btn {
    display:inline-block;
    margin-top:10px;
    padding:10px 22px;
    background:linear-gradient(135deg,var(--bronze),var(--champagne));
    color:#000;
    font-weight:bold;
    border-radius:10px;
    text-decoration:none;
}

/* Carousel buttons */
.carousel-btn {
    position:absolute;
    top:45%;
    width:45px;
    height:45px;
    border-radius:50%;
    border:none;
    background:#fff;
    cursor:pointer;
}
.prev { left:-10px; }
.next { right:-10px; }

/* Announcements & Notifications */
.announcements, .issue-notifications {
    max-width:900px;
    margin:auto;
    margin-bottom:40px;
}
.announcement, .issue-notification {
    background:var(--sapphire-deep);
    color:#fff;
    padding:25px;
    border-left:8px solid var(--bronze);
    margin-bottom:20px;
    border-radius:8px;
}
.issue-notification {
    border-left-color:#F39C12; /* Different color for issue notifications */
}
</style>
</head>

<body>

<div class="dashboard-container">

    <div class="welcome-banner">
        <h1>Welcome back, <?= htmlspecialchars($userName) ?></h1>
        <p>Your portal to Kampung Penia</p>
    </div>

    <!-- Activities Carousel (upper section) -->
    <h2>Upcoming Activities</h2>
    <div class="carousel">
        <button class="carousel-btn prev">&#8249;</button>
        <div class="carousel-track">
            <?php if (mysqli_num_rows($activities_result) > 0): 
                while ($row = mysqli_fetch_assoc($activities_result)):
                    $src = !empty($row['activity_photo'])
                        ? 'data:image/jpeg;base64,'.base64_encode($row['activity_photo'])
                        : 'https://images.unsplash.com/photo-1506784365847-bbad939e9335';
            ?>
            <div class="activity-card">
                <img src="<?= $src ?>">
                <div class="activity-overlay"></div>
                <div class="activity-content">
                    <h3><?= htmlspecialchars($row['activity_name']) ?></h3>
                    <p>📅 <?= date("d M Y h:i A", strtotime($row['activity_datetime'])) ?></p>
                    <p>📍 <?= htmlspecialchars($row['activity_venue']) ?></p>
                    <a class="register-btn" href="?activity_id=<?= $row['activity_id'] ?>">Register →</a>
                </div>
            </div>
            <?php endwhile; else: ?>
                <p style="color:#999;">No activities available</p>
            <?php endif; ?>
        </div>
        <button class="carousel-btn next">&#8250;</button>
    </div>

    <!-- Issue Notifications (below activities) -->
    <h2>Issues Updates</h2>
    <div class="issue-notifications">
        <?php if(mysqli_num_rows($issue_notif_result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($issue_notif_result)): ?>
                <div class="issue-notification">
                    <h4><?= htmlspecialchars($row['notification_title']) ?></h4>
                    <p><?= htmlspecialchars($row['notification_description']) ?></p>
                    <small><?= date('d M Y H:i', strtotime($row['created_at'])) ?></small>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color:#555;">No new updates from the committee.</p>
        <?php endif; ?>
    </div>

    <!-- Official Announcements -->
    <h2>Official Notices</h2>
    <div class="announcements">
        <?php while ($row = mysqli_fetch_assoc($announcement_result)): ?>
            <div class="announcement">
                <h4><?= htmlspecialchars($row['notification_title']) ?></h4>
                <p><?= htmlspecialchars($row['notification_description']) ?></p>
            </div>
        <?php endwhile; ?>
    </div>

</div>

<script>
const track = document.querySelector('.carousel-track');
document.querySelector('.prev').onclick = () => track.scrollBy({ left:-450, behavior:'smooth' });
document.querySelector('.next').onclick = () => track.scrollBy({ left:450, behavior:'smooth' });
</script>

</body>
</html>