<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'committee') {
    header('Location: 01-login.php');
    exit();
}

// Filter by activity
$filter_activity = $_POST['filter_activity'] ?? '';

// Build WHERE clause
$where_sql = $filter_activity != '' ? "WHERE p.activity_id = '$filter_activity'" : "";

// Fetch participants
$sql = "SELECT v.villager_id, v.villager_name, v.villager_phone, v.villager_address
        FROM participant p
        INNER JOIN villagers v ON p.villager_id = v.villager_id
        $where_sql
        ORDER BY v.villager_name ASC";
$result = mysqli_query($conn, $sql);

// Fetch activities for dropdown
$activity_sql = "SELECT activity_id, activity_name FROM activity ORDER BY activity_name ASC";
$activity_result = mysqli_query($conn, $activity_sql);

// Count total participants
$total = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Participant Report</title>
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
    max-width:900px;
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

/* Footer row */
tfoot td {
    font-weight:bold;
    background:#f9f9f9;
    color:var(--emerald-deep);
}
</style>
</head>
<body>

<h2>👥 Participant Report</h2>

<!-- Filter Form -->
<form method="POST">
    <label>Activity:</label>
    <select name="filter_activity">
        <option value="">All</option>
        <?php while ($activity = mysqli_fetch_assoc($activity_result)) {
            $selected = ($filter_activity == $activity['activity_id']) ? 'selected' : '';
            echo "<option value='{$activity['activity_id']}' $selected>{$activity['activity_name']}</option>";
        } ?>
    </select>
    <input type="submit" value="Filter">
</form>

<div class="table-container">
<table>
    <thead>
        <tr>
            <th>Villager ID</th>
            <th>Villager Name 📌</th>
            <th>Phone Number 📞</th>
            <th>Address 🏠</th>
        </tr>
    </thead>
    <tbody>
    <?php
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            echo '<tr>';
            echo '<td>' . $row['villager_id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['villager_name']) . '</td>';
            echo '<td>' . htmlspecialchars($row['villager_phone']) . '</td>';
            echo '<td>' . htmlspecialchars($row['villager_address']) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="4">No participants found.</td></tr>';
    }
    ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3">Total Participants 👥</td>
            <td><?php echo $total; ?></td>
        </tr>
    </tfoot>
</table>
</div>

</body>
</html>
