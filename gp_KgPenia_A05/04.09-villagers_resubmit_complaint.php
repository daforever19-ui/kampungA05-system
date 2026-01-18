<?php
session_start();

// ✅ Access control first (Must be before any HTML)
if (!isset($_SESSION['villager_id'])) {
    header('Location: 01-login.php');
    exit();
}

// ✅ Define villager_id
$villager_id = $_SESSION['villager_id'];

// ✅ Include DB connection
include 'dbconnect.php';

// ✅ Check if issue_id is sent via POST (Need it before we fetch)
// Using REQUEST so it works even after form submits to self
$issue_id = $_POST['issue_id'] ?? $_GET['issue_id'] ?? null;

if (!$issue_id) {
    header('Location: 04.05-villagers_view_complaint.php');
    exit();
}

// Fetch complaint details
$sql = "SELECT * FROM issue_reporting WHERE issue_id='$issue_id' AND villager_id='$villager_id'";
$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) == 0) {
    header('Location: 04.05-villagers_view_complaint.php');
    exit();
}
$row = mysqli_fetch_assoc($result);

// Initialize form values from DB
$issue_type = $row['issue_type'];
$description = $row['description'];
$location = $row['location'];
$existing_image = $row['image'];
$message = "";

// Handle resubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['resubmit_complaint'])) {
    $issue_type = $_POST['issue_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';
    $image_path = $existing_image;

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $file_type = $_FILES['image']['type'];
        if ($file_type == "image/png" || $file_type == "image/jpeg") {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $image_path = $target_dir . basename($_FILES["image"]["name"]);
            move_uploaded_file($_FILES["image"]["tmp_name"], $image_path);
        } else {
            $message = "❌ Invalid file type! Upload PNG or JPEG only.";
        }
    }

    if ($message == "") {
        $sql_update = "UPDATE issue_reporting 
                       SET issue_type='$issue_type', description='$description', location='$location', image='$image_path', current_status='submitted', reject_reason=NULL
                       WHERE issue_id='$issue_id' AND villager_id='$villager_id'";
        if (mysqli_query($conn, $sql_update)) {
            $message = "✅ Resubmitted successfully!";
            // Update local display values
            $existing_image = $image_path;
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
        }
    }
}

// ✅ Only include navbar now
include 'villagers_navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Resubmit Issue - Kampung Penia</title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
:root {
    --sapphire-deep: #0B1E3B;
    --sapphire-light: #1e3a8a;
    --champagne: #F3E5AB;
    --bronze: #cd7f32;
    --pearl: #f8f9fa;
    --text-dark: #1a1a1a;
    --white: #ffffff;
    --shadow-royal: 0 12px 35px rgba(11, 30, 59, 0.15);
    --radius-lg: 16px;
}

body {
    font-family: 'Lato', sans-serif;
    margin: 0;
    padding: 0;
    background: var(--pearl);
    color: var(--text-dark);
}

.dashboard-container {
    max-width: 700px;
    margin: 40px auto;
    padding: 20px;
}

/* Card Style Form - Matches Submit Page */
.form-card {
    background: linear-gradient(135deg, var(--sapphire-deep), var(--sapphire-light));
    padding: 40px 30px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-royal);
    color: var(--white);
}

.form-card h2 {
    font-family: 'Cinzel', serif;
    text-align: center;
    font-size: 2rem;
    color: var(--champagne);
    margin-bottom: 20px;
}

.form-card .message {
    text-align: center;
    font-weight: bold;
    margin-bottom: 20px;
    color: var(--champagne); /* Matching bronze/gold tone */
    background: rgba(255, 255, 255, 0.1);
    padding: 10px;
    border-radius: 8px;
}

.form-card label {
    display: block;
    margin-bottom: 6px;
    font-weight: bold;
    color: var(--champagne);
    margin-top: 15px;
}

.form-card input[type="text"],
.form-card select,
.form-card textarea,
.form-card input[type="file"] {
    width: 100%;
    padding: 12px 14px;
    margin-bottom: 10px;
    border-radius: 8px;
    border: none;
    font-size: 14px;
    box-sizing: border-box; /* Prevents input from overflowing */
}

.form-card textarea { resize: vertical; }

.form-card .existing-img {
    max-width: 150px;
    border-radius: 8px;
    border: 2px solid var(--bronze);
    margin: 10px 0;
    display: block;
}

.btn-row {
    margin-top: 25px;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.form-card input[type="submit"] {
    background: linear-gradient(135deg, var(--bronze), var(--champagne));
    color: var(--white);
    font-size: 16px;
    font-weight: bold;
    padding: 14px 25px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: 0.3s;
}

.form-card input[type="submit"]:hover {
    background: linear-gradient(135deg, var(--champagne), var(--bronze));
    transform: translateY(-2px);
}

.back-link {
    text-align: center;
    text-decoration: none;
    color: var(--champagne);
    font-weight: bold;
    font-size: 14px;
    transition: 0.3s;
}

.back-link:hover {
    color: var(--white);
    text-decoration: underline;
}

@media (max-width:700px){
    .form-card { padding: 30px 20px; }
    .form-card h2 { font-size: 1.5rem; }
}
</style>
</head>
<body>

<div class="dashboard-container">
    <div class="form-card">
        <h2>Resubmit Issue</h2>

        <?php if ($message != ""): ?>
            <p class="message"><?php echo $message; ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label>Problem Type:</label>
            <select name="issue_type" required>
                <?php
                $types = ["infrastructure","drainage","safety","environmental","facilities","utilities","social","health","emergency","others"];
                foreach($types as $type) {
                    $sel = ($issue_type == $type) ? "selected" : "";
                    echo "<option value='$type' $sel>".ucfirst($type)."</option>";
                }
                ?>
            </select>

            <label>Description:</label>
            <textarea name="description" rows="4" required><?php echo htmlspecialchars($description); ?></textarea>

            <label>Location:</label>
            <input type="text" name="location" value="<?php echo htmlspecialchars($location); ?>" required>

            <label>Upload New Image (Optional):</label>
            <input type="file" name="image">
            
            <?php if(!empty($existing_image) && file_exists($existing_image)): ?>
                <label style="font-size: 12px; opacity: 0.8;">Current Image:</label>
                <img src="<?php echo $existing_image; ?>" class="existing-img" alt="Existing Image">
            <?php endif; ?>

            <div class="btn-row">
                <input type="hidden" name="issue_id" value="<?php echo $issue_id; ?>">
                <input type="submit" name="resubmit_complaint" value="Update & Resubmit">
                <a href="04.05-villagers_view_complaint.php" class="back-link">← Cancel and Back</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>