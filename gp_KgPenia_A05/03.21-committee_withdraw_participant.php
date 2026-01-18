<?php
session_start();
include 'dbconnect.php';

/* =========================
   ACCESS CONTROL
   ========================= */
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'committee') {
    header("Location: 01-login.php");
    exit();
}

include 'committee_navbar.php';

/* =========================
   HANDLE COMMITTEE WITHDRAW
   ========================= */
$successMsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participation_id'])) {

    $participation_id = $_POST['participation_id'];
    $committee_reason = $_POST['committee_reason'] ?? "Withdrawn by committee";

    $query = mysqli_query($conn, "
        SELECT villager_id, activity_id 
        FROM participant
        WHERE participation_id = '$participation_id'
    ");

    if ($row = mysqli_fetch_assoc($query)) {

        mysqli_query($conn, "
            INSERT INTO withdraw 
            (villager_id, activity_id, participation_id, withdraw_reason, withdraw_status)
            VALUES
            ('{$row['villager_id']}', '{$row['activity_id']}', '$participation_id', '$committee_reason', 'approved')
        ");

        mysqli_query($conn, "
            DELETE FROM participant
            WHERE participation_id = '$participation_id'
        ");

        $successMsg = "✅ Participant successfully withdrawn by committee.";
    }
}

/* =========================
   FETCH ACTIVITIES (FILTER)
   ========================= */
$activities = mysqli_query($conn, "
    SELECT activity_id, activity_name 
    FROM activity 
    ORDER BY activity_name ASC
");

$selectedActivity = $_GET['activity_id'] ?? "";

/* =========================
   FETCH PARTICIPANTS
   ========================= */
$whereClause = "";
if (!empty($selectedActivity)) {
    $whereClause = "WHERE a.activity_id = '$selectedActivity'";
}

$participants_sql = "
SELECT 
    p.participation_id,
    v.villager_name,
    a.activity_name,
    a.activity_datetime
FROM participant p
JOIN villagers v ON p.villager_id = v.villager_id
JOIN activity a ON p.activity_id = a.activity_id
$whereClause
ORDER BY a.activity_datetime ASC
";

$participants_result = mysqli_query($conn, $participants_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Withdraw Participants (Committee)</title>

<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<style>
body { font-family: 'Lato', sans-serif; background: #f8f9fa; margin: 0; }
.container { max-width: 1100px; margin: 40px auto; }
h2 { text-align: center; margin-bottom: 25px; color: #0B1E3B; font-family: 'Cinzel', serif; }

.filter-box {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    display: flex;
    justify-content: center;
    gap: 15px;
}

select, button.filter-btn {
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-weight: 600;
}

button.filter-btn {
    background: #0B1E3B;
    color: #fff;
    border: none;
    cursor: pointer;
}

.alert-success {
    background: #eaf7ea;
    color: #155724;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
    font-weight: 700;
    margin-bottom: 25px;
}

.table-wrapper {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    overflow: hidden;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: #0B1E3B;
    color: #fff;
}

th, td {
    padding: 14px 16px;
    text-align: left;
}

tbody tr:nth-child(even) {
    background: #f3f4f6;
}

.withdraw-btn {
    padding: 8px 16px;
    background: #c0392b;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
}

.withdraw-btn:hover { background: #e74c3c; }

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    z-index: 999;
}

.modal-content {
    background: #fff;
    max-width: 450px;
    margin: 120px auto;
    padding: 30px;
    border-radius: 12px;
    position: relative;
}

.modal-content textarea {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
}

.modal-content button {
    margin-top: 20px;
    padding: 12px 22px;
    background: #0B1E3B;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 700;
}

.close-btn {
    position: absolute;
    top: 15px;
    right: 18px;
    cursor: pointer;
    font-size: 1.5rem;
}
</style>
</head>

<body>

<div class="container">
<h2>Withdraw Participants (Committee)</h2>

<?php if ($successMsg): ?>
<div class="alert-success"><?= $successMsg ?></div>
<?php endif; ?>

<!-- FILTER -->
<form method="GET" class="filter-box">
    <select name="activity_id">
        <option value="">All Activities</option>
        <?php while($a = mysqli_fetch_assoc($activities)): ?>
            <option value="<?= $a['activity_id'] ?>"
                <?= ($selectedActivity == $a['activity_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($a['activity_name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit" class="filter-btn">Filter</button>
</form>

<div class="table-wrapper">
<table>
<thead>
<tr>
<th>#</th>
<th>Villager Name</th>
<th>Activity</th>
<th>Activity Date</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php if(mysqli_num_rows($participants_result) > 0): ?>
<?php $i = 1; while($row = mysqli_fetch_assoc($participants_result)): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['villager_name']) ?></td>
<td><?= htmlspecialchars($row['activity_name']) ?></td>
<td><?= date("d M Y h:i A", strtotime($row['activity_datetime'])) ?></td>
<td>
<button class="withdraw-btn"
onclick="openModal('<?= $row['participation_id'] ?>',
'<?= htmlspecialchars($row['villager_name']) ?>',
'<?= htmlspecialchars($row['activity_name']) ?>')">
Withdraw
</button>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="5" style="text-align:center;">No participants found.</td></tr>
<?php endif; ?>

</tbody>
</table>
</div>
</div>

<!-- MODAL -->
<div id="withdrawModal" class="modal">
<div class="modal-content">
<span class="close-btn" onclick="closeModal()">&times;</span>
<h3 id="modalTitle"></h3>

<form method="POST">
<input type="hidden" name="participation_id" id="modalParticipationId">
<textarea name="committee_reason" rows="4" placeholder="Reason for withdrawal (optional)"></textarea>
<button type="submit">Confirm Withdrawal</button>
</form>
</div>
</div>

<script>
function openModal(id, villager, activity){
document.getElementById('modalParticipationId').value = id;
document.getElementById('modalTitle').textContent =
'Withdraw ' + villager + ' from "' + activity + '"';
document.getElementById('withdrawModal').style.display = 'block';
}
function closeModal(){
document.getElementById('withdrawModal').style.display = 'none';
}
</script>

</body>
</html>