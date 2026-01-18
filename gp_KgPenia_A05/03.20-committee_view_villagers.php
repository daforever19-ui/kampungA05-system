<?php 
session_start();
include 'dbconnect.php';

// 🔒 SECURITY FIRST
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// Fetch all villagers
$sql = "SELECT villager_id, villager_name, villager_ic, villager_phone, villager_email, villager_address, villager_gender, villager_birthday
        FROM villagers
        ORDER BY villager_id ASC";
$result = mysqli_query($conn, $sql);

// ✅ INCLUDE NAVBAR
include 'committee_navbar.php';
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Villagers Report</title>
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
    --border-dark:#004936;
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

/* Table Container */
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
    text-align:center;
    font-weight:700;
    border: 2px solid var(--border-dark);
}
td {
    padding:12px;
    text-align:center;
    border-bottom:2px solid var(--border-dark);
    border-right:2px solid var(--border-dark);
}
td:last-child { border-right:none; }
tr:hover { background:#f0f8f5; }

/* Gender badges */
.gender-male { color:#3498db; font-weight:bold; }
.gender-female { color:#e91e63; font-weight:bold; }

/* Filter Inputs */
.filter-input {
    width: 95%;
    padding: 5px;
    margin-bottom: 5px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

/* Responsive */
@media(max-width:768px){
    table, th, td { font-size:14px; padding:8px; }
    .table-container { padding:15px; }
}
</style>
</head>
<body>

<h2>👥 Villagers Report</h2>

<div class="table-container">
<table id="villagersTable">
<tr>
    <th>ID<br><input class="filter-input" type="text" onkeyup="filterTable(0)" placeholder="🔎 ID"></th>
    <th>Name<br><input class="filter-input" type="text" onkeyup="filterTable(1)" placeholder="🔎 Name"></th>
    <th>IC<br><input class="filter-input" type="text" onkeyup="filterTable(2)" placeholder="🔎 IC"></th>
    <th>📞 Phone<br><input class="filter-input" type="text" onkeyup="filterTable(3)" placeholder="🔎 Phone"></th>
    <th>📧 Email<br><input class="filter-input" type="text" onkeyup="filterTable(4)" placeholder="🔎 Email"></th>
    <th>🏠 Address<br><input class="filter-input" type="text" onkeyup="filterTable(5)" placeholder="🔎 Address"></th>
    <th>Gender<br><input class="filter-input" type="text" onkeyup="filterTable(6)" placeholder="🔎 Gender"></th>
    <th>🎂 Birthday<br><input class="filter-input" type="text" onkeyup="filterTable(7)" placeholder="🔎 Birthday"></th>
</tr>

<?php
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $gender_class = ($row['villager_gender']=='male') ? 'gender-male' : 'gender-female';
        echo '<tr>';
        echo '<td>' . $row['villager_id'] . '</td>';
        echo '<td>' . htmlspecialchars($row['villager_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['villager_ic']) . '</td>';
        echo '<td>' . htmlspecialchars($row['villager_phone']) . '</td>';
        echo '<td>' . htmlspecialchars($row['villager_email']) . '</td>';
        echo '<td>' . htmlspecialchars($row['villager_address']) . '</td>';
        echo '<td class="'.$gender_class.'">' . ucfirst($row['villager_gender']) . '</td>';
        echo '<td>' . date("d M Y", strtotime($row['villager_birthday'])) . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No villagers found.</td></tr>';
}
?>
</table>
</div>

<script>
// Simple column filter
function filterTable(colIndex) {
    const input = document.getElementsByClassName('filter-input')[colIndex].value.toLowerCase();
    const table = document.getElementById('villagersTable');
    const tr = table.getElementsByTagName('tr');
    for (let i = 1; i < tr.length; i++) { // skip header row
        const td = tr[i].getElementsByTagName('td')[colIndex];
        if (td) {
            const txt = td.textContent || td.innerText;
            tr[i].style.display = txt.toLowerCase().includes(input) ? '' : 'none';
        }
    }
}
</script>

</body>
</html>
