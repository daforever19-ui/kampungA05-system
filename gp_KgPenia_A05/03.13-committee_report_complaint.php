<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// Filters
$filter_year   = $_POST['filter_year'] ?? '';
$filter_month  = $_POST['filter_month'] ?? '';
$filter_type   = $_POST['filter_type'] ?? '';
$filter_status = $_POST['filter_status'] ?? '';

$where = [];
if ($filter_year != '')   $where[] = "YEAR(issue_date) = '$filter_year'";
if ($filter_month != '')  $where[] = "MONTH(issue_date) = '$filter_month'";
if ($filter_type != '')   $where[] = "issue_type = '$filter_type'";
if ($filter_status != '') $where[] = "current_status = '$filter_status'";
$where_sql = count($where) > 0 ? "WHERE " . implode(' AND ', $where) : "";

// Fetch complaints with villager names
$sql = "SELECT ir.issue_id, ir.issue_date, ir.issue_type, ir.current_status, ir.description, v.villager_name
        FROM issue_reporting ir
        LEFT JOIN villagers v ON ir.villager_id = v.villager_id
        $where_sql
        ORDER BY FIELD(ir.current_status, 'in_progress','submitted','rejected','approved','resolved'), ir.issue_date DESC";

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Issue Report</title>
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

/* Filters */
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
    max-width:1200px;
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
    border-bottom:1px solid #b2d8cc; /* darker grid lines */
}
tr:hover {
    background:#f1f8f5;
}

/* Status colors */
.status-in_progress { color:#e67e22; font-weight:bold; }
.status-submitted   { color:#3498db; font-weight:bold; }
.status-rejected    { color:#e74c3c; font-weight:bold; }
.status-approved    { color:#2ecc71; font-weight:bold; }
.status-resolved    { color:#9b59b6; font-weight:bold; }
</style>
</head>
<body>

<h2>🔔 Issue Report</h2>

<form method="POST">
    <label>Year:
        <select name="filter_year">
            <option value="">All</option>
            <?php
            $yr = mysqli_query($conn, "SELECT DISTINCT YEAR(issue_date) AS year FROM issue_reporting ORDER BY year DESC");
            while($y = mysqli_fetch_assoc($yr)){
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

    <label>Type:
        <select name="filter_type">
            <option value="">All</option>
            <?php
            $types = mysqli_query($conn,"SELECT DISTINCT issue_type FROM issue_reporting ORDER BY issue_type ASC");
            while($t=mysqli_fetch_assoc($types)){
                $sel = ($filter_type==$t['issue_type'])?'selected':'';
                echo "<option value='{$t['issue_type']}' $sel>{$t['issue_type']}</option>";
            }
            ?>
        </select>
    </label>

    <label>Status:
        <select name="filter_status">
            <option value="">All</option>
            <?php
            $statuses = ['submitted'=>'Submitted','in_progress'=>'In Progress','rejected'=>'Rejected','approved'=>'Approved','resolved'=>'Resolved'];
            foreach($statuses as $k=>$v){
                $sel = ($filter_status==$k)?'selected':'';
                echo "<option value='$k' $sel>$v</option>";
            }
            ?>
        </select>
    </label>

    <input type="submit" value="Filter">
</form>

<div class="table-container">
<table>
<tr>
    <th>Issue ID</th>
    <th>Date 🗓️</th>
    <th>Type 📌</th>
    <th>Status</th>
    <th>Description</th>
    <th>Submitted By 👤</th>
</tr>
<?php
if(mysqli_num_rows($result)>0){
    while($r=mysqli_fetch_assoc($result)){
        $status_class = 'status-' . strtolower(str_replace(' ','_',$r['current_status']));
        echo '<tr>';
        echo "<td>{$r['issue_id']}</td>";
        echo "<td>".date("d M Y, H:i", strtotime($r['issue_date']))."</td>";
        echo "<td>".htmlspecialchars($r['issue_type'])."</td>";
        echo "<td class='$status_class'>".ucfirst(str_replace('_',' ',$r['current_status']))."</td>";
        echo "<td>".htmlspecialchars($r['description'])."</td>";
        echo "<td>".htmlspecialchars($r['villager_name'])."</td>";
        echo '</tr>';
    }
}else{
    echo "<tr><td colspan='6'>No complaints found.</td></tr>";
}
?>
</table>
</div>
</body>
</html>
