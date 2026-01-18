<?php
session_start();
include 'dbconnect.php';

/* MATCH LOGIN SYSTEM */
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'committee') {
    header("Location: 01-login.php");
    exit();
}

include 'committee_navbar.php';


$sql = "SELECT f.*, a.activity_name, v.villager_name FROM feedback f
        JOIN activity a ON f.activity_id = a.activity_id
        JOIN villagers v ON f.villager_id = v.villager_id
        ORDER BY f.created_at DESC";
$result = mysqli_query($conn, $sql);

$summary_sql = "SELECT a.activity_id, a.activity_name, AVG(f.q1_meaningful) as a1, AVG(f.q2_organization) as a2, AVG(f.rating) as a3, AVG(f.q4_recommend) as a4, COUNT(f.feedback_id) as total
                FROM activity a JOIN feedback f ON a.activity_id = f.activity_id
                GROUP BY a.activity_id, a.activity_name";
$summary_result = mysqli_query($conn, $summary_sql);
?>


<html>
<head>
<meta charset="UTF-8">
<title>Feedback Report</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
:root{
    --emerald-dark:#0f3d32;
    --emerald:#1b4d3e;
    --emerald-soft:#e6f7f1;
    --gold:#c5a059;
    --ivory:#fcfbf8;
    --shadow:0 10px 25px rgba(15,61,50,.15);
    --radius:14px;
}

/* RESET */
body{
    margin:0;
    font-family:'Lato',sans-serif;
    background:#fff;
}

/* PAGE WRAPPER */
.page-wrapper{
    background:var(--emerald-soft);
    min-height:100vh;
    padding:30px;
}

/* TITLE */
h2{
    font-family:'Playfair Display',serif;
    color:var(--emerald-dark);
    font-size:2.4rem;
    text-align:center;
    margin-bottom:35px;
}

/* SUMMARY CARDS */
.cards{
    display:flex;
    gap:22px;
    flex-wrap:wrap;
    justify-content:center;
    margin-bottom:40px;
}

.card{
    background:#fff;
    width:260px;
    padding:22px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    border-top:5px solid var(--emerald);
}

.card h3{
    font-family:'Playfair Display',serif;
    color:var(--emerald-dark);
    font-size:1.15rem;
    margin-bottom:10px;
}

.avg{
    font-size:14px;
    color:#555;
    margin:4px 0;
}

.card p strong{
    color:var(--emerald-dark);
}

/* TABLE CONTAINER */
.table-container{
    background:#fff;
    padding:28px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    font-size:14px;
}

th{
    background:linear-gradient(90deg,var(--emerald-dark),var(--emerald));
    color:#f3ead7;
    padding:14px;
    text-align:left;
    letter-spacing:.4px;
}

td{
    padding:12px;
    border-bottom:2px solid #cfe5dd;
    color:#333;
}

tr:hover{
    background:#f3fbf8;
}

/* BADGES */
.badge{
    padding:4px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:700;
}

.badge-good{ background:#dcfce7; color:#166534; }
.badge-mid{ background:#fef3c7; color:#92400e; }
.badge-bad{ background:#fee2e2; color:#991b1b; }
</style>

</head>

<body>

<h2>📊 Feedback Report</h2>

<div class="cards">
<?php if ($summary_result): ?>
    <?php while ($row = mysqli_fetch_assoc($summary_result)): ?>
        <div class="card">
            <h3><?php echo htmlspecialchars($row['activity_name']); ?></h3>
            <p class="avg">Meaningful: <strong><?php echo number_format($row['a1'],1); ?>/5</strong></p>
            <p class="avg">Organisation: <strong><?php echo number_format($row['a2'],1); ?>/5</strong></p>
            <p class="avg">Overall: <strong><?php echo number_format($row['a3'],1); ?>/5</strong></p>
            <p class="avg">Recommend: <strong><?php echo number_format($row['a4'],1); ?>/5</strong></p>
            <p class="avg">Total Feedback: <strong><?php echo $row['total']; ?></strong></p>
            <a class="btn-report"
               href="03.18-committee_generate_report.php?activity_id=<?php echo $row['activity_id']; ?>">
               Generate Final Report
            </a>
        </div>
    <?php endwhile; ?>
<?php endif; ?>
</div>

<div class="table-container">
<table>
<tr>
    <th>Villager</th>
    <th>Activity</th>
    <th>Ratings (Q1–Q4)</th>
    <th>Comment</th>
</tr>

<?php if ($result): ?>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['villager_name']); ?></td>
            <td><?php echo htmlspecialchars($row['activity_name']); ?></td>
            <td>
                <?php
                echo "{$row['q1_meaningful']}, {$row['q2_organization']}, {$row['rating']}, {$row['q4_recommend']}";
                ?>
            </td>
            <td><?php echo htmlspecialchars($row['feedback_text']); ?></td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="4">No feedback data available.</td></tr>
<?php endif; ?>
</table>
</div>

</body>
</html>