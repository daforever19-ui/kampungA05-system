<?php
session_start();
include 'dbconnect.php';

// Security: only logged-in users can access
if (!isset($_SESSION['user_id'])) {
    header("Location: 01-login.php");
    exit();
}

$success_msg = "";
$error_msg = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addActivities'])) {
    $user_id = $_SESSION['user_id'];
    $activity_name = $_POST['activity_name'];
    $activity_details = $_POST['activity_details'];
    $activity_tentative = $_POST['activity_tentative'];
    $activity_datetime = $_POST['activity_datetime'];
    $registration_deadline = $_POST['registration_deadline'];
    $activity_venue = $_POST['activity_venue'];
    $activity_fee = $_POST['activity_fee'] ?? 0;
    $target_participants = $_POST['target_participants'];
    $participant_limit = $_POST['participant_limit'];
    $pic_name = $_POST['pic_name'];
    $pic_contact = $_POST['pic_contact'];

    // Activity photo as BLOB
    $activity_photo = null;
    if (!empty($_FILES['activity_photo']['tmp_name'])) {
        $activity_photo = file_get_contents($_FILES['activity_photo']['tmp_name']);
    }

    // SQL Insert
    $insert_sql = "INSERT INTO activity 
    (user_id, activity_name, activity_tentative, activity_details, activity_datetime, registration_deadline,
     activity_venue, activity_fee, target_participants, participants, pic_name, pic_contact, activity_photo, activity_status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'opened')";

    if ($stmt = mysqli_prepare($conn, $insert_sql)) {

        // Correct type string for 13 fields (BLOB handled separately)
        mysqli_stmt_bind_param(
            $stmt,
            "issssssdsisss",
            $user_id,
            $activity_name,
            $activity_tentative,
            $activity_details,
            $activity_datetime,
            $registration_deadline,
            $activity_venue,
            $activity_fee,
            $target_participants,
            $participant_limit,
            $pic_name,
            $pic_contact,
            $activity_photo // placeholder
        );

        // Send BLOB separately
        if (!empty($activity_photo)) {
            mysqli_stmt_send_long_data($stmt, 12, $activity_photo); // 0-indexed
        }

        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "✅ Activity Added Successfully!";
        } else {
            $error_msg = "❌ Error: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    } else {
        $error_msg = "❌ SQL Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add New Activity</title>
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
body { font-family:'Lato',sans-serif; background:var(--ivory); padding:40px 20px; }
.container {
    max-width:900px; margin:auto; background:#fff; padding:35px;
    border-radius:var(--radius); box-shadow:var(--shadow);
}
h2 {
    font-family:'Playfair Display',serif; color:var(--emerald-deep);
    font-size:2.4rem; margin-bottom:15px;
}
.form-section {
    background:#f9f9f9; padding:20px; border-radius:12px; margin-bottom:25px;
}
label { display:block; font-weight:700; margin-bottom:8px; font-size:16px; color:#333; }
input, textarea, select {
    width:100%; padding:12px; border-radius:10px; border:1px solid #ccc;
    margin-bottom:8px; font-size:15px;
}
textarea { resize: vertical; height:100px; }
input[type="submit"] {
    background:var(--emerald-deep); color:var(--gold-soft); font-weight:700;
    border:none; padding:15px; width:100%; border-radius:12px; font-size:18px; cursor:pointer;
}
.alert-success { background:#d4edda; color:#155724; padding:12px; border-radius:10px; margin-bottom:15px; }
.alert-error { background:#f8d7da; color:#721c24; padding:12px; border-radius:10px; margin-bottom:15px; }
a { display:inline-block; margin-top:20px; text-decoration:none; color:var(--emerald-deep); font-weight:bold; }
</style>
</head>
<body>

<?php include 'committee_navbar.php'; ?>

<div class="container">
<h2>➕ Add New Village Activity</h2>

<?php if ($success_msg) echo "<div class='alert-success'>$success_msg</div>"; ?>
<?php if ($error_msg) echo "<div class='alert-error'>$error_msg</div>"; ?>

<form method="POST" enctype="multipart/form-data">

    <div class="form-section">
        <label>Activity Name:</label>
        <input type="text" name="activity_name" required>

        <label>Activity Details:</label>
        <textarea name="activity_details"></textarea>

        <label>Tentative (Schedule/Agenda):</label>
        <textarea name="activity_tentative"></textarea>
    </div>

    <div class="form-section">
        <label>Activity Date & Time:</label>
        <input type="datetime-local" name="activity_datetime" required>

        <label>Venue:</label>
        <input type="text" name="activity_venue" required>

        <label>Activity Fee (RM):</label>
        <input type="number" step="0.01" name="activity_fee" value="0">

        <label>Target Participants:</label>
        <select name="target_participants">
            <option value="All Villagers">All Villagers</option>
            <option value="Youth">Youth</option>
            <option value="Senior Citizens">Senior Citizens</option>
        </select>

        <label>Registration Deadline:</label>
        <input type="datetime-local" name="registration_deadline">
    </div>

    <div class="form-section">
        <label>Limit Participants:</label>
        <input type="number" name="participant_limit" required>

        <label>PIC Name:</label>
        <input type="text" name="pic_name" required>

        <label>PIC Contact:</label>
        <input type="text" name="pic_contact" required>
    </div>

    <div class="form-section">
        <label>Activity Photo:</label>
        <input type="file" name="activity_photo" accept="image/*">
    </div>

    <input type="submit" name="addActivities" value="✅ SAVE ACTIVITY">
</form>

<a href="03.08-committee_manage_activities.php">← Back to Activity List</a>
</div>

</body>
</html>