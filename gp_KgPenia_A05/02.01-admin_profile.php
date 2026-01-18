<?php
session_start();
include 'dbconnect.php';

// ===== SECURITY CHECK =====
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: 01-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// ==================
// FINANCIAL APPROVE / REJECT LOGIC
// ==================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $financial_id = $_GET['id'];
    $action = $_GET['action'];
    $verifier = $user_name;
    $reason = isset($_GET['reason']) ? mysqli_real_escape_string($conn, $_GET['reason']) : '';

    if ($action == 'approve') {
        $sql = "UPDATE activity_financial 
                SET status='verified', verified_by=?, verified_at=NOW() 
                WHERE financial_id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $verifier, $financial_id);
    } else if ($action == 'reject') {
        if (empty($reason)) {
            $reason = "Rejected by Admin";
        }
        $sql = "UPDATE activity_financial 
                SET status='rejected', review_note=?, verified_by=?, verified_at=NOW() 
                WHERE financial_id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $reason, $verifier, $financial_id);
    }

    if (isset($stmt)) {
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: 02.01-admin_profile.php");
    exit();
}

// ==================
// FETCH FINANCIAL DATA
// ==================
$financial_entries = [];
$sql = "SELECT af.*, a.activity_name
        FROM activity_financial af
        LEFT JOIN activity a ON af.activity_id = a.activity_id
        ORDER BY af.transaction_date DESC";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $financial_entries[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --green-deep: #2d4a3e;
    --green-lush: #4a7c6a;
    --brown-clay: #8c7b70;
    --beige-sand: #e6dfd6;
    --beige-light: #f4f1ee;
    --white: #ffffff;
    --dark: #1f1f1f;
    --status-success: #4a7c6a;
    --status-pending: #b08d5b;
    --status-error: #c94c4c;
    --font-heading: 'DM Serif Display', serif;
    --font-body: 'Manrope', sans-serif;
    --radius: 12px;
    --shadow-soft: 0 4px 20px rgba(45, 74, 62, 0.08);
}

* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: var(--font-body);
    background-color: var(--beige-sand);
    color: var(--dark);
    padding: 30px 20px;
    min-height: 100vh;
}

.container { max-width: 1000px; margin: 0 auto; }

.card-header {
    background: var(--green-deep);
    color: var(--beige-light);
    padding: 40px;
    border-radius: 20px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: var(--shadow-soft);
}

.card-header h1 { font-family: var(--font-heading); font-size: 2.5rem; margin: 0; font-weight: 400; }
.card-header p { color: rgba(244, 241, 238, 0.8); margin: 5px 0 0 0; letter-spacing: 0.5px; }

.main-content {
    background: var(--white);
    border-radius: 20px;
    padding: 40px;
    box-shadow: var(--shadow-soft);
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    font-family: var(--font-body);
    font-weight: 600;
    font-size: 0.9rem;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-header { background: var(--beige-light); color: var(--green-deep); }
.btn-header:hover { background: var(--white); transform: translateY(-2px); }

.btn-verify { background: var(--green-deep); color: var(--white); }
.btn-verify:hover { background: var(--green-lush); }

.btn-reject { background: transparent; color: var(--status-error); border: 1px solid var(--status-error); }
.btn-reject:hover { background: #fff5f5; }

.stats-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    border-bottom: 2px solid var(--beige-sand);
    padding-bottom: 15px;
}

.section-title { font-family: var(--font-heading); font-size: 1.8rem; color: var(--green-deep); margin: 0; }
.record-count { color: var(--brown-clay); font-weight: 600; font-size: 0.9rem; }

table { width: 100%; border-collapse: collapse; border: 1px solid var(--brown-clay); }
th { text-align: center; padding: 15px; color: black; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 900; border: 1px solid var(--brown-clay); background: #e6dfd6; }
td { padding: 20px 15px; border: 1px solid var(--brown-clay); vertical-align: middle; }
tr:last-child td { border-bottom: 1px solid var(--brown-clay); }

.date-text { color: var(--brown-clay); font-weight: 500; font-size: 0.9rem; }
.activity-text { font-weight: 700; color: var(--green-deep); font-size: 1.05rem; }
.desc-text { color: #666; font-size: 0.9rem; max-width: 250px; }
.amount-text { font-family: var(--font-heading); font-size: 1.3rem; color: var(--green-deep); }

.badge { padding: 6px 14px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.badge-pending { background: #fdf6e7; color: var(--status-pending); }
.badge-verified { background: #e8f5e9; color: var(--status-success); }
.badge-rejected { background: #fef2f2; color: var(--status-error); }

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(45, 74, 62, 0.4);
    backdrop-filter: blur(4px);
    z-index: 100;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: var(--white);
    padding: 40px;
    border-radius: 16px;
    width: 90%;
    max-width: 420px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}

textarea {
    width: 100%;
    border: 2px solid var(--beige-sand);
    padding: 15px;
    border-radius: 8px;
    margin: 20px 0;
    font-family: var(--font-body);
    resize: none;
    transition: 0.2s;
}
textarea:focus { border-color: var(--green-lush); outline: none; }

</style>
</head>

<body>
<?php include 'admin_navbar.php'; ?>

<div class="container">

    <!-- HEADER -->
    <div class="card-header">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($user_name); ?></p>
        </div>
        <form action="02.02-create_committee.php" method="POST" style="margin:0;">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <button class="btn btn-header">+ Create Committee</button>
        </form>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="stats-bar">
            <h2 class="section-title">Financial Overview</h2>
            <span class="record-count"><?php echo count($financial_entries); ?> ENTRIES PENDING REVIEW</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date / Activity</th>
                    <th>Details</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($financial_entries) > 0): ?>
            <?php foreach ($financial_entries as $entry): ?>
            <tr>
                <td>
                    <div class="date-text"><?= date('d M Y', strtotime($entry['transaction_date'])) ?></div>
                    <div class="activity-text"><?= htmlspecialchars($entry['activity_name']) ?></div>
                </td>
                <td>
                    <div style="font-size:0.85rem; text-transform:uppercase; color:var(--brown-clay); font-weight:700;">
                        <?= ucfirst($entry['transaction_type']) ?>
                    </div>
                    <div style="font-size:0.9rem; color:var(--dark);"><?= htmlspecialchars($entry['category']) ?></div>
                </td>
                <td class="desc-text">
                    <?= !empty($entry['description']) ? htmlspecialchars($entry['description']) : '<span style="color:#aaa;">-</span>' ?>
                </td>
                <td class="amount-text">
                    <?= number_format($entry['amount'], 2) ?>
                </td>
                <td>
                    <span class="badge badge-<?= $entry['status'] ?>">
                        <?= ucfirst($entry['status']) ?>
                    </span>
                    <?php if ($entry['status']=='rejected'): ?>
                        <div style="font-size:0.8rem; color:var(--status-error); margin-top:5px;">
                            <?= htmlspecialchars($entry['review_note']) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($entry['status']=='pending'): ?>
                        <div style="display:flex; gap:10px;">
                            <a href="02.01-admin_profile.php?action=approve&id=<?= $entry['financial_id'] ?>" 
                               class="btn btn-verify" 
                               style="padding: 8px 16px; font-size: 0.75rem;"
                               onclick="return confirm('Verify transaction?')">Verify</a>

                            <button class="btn btn-reject" 
                                style="padding: 8px 16px; font-size: 0.75rem;"
                                onclick="openRejectModal(<?= $entry['financial_id'] ?>)">Reject</button>
                        </div>
                    <?php else: ?>
                        <span style="font-size:0.8rem; color:var(--brown-clay); font-style:italic;">
                            Verified by <?= htmlspecialchars($entry['verified_by']) ?>
                        </span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:40px; color:var(--brown-clay);">
                        No financial records found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <h2 style="font-family:var(--font-heading); color:var(--status-error); margin-top:0;">Reject Entry</h2>
        <p style="color:var(--dark);">Please specify the reason for rejection.</p>
        <textarea id="rejectReason" rows="3" placeholder="Type reason here..."></textarea>
        <div style="text-align:right;">
            <button class="btn" style="background:#f4f4f4; color:#666; margin-right:10px;" onclick="document.getElementById('rejectModal').style.display='none'">Cancel</button>
            <button class="btn" style="background:var(--status-error); color:white;" onclick="confirmReject()">Confirm</button>
        </div>
    </div>
</div>

<script>
let rejectId = null;
function openRejectModal(id) { 
    rejectId = id; 
    document.getElementById('rejectReason').value = ""; // Clear old reason
    document.getElementById('rejectModal').style.display = 'flex'; 
}

function confirmReject() {
    const reason = document.getElementById('rejectReason').value.trim();
    if(!reason) return alert("Reason required.");
    const url = `02.01-admin_profile.php?action=reject&id=${rejectId}&reason=${encodeURIComponent(reason)}`;
    window.location.href = url;
}

window.onclick = e => { 
    if(e.target == document.getElementById('rejectModal')) {
        document.getElementById('rejectModal').style.display = 'none';
    }
}
</script>

</body>
</html>