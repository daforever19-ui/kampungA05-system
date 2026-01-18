<?php
session_start();

// ✅ Check if villager is logged in BEFORE including navbar
if (!isset($_SESSION['villager_id'])) {
    header('Location: 01-login.php');
    exit();
}

include 'dbconnect.php';
include 'villagers_navbar.php';
// Fetch villager name
$villager_id = $_SESSION['villager_id'];
$villager_name = $_SESSION['villager_name'] ?? 'Elite Resident';

$message = "";

// Initialize variables to retain form values
$issue_type = "";
$description = "";
$location = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_complaint'])) {
    $issue_type = $_POST['issue_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';

    // Handle image upload
    $image_path = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $file_type = $_FILES['image']['type'];
        if ($file_type == "image/png" || $file_type == "image/jpeg") {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $image_path = $target_dir . basename($_FILES["image"]["name"]);
            move_uploaded_file($_FILES["image"]["tmp_name"], $image_path);

            $sql = "INSERT INTO issue_reporting (villager_id, issue_type, description, location, image)
                    VALUES ('$villager_id', '$issue_type', '$description', '$location', '$image_path')";
            if (mysqli_query($conn, $sql)) {
                $message = "✅ Complaint submitted successfully!";
                $issue_type = $description = $location = "";
            } else {
                $message = "❌ Error: " . mysqli_error($conn);
            }
        } else {
            $message = "⚠️ Invalid file type! Please upload PNG or JPEG.";
        }
    } else {
        $message = "⚠️ Please upload an image (PNG or JPEG).";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Submit Issue - Kampung Penia</title>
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

/* Card Style Form */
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
    color: #28a745;
}

.form-card label {
    display: block;
    margin-bottom: 6px;
    font-weight: bold;
    color: var(--champagne);
}

.form-card input[type="text"],
.form-card select,
.form-card textarea,
.form-card input[type="file"] {
    width: 100%;
    padding: 12px 14px;
    margin-bottom: 20px;
    border-radius: 8px;
    border: none;
    font-size: 14px;
}

.form-card textarea { resize: vertical; }

.form-card input[type="submit"] {
    background: linear-gradient(135deg, var(--bronze), var(--champagne));
    color: var(--white);
    font-size: 16px;
    font-weight: bold;
    padding: 12px 25px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: 0.3s;
}

.form-card input[type="submit"]:hover {
    background: linear-gradient(135deg, var(--champagne), var(--bronze));
    transform: scale(1.05);
}

.info {
    margin-bottom: 25px;
    font-style: italic;
    color: var(--champagne);
    text-align: center;
}

@media (max-width:700px){
    .form-card { padding: 30px 20px; }
    .form-card h2 { font-size: 1.5rem; }
    .form-card input[type="submit"] { font-size: 14px; padding: 10px 20px; }
}
</style>
</head>
<body>
<div class="dashboard-container">
    <div class="form-card">
        <h2>Submit an Issue</h2>

        <?php if ($message != ""): ?>
            <p class="message"><?php echo $message; ?></p>
        <?php endif; ?>

        <div class="info">
            <p>Villager ID: <?php echo $villager_id; ?></p>
            <p>Villager Name: <?php echo htmlspecialchars($villager_name); ?></p>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <label>Issue Type:</label>
            <select name="issue_type" required>
                <option value="">--Select--</option>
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

            <label>Upload Image (PNG or JPEG):</label>
            <input type="file" name="image" required>

            <input type="submit" name="submit_complaint" value="Submit Complaint">
        </form>
    </div>
</div>
</body>
</html>
