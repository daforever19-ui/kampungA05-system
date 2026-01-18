<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php'; // navbar for committee

$message = '';

/* Handle Approve or Reject */
if (isset($_POST['approve']) || isset($_POST['reject'])) {
    $withdraw_id = $_POST['withdraw_id'];

    // Fetch the withdraw record
    $withdraw_sql = "SELECT * FROM withdraw WHERE withdraw_id='$withdraw_id'";
    $withdraw_result = mysqli_query($conn, $withdraw_sql);
    $withdraw = mysqli_fetch_assoc($withdraw_result);

    if ($withdraw) {
        $participation_id = $withdraw['participation_id'];
        $activity_id = $withdraw['activity_id'];

        if (isset($_POST['approve'])) {
            // Approve: delete participant and update withdraw status
            mysqli_query($conn, "DELETE FROM participant WHERE participation_id='$participation_id'");
            mysqli_query($conn, "UPDATE withdraw SET withdraw_status='approved' WHERE withdraw_id='$withdraw_id'");
            $message = "✅ Withdrawal request approved.";
        } else {
            // Reject: update withdraw status only
            mysqli_query($conn, "UPDATE withdraw SET withdraw_status='rejected' WHERE withdraw_id='$withdraw_id'");
            $message = "❌ Withdrawal request rejected.";
        }
    }
}

/* Fetch all withdrawal requests with participant count */
$sql = "
SELECT w.withdraw_id, w.withdraw_reason, w.withdraw_status, w.villager_id, w.withdraw_file,
       v.villager_name, w.activity_id, a.activity_name, a.activity_datetime,
       (SELECT COUNT(*) FROM participant p WHERE p.activity_id = a.activity_id) AS current_participants,
       a.participants AS max_participants
FROM withdraw w
JOIN villagers v ON w.villager_id = v.villager_id
JOIN activity a ON w.activity_id = a.activity_id
ORDER BY w.withdraw_id DESC
";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Withdrawal Requests</title>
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
    margin-bottom:25px;
    text-align:center;
}

.message {
    padding:12px 18px;
    margin-bottom:20px;
    border-radius:12px;
    font-weight:700;
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
    width:fit-content;
    margin:auto;
}

.table-container {
    max-width:1300px;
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
    margin-top:15px;
}

th {
    background:linear-gradient(90deg,var(--emerald-deep),var(--emerald-light));
    color:var(--gold-soft);
    padding:12px;
}

td {
    padding:12px;
    text-align:center;
    border-bottom:1px solid #e3ece9;
}

/* Status badge */
.badge {
    padding:5px 12px;
    border-radius:12px;
    font-weight:700;
    color:#fff;
}
.badge-pending { background:orange; }
.badge-approved { background:var(--emerald-deep); }
.badge-rejected { background:red; }

/* Buttons */
.btn {
    padding:8px 16px;
    border:none;
    border-radius:20px;
    cursor:pointer;
    font-weight:700;
    transition:0.3s;
    font-size:14px;
}
.btn-approve { background:var(--emerald-deep); color:var(--gold-soft); }
.btn-approve:hover { background:var(--emerald-light); transform:translateY(-2px); }
.btn-reject { background:red; color:#fff; }
.btn-reject:hover { background:#b30000; transform:translateY(-2px); }

/* Hidden input */
input[type="hidden"] { display:none; }
a.proof-link { color:#0f3d32; font-weight:700; text-decoration:underline; cursor:pointer; }

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.7);
}

.modal-content {
    margin: 5% auto;
    padding: 20px;
    width: 80%;
    max-width: 800px;
    background: #fff;
    border-radius: 14px;
    position: relative;
    text-align:center;
}

.modal-content img, .modal-content iframe {
    max-width: 100%;
    max-height: 80vh;
    border-radius: 8px;
}

.close {
    position: absolute;
    top: 15px;
    right: 20px;
    color: #333;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}
</style>
</head>
<body>

<h2>📄 Villager Withdrawal Requests</h2>

<?php if ($message != ''): ?>
    <div class="message"><?php echo $message; ?></div>
<?php endif; ?>

<div class="table-container">
<table>
    <tr>
        <th>Villager ID</th>
        <th>Villager Name</th>
        <th>Activity ID</th>
        <th>Activity Name</th>
        <th>Activity Date</th>
        <th>Participants</th>
        <th>Withdrawal Reason</th>
        <th>Proof</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

<?php if (mysqli_num_rows($result) > 0): ?>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo $row['villager_id']; ?></td>
            <td><?php echo htmlspecialchars($row['villager_name']); ?></td>
            <td><?php echo $row['activity_id']; ?></td>
            <td><?php echo htmlspecialchars($row['activity_name']); ?></td>
            <td><?php echo date("d-m-Y H:i", strtotime($row['activity_datetime'])); ?></td>
            <td><?php echo $row['current_participants'] . '/' . $row['max_participants']; ?></td>
            <td><?php echo htmlspecialchars($row['withdraw_reason']); ?></td>
            <td>
                <?php if (!empty($row['withdraw_file'])): ?>
                    <a class="proof-link" onclick="openModal('uploads/<?php echo $row['withdraw_file']; ?>')">View</a>
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>
            <td>
                <span class="badge badge-<?php echo $row['withdraw_status']; ?>">
                    <?php echo ucfirst($row['withdraw_status']); ?>
                </span>
            </td>
            <td>
                <?php if ($row['withdraw_status'] == 'pending'): ?>
                    <form method="POST" style="display:inline-block;">
                        <input type="hidden" name="withdraw_id" value="<?php echo $row['withdraw_id']; ?>">
                        <input type="submit" name="approve" value="Approve" class="btn btn-approve">
                    </form>
                    <form method="POST" style="display:inline-block;">
                        <input type="hidden" name="withdraw_id" value="<?php echo $row['withdraw_id']; ?>">
                        <input type="submit" name="reject" value="Reject" class="btn btn-reject">
                    </form>
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="10">No withdrawal requests found.</td>
    </tr>
<?php endif; ?>
</table>
</div>

<!-- Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <div id="fileContainer"></div>
    </div>
</div>

<script>
function openModal(filePath) {
    const container = document.getElementById('fileContainer');
    container.innerHTML = '';

    const ext = filePath.split('.').pop().toLowerCase();
    if (ext === 'pdf') {
        const iframe = document.createElement('iframe');
        iframe.src = filePath;
        iframe.width = "100%";
        iframe.height = "600px";
        container.appendChild(iframe);
    } else {
        const img = document.createElement('img');
        img.src = filePath;
        container.appendChild(img);
    }

    document.getElementById('viewModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('viewModal').style.display = 'none';
}
</script>

</body>
</html>
