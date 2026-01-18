<?php
session_start();
include 'dbconnect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

include 'committee_navbar.php';

// Fetch complaints
$sql = "SELECT issue_id, issue_date, issue_type, current_status, progress_notes, image
        FROM issue_reporting 
        ORDER BY 
            CASE WHEN current_status='in_progress' THEN 0 ELSE 1 END, 
            issue_id DESC";
$result = mysqli_query($conn, $sql);

// Status colors
$status_colors = [
    'pending' => '#777777',
    'approved' => '#1b4d3e',
    'resolved' => '#0f3d32',
    'rejected' => '#8b2c2c',
    'in_progress' => '#c5a059'
];
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Committee Approve Issues</title>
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
    font-size:2.6rem;
    color:var(--emerald-deep);
    margin-bottom:30px;
}

.table-container {
    max-width:1100px;
    margin:auto;
    background:#fff;
    padding:35px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    border:1px solid rgba(0,0,0,.05);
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
    padding:14px;
    text-transform:uppercase;
    letter-spacing:1px;
    font-size:13px;
}

td {
    padding:14px;
    border-bottom:1px solid #eee;
    text-align:center;
    vertical-align:top;
}

tr:hover { background:#fafafa; }

/* STATUS BADGE */
.status-label {
    padding:6px 16px;
    border-radius:30px;
    font-weight:700;
    color:#fff;
    font-size:13px;
    display:inline-block;
}

/* PROGRESS BOX */
.progress-box {
    padding:12px;
    border-radius:12px;
    font-size:13px;
    text-align:left;
    box-shadow:inset 0 0 6px rgba(0,0,0,.08);
}

/* BUTTON */
td form input[type="submit"] {
    background:var(--emerald-deep);
    color:var(--gold-soft);
    border:none;
    border-radius:30px;
    padding:6px 14px;
    font-weight:700;
    cursor:pointer;
    transition:.3s;
}
td form input[type="submit"]:hover {
    background:var(--emerald-light);
    transform:translateY(-2px);
}

/* IMAGE */
.clickable-image {
    width:90px;
    border-radius:12px;
    border:1px solid #cfe3dc;
    cursor:pointer;
    transition:.3s;
}
.clickable-image:hover {
    transform:scale(1.05);
    box-shadow:0 8px 18px rgba(0,0,0,0.25);
}

/* LIGHTBOX */
.lightbox {
    position:fixed;
    display:none;
    inset:0;
    background:rgba(0,0,0,0.85);
    z-index:9999;
    text-align:center;
    padding-top:60px;
}
.lightbox img {
    max-width:90%;
    max-height:80%;
    border-radius:12px;
}
#close {
    position:absolute;
    top:20px;
    right:30px;
    font-size:40px;
    color:#fff;
    cursor:pointer;
}

@media(max-width:768px){
    th, td { font-size:13px; }
}
</style>
</head>

<body>

<h2>Committee Approve Issues</h2>

<div class="table-container">
<?php
if (mysqli_num_rows($result) > 0) {
    echo '<table>';
    echo '<tr>
            <th>ID</th>
            <th>Date</th>
            <th>Type</th>
            <th>Status</th>
            <th>Image</th>
            <th>Progress</th>
            <th>Action</th>
          </tr>';

    while ($row = mysqli_fetch_assoc($result)) {
        $status = strtolower(str_replace(' ', '_', $row['current_status'] ?? 'pending'));
        $color = $status_colors[$status] ?? '#777';
        $display_status = ucwords(str_replace('_',' ',$status));

        echo '<tr>';
        echo '<td>'.$row['issue_id'].'</td>';
        echo '<td>'.$row['issue_date'].'</td>';
        echo '<td>'.htmlspecialchars($row['issue_type']).'</td>';
        echo '<td><span class="status-label" style="background:'.$color.'">'.$display_status.'</span></td>';

        // Image
        echo '<td>';
        if (!empty($row['image'])) {
            echo '<img src="'.$row['image'].'" class="clickable-image">';
        } else {
            echo 'No Image';
        }
        echo '</td>';

        // Progress box (light transparent background)
        echo '<td><div class="progress-box" style="background:'.substr($color,0,7).'33;">';
        echo $row['progress_notes'] ?: '-';
        echo '</div></td>';

        // Action button
        echo '<td>
                <form action="03.06-issue_details.php" method="GET">
                    <input type="hidden" name="issue_id" value="'.$row['issue_id'].'">
                    <input type="submit" value="Details">
                </form>
              </td>';

        echo '</tr>';
    }
    echo '</table>';
} else {
    echo '<p style="text-align:center; font-weight:700; color:var(--emerald-deep);">No complaints found.</p>';
}
?>
</div>

<!-- Lightbox -->
<div id="lightbox" class="lightbox">
    <span id="close">&times;</span>
    <img id="lightbox-img">
</div>

<script>
const lightbox = document.getElementById('lightbox');
const lightboxImg = document.getElementById('lightbox-img');
const closeBtn = document.getElementById('close');

document.querySelectorAll('.clickable-image').forEach(img => {
    img.onclick = () => {
        lightbox.style.display = 'block';
        lightboxImg.src = img.src;
    };
});

closeBtn.onclick = () => lightbox.style.display = 'none';
lightbox.onclick = e => { if(e.target !== lightboxImg) lightbox.style.display = 'none'; };
</script>

</body>
</html>
