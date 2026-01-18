<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// Filters
$filter_year  = $_POST['filter_year'] ?? '';
$filter_month = $_POST['filter_month'] ?? '';

// Build WHERE
$where = [];
if ($filter_year != '')  $where[] = "YEAR(activity_datetime) = '$filter_year'";
if ($filter_month != '') $where[] = "MONTH(activity_datetime) = '$filter_month'";
$where_sql = count($where) > 0 ? "WHERE " . implode(' AND ', $where) : "";

// Fetch activities with participant count
$sql = "SELECT a.activity_id, a.activity_name, a.activity_datetime, a.participants,
            (SELECT COUNT(*) FROM participant p WHERE p.activity_id = a.activity_id) AS total_registered
        FROM activity a
        $where_sql
        ORDER BY a.activity_datetime DESC";

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Activity Report</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
:root {
    --emerald-deep:#0f3d32;
    --emerald-light:#1b4d3e;
    --gold:#c5a059;
    --gold-soft:#e6d5b8;
    --ivory:#fcfbf8;
    --shadow:0 8px 25px rgba(15,61,50,.12);
    --radius:14px;
}
body {
    font-family:'Lato',sans-serif;
    background:var(--ivory);
    padding:40px 20px;
}
h2 {
    font-family:'Playfair Display',serif;
    color:var(--emerald-deep);
    font-size:2.4rem;
    text-align:center;
    margin-bottom:25px;
}
/* Filter form */
form {
    text-align:center;
    margin-bottom:20px;
}
select, input[type="submit"] {
    padding:6px 12px;
    margin:0 5px;
    border-radius:10px;
    border:1px solid #ccc;
}

/* Table container */
.table-container {
    max-width:1000px;
    margin:auto;
    background:#fff;
    padding:25px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    overflow-x:auto;
}
table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
}
th {
    background:linear-gradient(90deg,var(--emerald-deep),var(--emerald-light));
    color:var(--gold-soft);
    padding:12px;
    position: sticky;
    top:0;
    z-index:1;
}
td {
    padding:12px;
    text-align:center;
    border-bottom:1px solid #b2d8cc;
}
tr:hover { background:#f1f8f5; }
</style>
</head>
<body>

<h2>🎯 Activity Report</h2>

<!-- Filters -->
<form method="POST">
    <label>Year:
        <select name="filter_year">
            <option value="">All</option>
            <?php
            $years = mysqli_query($conn,"SELECT DISTINCT YEAR(activity_datetime) AS year FROM activity ORDER BY year DESC");
            while($y=mysqli_fetch_assoc($years)){
                $sel = ($filter_year==$y['year'])?'selected':'';
                echo "<option value='{$y['year']}' $sel>{$y['year']}</option>";
            }
            ?>
        </select>
    </label>
    <label>Month:
        <select name="filter_month">
            <option value="">All</option>
            <?php
            $months = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec'];
            foreach($months as $num=>$name){
                $sel = ($filter_month==$num)?'selected':'';
                echo "<option value='$num' $sel>$name</option>";
            }
            ?>
        </select>
    </label>
    <input type="submit" value="Filter">
</form>

<div class="table-container">
<table>
<tr>
    <th>Activity ID</th>
    <th>Activity Name 📌</th>
    <th>Date & Time 🗓️</th>
    <th>Participants 👥</th>
</tr>
<?php
if(mysqli_num_rows($result)>0){
    while($r=mysqli_fetch_assoc($result)){
        echo "<tr>";
        echo "<td>{$r['activity_id']}</td>";
        echo "<td>".htmlspecialchars($r['activity_name'])."</td>";
        echo "<td>".date("d M Y, H:i", strtotime($r['activity_datetime']))."</td>";
        echo "<td>{$r['total_registered']} / {$r['participants']}</td>";
        echo "</tr>";
    }
}else{
    echo "<tr><td colspan='4'>No activities found.</td></tr>";
}
?>
</table>
</div>

</body>
</html>
