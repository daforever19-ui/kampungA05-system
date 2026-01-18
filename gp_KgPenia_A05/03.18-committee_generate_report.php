<?php
session_start();
include 'dbconnect.php';
include 'committee_navbar.php';

// Handle Form Submission for New Report
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_report'])) {
    $activity_id = $_POST['activity_id'];
    $objective = $_POST['objective'];
    $status = $_POST['status'];
    $comments = $_POST['comments'];

    $insert_sql = "INSERT INTO final_reports (activity_id, objective, status, comments) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($stmt, "isss", $activity_id, $objective, $status, $comments);
    
    if (mysqli_stmt_execute($stmt)) {
        $success_msg = "Final report objective added successfully.";
    } else {
        $error_msg = "Error: " . mysqli_error($conn);
    }
}

// Fetch Activities for the Dropdown
$activities_res = mysqli_query($conn, "SELECT * FROM activity");

// Handle pre-selected activity from GET
$selected_activity_id = isset($_GET['activity_id']) ? intval($_GET['activity_id']) : 0;
$feedback_summary = null;

if ($selected_activity_id > 0) {
    $summary_sql = "SELECT a.activity_name, AVG(f.q1_meaningful) as a1, AVG(f.q2_organization) as a2, AVG(f.rating) as a3, AVG(f.q4_recommend) as a4, COUNT(f.feedback_id) as total
                    FROM activity a LEFT JOIN feedback f ON a.activity_id = f.activity_id
                    WHERE a.activity_id = $selected_activity_id
                    GROUP BY a.activity_id";
    $summary_res = mysqli_query($conn, $summary_sql);
    $feedback_summary = mysqli_fetch_assoc($summary_res);
}

// Fetch existing reports
$reports_sql = "SELECT r.*, a.activity_name FROM final_reports r 
                JOIN activity a ON r.activity_id = a.activity_id 
                ORDER BY r.updated_at DESC";
$reports_res = mysqli_query($conn, $reports_sql);
?>

<html>
<head>
    <title>Final Committee Report</title>
    <style>
:root{
    --emerald-deep:#0f3d32;
    --emerald-light:#1b4d3e;
    --gold:#c5a059;
    --gold-soft:#e6d5b8;
    --ivory:#fcfbf8;
    --shadow:0 10px 30px rgba(15,61,50,.12);
    --radius:14px;
}

/* ===== PAGE ===== */
body{
    font-family:'Segoe UI',sans-serif;
    padding:20px;
    background:var(--ivory);
    color:#1f2937;
}

.container{
    max-width:900px;
    margin:auto;
    background:#fff;
    padding:32px;
    border-radius:var(--radius);
    box-shadow:var(--shadow);
}

/* ===== HEADINGS ===== */
h2{
    color:var(--emerald-deep);
    border-bottom:3px solid var(--gold);
    padding-bottom:10px;
    margin-bottom:22px;
}

/* ===== FORMS ===== */
.form-group{ margin-bottom:18px; }

label{
    display:block;
    font-weight:600;
    margin-bottom:6px;
    color:var(--emerald-light);
}

input,select,textarea{
    width:100%;
    padding:10px 12px;
    border:1.5px solid #d1d5db;
    border-radius:10px;
    font-size:14px;
}
input:focus,select:focus,textarea:focus{
    outline:none;
    border-color:var(--emerald-light);
}

/* ===== BUTTONS ===== */
button{
    background:var(--emerald-light);
    color:#fff;
    border:none;
    padding:12px 22px;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
    transition:.2s;
}
button:hover{
    background:var(--emerald-deep);
}

/* ===== TABLE ===== */
table{
    width:100%;
    border-collapse:collapse;
    margin-top:28px;
    font-size:14px;
}

th,td{
    padding:12px 14px;
    border:1px solid #e5e7eb;
}

th{
    background:var(--emerald-deep);
    color:#fff;
    text-align:left;
}

tr:nth-child(even){
    background:#f9fafb;
}

/* ===== STATUS ===== */
.status-achieved{ color:#16a34a; font-weight:600; }
.status-partially{ color:#d97706; font-weight:600; }
.status-not{ color:#dc2626; font-weight:600; }

/* ===== ALERTS ===== */
.alert{
    padding:15px 18px;
    border-radius:12px;
    margin-bottom:22px;
    font-size:14px;
}
.alert-success{
    background:#ecfdf5;
    color:#065f46;
    border:1px solid #a7f3d0;
}
.alert-error{
    background:#fef2f2;
    color:#991b1b;
    border:1px solid #fecaca;
}

/* ===== FEEDBACK SUMMARY ===== */
.feedback-summary-card{
    background:#fff;
    border:2px solid var(--gold-soft);
    padding:22px;
    border-radius:var(--radius);
    margin-bottom:30px;
    display:flex;
    justify-content:space-around;
    flex-wrap:wrap;
    gap:20px;
}

.summary-item{
    text-align:center;
    min-width:120px;
}

.summary-value{
    font-size:26px;
    font-weight:700;
    color:var(--emerald-deep);
    display:block;
}

.summary-label{
    font-size:12px;
    color:#6b7280;
    text-transform:uppercase;
}
</style>

</head>
<body>

    <div class="container">
        <h2>Final Committee Report</h2>

        <?php if (isset($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        <?php if (isset($error_msg)): ?>
            <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <!-- Feedback Summary if Activity Selected -->
        <?php if ($feedback_summary): ?>
            <div class="feedback-summary-card">
                <div style="width: 100%; border-bottom: 1px solid #bbf7d0; padding-bottom: 10px; margin-bottom: 10px;">
                    <h4 style="margin: 0; color: #006d5b;">Feedback Summary: <?php echo htmlspecialchars($feedback_summary['activity_name']); ?></h4>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?php echo number_format($feedback_summary['a1'] ?? 0, 1); ?>/5</span>
                    <span class="summary-label">Meaningful</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?php echo number_format($feedback_summary['a2'] ?? 0, 1); ?>/5</span>
                    <span class="summary-label">Organization</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?php echo number_format($feedback_summary['a3'] ?? 0, 1); ?>/5</span>
                    <span class="summary-label">Satisfaction</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?php echo number_format($feedback_summary['a4'] ?? 0, 1); ?>/5</span>
                    <span class="summary-label">Recommend</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?php echo $feedback_summary['total'] ?? 0; ?></span>
                    <span class="summary-label">Total Feedbacks</span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form to Add New Report Entry -->
        <form method="POST">
            <div class="form-group">
                <label>Select Activity:</label>
                <select name="activity_id" required onchange="location.href='03.18-committee_generate_report.php?activity_id=' + this.value">
                    <option value="">-- Choose Activity --</option>
                    <?php while($row = mysqli_fetch_assoc($activities_res)): ?>
                        <option value="<?php echo $row['activity_id']; ?>" <?php echo ($selected_activity_id == $row['activity_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($row['activity_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Objective:</label>
                <textarea name="objective" rows="3" required placeholder="Describe the objective..."></textarea>
            </div>
            <div class="form-group">
                <label>Status:</label>
                <select name="status" required>
                    <option value="Not Achieved">Not Achieved</option>
                    <option value="Partially Achieved">Partially Achieved</option>
                    <option value="Achieved">Achieved</option>
                </select>
            </div>
            <div class="form-group">
                <label>Comments:</label>
                <textarea name="comments" rows="3" placeholder="Additional comments..."></textarea>
            </div>
            <button type="submit" name="add_report">Submit Objective</button>
        </form>

        <hr style="margin: 40px 0; border: 0; border-top: 1px solid #eee;">

        <h2>Achieved Objectives Overview</h2>
        <table>
            <thead>
                <tr>
                    <th>Activity</th>
                    <th>Objective</th>
                    <th>Status</th>
                    <th>Comments</th>
                    <th>Last Updated</th>
                    <th>Print</th> <!-- NEW -->
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($reports_res) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($reports_res)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['activity_name']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($row['objective'])); ?></td>
                            <td>
                                <?php 
                                $statusClass = '';
                                if ($row['status'] == 'Achieved') $statusClass = 'status-achieved';
                                elseif ($row['status'] == 'Partially Achieved') $statusClass = 'status-partially';
                                else $statusClass = 'status-not';
                                ?>
                                <span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($row['comments'])); ?></td>
                            <td><?php echo $row['updated_at']; ?></td>
                            <!-- NEW: Print button -->
                            <td>
                                <button type="button" onclick="printActivity('<?php echo htmlspecialchars($row['activity_name']); ?>','<?php echo nl2br(addslashes($row['objective'])); ?>','<?php echo htmlspecialchars($row['status']); ?>','<?php echo nl2br(addslashes($row['comments'])); ?>','<?php echo date('Y-m-d H:i:s', strtotime($row['updated_at'])); ?>')">🖨️ Print</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center;">No final reports found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<script>
function printActivity(name, objective, status, comments, updatedAt) {
    const printWindow = window.open('', '', 'height=700,width=900');
    printWindow.document.write('<html><head><title>Final Report</title>');
    printWindow.document.write('<style>body{font-family:Arial,sans-serif;padding:20px;} h2{color:#0f3d32;} p{margin:10px 0;}</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write('<h2>' + name + '</h2>');
    printWindow.document.write('<p><strong>Objective:</strong><br>' + objective + '</p>');
    printWindow.document.write('<p><strong>Status:</strong> ' + status + '</p>');
    printWindow.document.write('<p><strong>Comments:</strong><br>' + comments + '</p>');
    printWindow.document.write('<p><strong>Last Updated:</strong> ' + updatedAt + '</p>');
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}
</script>

</body>
</html>
