<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

// Ensure committee is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// Get issue_id from GET
$issue_id = $_GET['issue_id'] ?? '';

$message = '';

if ($issue_id != '') {

    // Handle approve/reject
    if (isset($_POST['approve'])) {
        $sql_update = "UPDATE issue_reporting SET current_status='Approved', reject_reason=NULL WHERE issue_id='$issue_id'";
        mysqli_query($conn, $sql_update);
        $message = '<p class="message-success">Complaint Approved!</p>';
    }

    if (isset($_POST['reject'])) {
        $reject_reason = trim($_POST['reject_reason'] ?? '');
        if ($reject_reason == '') {
            $message = '<p class="message-error">Please enter a reason for rejection.</p>';
        } else {
            $sql_update = "UPDATE issue_reporting SET current_status='Rejected', reject_reason='" . mysqli_real_escape_string($conn, $reject_reason) . "' WHERE issue_id='$issue_id'";
            mysqli_query($conn, $sql_update);
            $message = '<p class="message-error">Complaint Rejected!</p>';
        }
    }

    // Fetch complaint details
    $sql = "SELECT * FROM issue_reporting WHERE issue_id='$issue_id'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $issue_type = $row['issue_type'];
        $location = $row['location'];
        $image = $row['image'];
        $description = $row['description'] ?? ''; // complaint description
        $existing_reason = $row['reject_reason'] ?? '';
        $villager_id = $row['villager_id'];

        // Fetch villager details
        $villager_name = "";
        $villager_phone = "";
        $villager_result = mysqli_query($conn, "SELECT villager_name, villager_phone FROM villagers WHERE villager_id='$villager_id'");
        if ($villager_result && mysqli_num_rows($villager_result) > 0) {
            $villager_row = mysqli_fetch_assoc($villager_result);
            $villager_name = $villager_row['villager_name'];
            $villager_phone = $villager_row['villager_phone'];
        }
    } else {
        echo 'Complaint not found.';
        exit();
    }

} else {
    echo 'No complaint selected.';
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Issue Details</title>
   <style>
:root {
    --emerald-dark: #0f3d32;
    --emerald: #1b5e4b;
    --emerald-soft: #e6f7f1;
    --emerald-border: #cfe3dc;
    --gold-soft: #e6d5b8;
    --white: #ffffff;
    --shadow: 0 10px 30px rgba(15,61,50,0.15);
    --radius: 14px;
}

body {
    font-family: 'Segoe UI', sans-serif;
    background-color: #f7f6f2; /* MATCHES SCREENSHOT */
    margin: 0;
    padding: 40px 20px;
}


h2 {
    text-align: center;
    color: var(--emerald-dark);
    margin-bottom: 30px;
}

/* Messages */
.message-success {
    color: var(--emerald);
    font-weight: 700;
    text-align: center;
    margin-bottom: 20px;
}

.message-error {
    color: #c0392b;
    font-weight: 700;
    text-align: center;
    margin-bottom: 20px;
}

/* Card */
.details-container {
    max-width: 650px;
    margin: auto;
    background: var(--white);
    padding: 30px 35px;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

.details-container p {
    margin-bottom: 15px;
    font-size: 15px;
    color: #333;
}

/* Image */
.clickable-image {
    cursor: pointer;
    border-radius: 12px;
    border: 1px solid var(--emerald-border);
    transition: 0.3s;
}

.clickable-image:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 20px rgba(0,0,0,0.25);
}

/* Lightbox */
.lightbox {
    position: fixed;
    display: none;
    inset: 0;
    background-color: rgba(0,0,0,0.85);
    z-index: 9999;
    text-align: center;
    padding-top: 60px;
}

.lightbox img {
    max-width: 90%;
    max-height: 80%;
    border-radius: 14px;
    box-shadow: 0 0 25px #000;
}

#close {
    position: absolute;
    top: 20px;
    right: 30px;
    color: #fff;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}

/* Buttons */
form {
    margin-top: 25px;
    text-align: center;
}

form input[type="submit"],
form input[type="button"] {
    background: linear-gradient(135deg, var(--emerald-dark), var(--emerald));
    color: var(--gold-soft);
    border: none;
    border-radius: 25px;
    padding: 10px 22px;
    cursor: pointer;
    font-weight: 700;
    font-size: 14px;
    margin: 6px;
    transition: 0.3s;
}

form input[type="submit"]:hover,
form input[type="button"]:hover {
    opacity: 0.9;
}

/* Reject box */
#rejectReasonDiv {
    margin-top: 18px;
    text-align: left;
}

#rejectReasonDiv label {
    font-weight: 700;
    color: var(--emerald-dark);
}

#rejectReasonDiv textarea {
    width: 100%;
    border-radius: 10px;
    border: 1px solid var(--emerald-border);
    padding: 10px;
    font-size: 14px;
    margin-top: 6px;
    resize: vertical;
}

#rejectReasonDiv input[type="submit"] {
    background: #c0392b;
    margin-top: 10px;
}

#rejectReasonDiv input[type="submit"]:hover {
    background: #a93226;
}

/* Back link */
a.back-link {
    display: inline-block;
    margin-top: 25px;
    text-decoration: none;
    color: var(--emerald);
    font-weight: 700;
    transition: 0.3s;
}

a.back-link:hover {
    color: var(--emerald-dark);
}
</style>

    <script>
    function toggleReason() {
        const reasonDiv = document.getElementById('rejectReasonDiv');
        reasonDiv.style.display = 'block';
    }
    </script>
</head>
<body>
    <h2>Issue Details</h2>

    <?php
    if ($message != '') {
        echo $message;
    }
    ?>

    <div class="details-container">
        <p><strong>Issue ID:</strong> <?php echo $issue_id; ?></p>
        <p><strong>Issue Type:</strong> <?php echo $issue_type; ?></p>
        <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($description)); ?></p>
        <p><strong>Location:</strong> <?php echo $location; ?></p>
        <p><strong>Submitted by:</strong> <?php echo htmlspecialchars($villager_name); ?> (<?php echo htmlspecialchars($villager_phone); ?>)</p>
        <p><strong>Image:</strong><br>
            <?php
            if (!empty($image) && file_exists($image)) {
                echo '<img src="' . $image . '" width="300" class="clickable-image">';
            } else {
                echo 'No Image';
            }
            ?>
        </p>

        <form method="POST">
            <input type="submit" name="approve" value="Approve">
            <input type="button" value="Reject" onclick="toggleReason()">

            <div id="rejectReasonDiv" style="display:none;">
                <label for="reject_reason">Reason for Rejection:</label><br>
                <textarea name="reject_reason" id="reject_reason" rows="4"><?php echo htmlspecialchars($existing_reason); ?></textarea><br>
                <input type="submit" name="reject" value="Submit Rejection">
            </div>
        </form>

        <a href="03.05-committee_approve_complaints.php" class="back-link">Back to Complaints List</a>
    </div>

    <!-- LIGHTBOX HTML -->
    <div id="lightbox" class="lightbox">
        <span id="close">&times;</span>
        <img id="lightbox-img" src="">
    </div>

    <script>
        const lightbox = document.getElementById('lightbox');
        const lightboxImg = document.getElementById('lightbox-img');
        const closeBtn = document.getElementById('close');

        document.querySelectorAll('.clickable-image').forEach(img=>{
            img.addEventListener('click', function(){
                lightbox.style.display='block';
                lightboxImg.src = this.src;
            });
        });

        closeBtn.addEventListener('click', ()=>{ lightbox.style.display='none'; });
        lightbox.addEventListener('click', e=>{ if(e.target!==lightboxImg) lightbox.style.display='none'; });
        document.addEventListener('keydown', e=>{ if(e.key==='Escape') lightbox.style.display='none'; });
    </script>
</body>
</html>