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

/* =========================
   GET SELECTED ACTIVITY
   ========================= */
$activity_id = isset($_GET['activity_id']) ? (int)$_GET['activity_id'] : 0;

/* =========================
   FETCH ACTIVITIES
   ========================= */
$activities = [];
$act_sql = "SELECT activity_id, activity_name FROM activity ORDER BY activity_datetime DESC";
$act_res = mysqli_query($conn, $act_sql);

if ($act_res) {
    while ($row = mysqli_fetch_assoc($act_res)) {
        $activities[] = $row;
    }
}

/* =========================
   INITIALIZE DATA
   ========================= */
$summary = [
    'activity_name' => '',
    'total_budget' => 0,
    'total_expense' => 0,
    'total_income' => 0,
    'balance' => 0
];

$transactions = [];
$category_breakdown = [];

/* =========================
   FETCH REPORT DATA
   ========================= */
if ($activity_id > 0) {

    // ===== SUMMARY =====
    $summary_sql = "
        SELECT a.activity_name,
        COALESCE(SUM(CASE WHEN af.transaction_type='budget' THEN af.amount END),0) AS total_budget,
        COALESCE(SUM(CASE WHEN af.transaction_type='expense' THEN af.amount END),0) AS total_expense,
        COALESCE(SUM(CASE WHEN af.transaction_type='income' THEN af.amount END),0) AS total_income
        FROM activity a
        LEFT JOIN activity_financial af ON a.activity_id = af.activity_id
        WHERE a.activity_id = $activity_id
        GROUP BY a.activity_id
    ";

    $res = mysqli_query($conn, $summary_sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $summary = mysqli_fetch_assoc($res);
    }

    $summary['balance'] =
        $summary['total_budget'] + $summary['total_income'] - $summary['total_expense'];

    // ===== TRANSACTIONS =====
    $tx_sql = "
        SELECT *
        FROM activity_financial
        WHERE activity_id = $activity_id
        ORDER BY transaction_date ASC, created_at ASC
    ";

    $tx_res = mysqli_query($conn, $tx_sql);
    if ($tx_res) {
        while ($row = mysqli_fetch_assoc($tx_res)) {
            $transactions[] = $row;

            if ($row['transaction_type'] === 'expense') {
                $category = $row['category'] ?? 'Others';
                if (!isset($category_breakdown[$category])) {
                    $category_breakdown[$category] = 0;
                }
                $category_breakdown[$category] += $row['amount'];
            }
        }
    }

    arsort($category_breakdown);
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Financial Report</title>

<style>
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f4f6f8;
    margin: 0;
}
.container {
    max-width: 1100px;
    margin: 40px auto;
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}
h1, h2 {
    text-align: center;
    color: #1f2937;
}
select {
    width: 100%;
    padding: 15px;
    font-size: 18px;
    border-radius: 10px;
    border: 2px solid #ccc;
}
.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(220px,1fr));
    gap: 20px;
    margin: 30px 0;
}
.summary-box {
    background: #f9fafb;
    border-left: 6px solid #3b82f6;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
}
.summary-box h3 {
    margin: 0;
    font-size: 28px;
}
.summary-box p {
    margin: 8px 0 0;
    color: #555;
    font-weight: bold;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 30px;
}
th {
    background: #1e40af;
    color: white;
    padding: 14px;
}
td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}
tr:nth-child(even) {
    background: #f9fafb;
}
.type-budget { color: #16a34a; font-weight: bold; }
.type-expense { color: #dc2626; font-weight: bold; }
.type-income { color: #2563eb; font-weight: bold; }

.breakdown {
    margin: 40px 0;
}
.breakdown-card {
    display: flex;
    justify-content: space-between;
    padding: 15px;
    border-bottom: 1px solid #eee;
    font-size: 18px;
}
.print-btn {
    margin-top: 30px;
    background: #10b981;
    color: white;
    padding: 15px 30px;
    font-size: 18px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
}
@media print {
    .no-print { display: none; }
    body { background: white; }
}
</style>
</head>

<body>

<?php include 'committee_navbar.php'; ?>

<div class="container">

<h1>📊 Activity Financial Report</h1>

<div class="no-print">
<form method="GET">
    <label><strong>Select Activity:</strong></label>
    <select name="activity_id" onchange="this.form.submit()">
        <option value="">-- Select Activity --</option>
        <?php foreach ($activities as $act): ?>
        <option value="<?= $act['activity_id']; ?>" <?= ($activity_id == $act['activity_id']) ? 'selected' : ''; ?>>
            <?= htmlspecialchars($act['activity_name']); ?>
        </option>
        <?php endforeach; ?>
    </select>
</form>
</div>

<?php if ($activity_id > 0): ?>

<h2><?= htmlspecialchars($summary['activity_name']); ?></h2>

<div class="summary">
    <div class="summary-box">
        <h3>RM <?= number_format($summary['total_budget'],2); ?></h3>
        <p>💰 Total Budget</p>
    </div>
    <div class="summary-box" style="border-color:#dc2626;">
        <h3 style="color:#dc2626;">RM <?= number_format($summary['total_expense'],2); ?></h3>
        <p>💸 Total Expenses</p>
    </div>
    <div class="summary-box" style="border-color:#2563eb;">
        <h3 style="color:#2563eb;">RM <?= number_format($summary['total_income'],2); ?></h3>
        <p>💵 Total Income</p>
    </div>
    <div class="summary-box" style="border-color:#16a34a;">
        <h3>RM <?= number_format($summary['balance'],2); ?></h3>
        <p>⚖️ Final Balance</p>
    </div>
</div>

<?php if (!empty($category_breakdown)): ?>
<div class="breakdown">
<h2>💸 Expense Breakdown</h2>
<?php foreach ($category_breakdown as $cat => $amt): ?>
<div class="breakdown-card">
    <span><?= htmlspecialchars($cat); ?></span>
    <strong>RM <?= number_format($amt,2); ?></strong>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<h2>📋 Transaction Details</h2>

<table>
<thead>
<tr>
    <th>Date</th>
    <th>Type</th>
    <th>Category</th>
    <th>Description</th>
    <th>Amount (RM)</th>
    <th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach ($transactions as $t): ?>
<tr>
    <td><?= date('d M Y', strtotime($t['transaction_date'])); ?></td>
    <td class="type-<?= $t['transaction_type']; ?>">
        <?= strtoupper($t['transaction_type']); ?>
    </td>
    <td><?= htmlspecialchars($t['category']); ?></td>
    <td><?= htmlspecialchars($t['description']); ?></td>
    <td>
        <?= ($t['transaction_type']=='expense' ? '-' : '+'); ?>
        <?= number_format($t['amount'],2); ?>
    </td>
    <td><?= strtoupper($t['status']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<button class="print-btn no-print" onclick="window.print()">🖨️ Print Report</button>

<?php endif; ?>

</div>

</body>
</html>
