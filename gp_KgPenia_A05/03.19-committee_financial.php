<?php
session_start();
include 'dbconnect.php';

// Handle Delete Action
if (isset($_GET['delete_id']) && isset($_GET['activity_id'])) {
    $delete_id = $_GET['delete_id'];
    $act_id = $_GET['activity_id'];
    $del_sql = "DELETE FROM activity_financial WHERE financial_id = ?";
    if ($stmt = mysqli_prepare($conn, $del_sql)) {
        mysqli_stmt_bind_param($stmt, "i", $delete_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: 03.19-committee_financial.php?activity_id=" . $act_id);
    exit();
}

$selected_activity_id = 0;
if (isset($_GET['activity_id'])) {
    $selected_activity_id = $_GET['activity_id'];
}

// Fetch Edit Data if edit_id is present
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $edit_sql = "SELECT * FROM activity_financial WHERE financial_id = ?";
    if ($stmt = mysqli_prepare($conn, $edit_sql)) {
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $edit_data = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
    }
}

// Handle Form Submission (Add OR Update)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_financial'])) {
    $activity_id = $_POST['activity_id'];
    $type = $_POST['transaction_type'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $amount = $_POST['amount'];
    $date = $_POST['transaction_date'];

    // File Upload Handling
    $proof_path = null;
    if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $filename = $_FILES['proof_file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $upload_dir = 'uploads/financial_proofs/';
            if (!is_dir($upload_dir))
                mkdir($upload_dir, 0777, true);

            $new_filename = uniqid() . "_proof." . $ext;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $destination)) {
                $proof_path = $destination;
            }
        }
    }

    // Check if Updating or Inserting
    if (!empty($_POST['update_financial_id'])) {
        // UPDATE Existing
        $update_id = $_POST['update_financial_id'];

        if ($proof_path) {
            // Update with new file
            $sql = "UPDATE activity_financial 
                    SET transaction_type=?, category=?, description=?, amount=?, transaction_date=?, status='pending', review_note=NULL, proof_file=? 
                    WHERE financial_id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssdsii", $type, $category, $description, $amount, $date, $proof_path, $update_id);
        } else {
            // Update without changing file
            $sql = "UPDATE activity_financial 
                    SET transaction_type=?, category=?, description=?, amount=?, transaction_date=?, status='pending', review_note=NULL 
                    WHERE financial_id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssdsi", $type, $category, $description, $amount, $date, $update_id);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {
        // INSERT New
        $sql = "INSERT INTO activity_financial (activity_id, transaction_type, category, description, amount, transaction_date, proof_file) VALUES (?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "isssdss", $activity_id, $type, $category, $description, $amount, $date, $proof_path);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: 03.19-committee_financial.php?activity_id=" . $activity_id);
    exit();
}

// Fetch Activities
$activities = [];
$act_sql = "SELECT activity_id, activity_name FROM activity ORDER BY activity_id DESC";
$act_res = mysqli_query($conn, $act_sql);
while ($row = mysqli_fetch_assoc($act_res)) {
    $activities[] = $row;
}

$financial_entries = [];
$financial_summary = ['total_budget' => 0, 'total_expense' => 0, 'total_income' => 0, 'balance' => 0];
$category_breakdown = [];

if ($selected_activity_id > 0) {
    // Calculate financial summary
    $summary_sql = "SELECT 
                        a.activity_name,
                        COALESCE(SUM(CASE WHEN af.transaction_type = 'budget' THEN af.amount ELSE 0 END), 0) as total_budget,
                        COALESCE(SUM(CASE WHEN af.transaction_type = 'expense' THEN af.amount ELSE 0 END), 0) as total_expense,
                        COALESCE(SUM(CASE WHEN af.transaction_type = 'income' THEN af.amount ELSE 0 END), 0) as total_income
                    FROM activity a 
                    LEFT JOIN activity_financial af ON a.activity_id = af.activity_id
                    WHERE a.activity_id = $selected_activity_id
                    GROUP BY a.activity_id, a.activity_name";
    $summary_res = mysqli_query($conn, $summary_sql);
    $financial_summary = mysqli_fetch_assoc($summary_res);

    // Calculate balance
    if ($financial_summary) {
        $financial_summary['balance'] = $financial_summary['total_budget'] + $financial_summary['total_income'] - $financial_summary['total_expense'];
    }

    // Fetch all financial entries
    $entries_sql = "SELECT * FROM activity_financial WHERE activity_id = $selected_activity_id ORDER BY transaction_date DESC, created_at DESC";
    $entries_res = mysqli_query($conn, $entries_sql);
    while ($row = mysqli_fetch_assoc($entries_res)) {
        $financial_entries[] = $row;
    }

    // Calculate category breakdown
    foreach ($financial_entries as $entry) {
        if ($entry['transaction_type'] == 'expense') {
            if (!isset($category_breakdown[$entry['category']]))
                $category_breakdown[$entry['category']] = 0;
            $category_breakdown[$entry['category']] += $entry['amount'];
        }
    }
    arsort($category_breakdown);
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Activity Financial Management</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            padding: 20px;
            background: #f0f2f5;
            min-height: 100vh;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #2c3e50;
            border-bottom: 4px solid #3498db;
            padding-bottom: 15px;
            margin-bottom: 25px;
            font-size: 28px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            color: #333;
            font-size: 18px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #ccc;
            border-radius: 10px;
            font-size: 18px;
            transition: 0.3s;
            background: #fff;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
        }

        button {
            background: #27ae60;
            color: white;
            border: none;
            padding: 20px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 22px;
            width: 100%;
            transition: 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        button:hover {
            background: #219150;
            transform: scale(1.02);
        }

        .financial-summary-card {
            background: white;
            border: 2px solid #3498db;
            color: #333;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .summary-item {
            text-align: center;
            background: #eaf6ff;
            padding: 20px;
            border-radius: 10px;
        }

        .summary-value {
            font-size: 32px;
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
        }

        .summary-label {
            font-size: 16px;
            text-transform: uppercase;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            font-size: 18px;
        }

        th,
        td {
            padding: 15px;
            border-bottom: 2px solid #eee;
            text-align: left;
        }

        th {
            background: #3498db;
            color: white;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .type-budget {
            color: #27ae60;
            font-weight: bold;
            background: #e8f8f5;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .type-expense {
            color: #c0392b;
            font-weight: bold;
            background: #fdedec;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .type-income {
            color: #2980b9;
            font-weight: bold;
            background: #ebf5fb;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .action-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 16px;
            display: inline-block;
            margin-right: 5px;
            color: white;
        }

        .delete-btn {
            background: #e74c3c;
        }

        .edit-btn {
            background: #f39c12;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .breakdown-section {
            background: #fff;
            border: 2px solid #eee;
            padding: 20px;
            border-radius: 15px;
            margin: 30px 0;
        }

        .breakdown-card {
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #ddd;
            background: #fafafa;
        }

        .breakdown-category {
            font-size: 18px;
            color: #555;
        }

        .breakdown-amount {
            font-size: 24px;
            font-weight: bold;
        }

        .filter-section {
            margin: 30px 0;
            text-align: center;
        }

        .filter-btn {
            display: inline-block;
            width: auto;
            padding: 15px 25px;
            margin: 5px;
            font-size: 18px;
            background: white;
            border: 2px solid #3498db;
            color: #3498db;
            border-radius: 30px;
        }

        .filter-btn.active {
            background: #3498db;
            color: white;
        }
    </style>
</head>

<body>
    <?php include 'committee_navbar.php'; ?>

    <div class="container">
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="border: none;">💰 Activity Money Tracker</h2>
            <p style="color: #666; font-size: 18px;">Simple way to manage your activity funds.</p>
        </div>

        <!-- Activity Selection -->
        <div
            style="background: #eaf6ff; padding: 25px; border-radius: 15px; margin-bottom: 30px; border: 2px solid #bce0fd;">
            <form method="GET" action="">
                <label>📂 Select Activity:</label>
                <select name="activity_id" onchange="this.form.submit()" style="font-weight: bold;">
                    <option value="">-- Click here to choose Activity --</option>
                    <?php foreach ($activities as $act): ?>
                        <option value="<?php echo $act['activity_id']; ?>" <?php echo ($selected_activity_id == $act['activity_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($act['activity_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($selected_activity_id > 0): ?>
            <!-- Financial Summary Dashboard -->
            <div class="financial-summary-card">
                <div class="summary-item">
                    <span class="summary-value">RM
                        <?php echo number_format($financial_summary['total_budget'], 2); ?></span>
                    <span class="summary-label">💰 My Budget</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value" style="color: #c0392b;">RM
                        <?php echo number_format($financial_summary['total_expense'], 2); ?></span>
                    <span class="summary-label">💸 Money Spent</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value" style="color: #27ae60;">RM
                        <?php echo number_format($financial_summary['total_income'], 2); ?></span>
                    <span class="summary-label">💵 Extra Income</span>
                </div>
                <div class="summary-item" style="background: #fdfefe; border: 2px solid #2ecc71;">
                    <span class="summary-value">RM <?php echo number_format($financial_summary['balance'], 2); ?></span>
                    <span class="summary-label">⚖️ Money Left (Balance)</span>
                </div>
            </div>

            <!-- Budget Usage Bar -->
            <?php
            $usage_percent = 0;
            if ($financial_summary['total_budget'] > 0) {
                $usage_percent = ($financial_summary['total_expense'] / $financial_summary['total_budget']) * 100;
            }
            $bar_color = '#27ae60'; // Green
            if ($usage_percent > 100)
                $bar_color = '#c0392b'; // Red
            elseif ($usage_percent > 80)
                $bar_color = '#f39c12'; // Orange
            ?>
            <div
                style="background: white; padding: 25px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #ddd;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span style="font-weight: bold; color: #555; font-size: 18px;">📊 Budget Used:</span>
                    <span
                        style="font-weight: bold; color: <?php echo $bar_color; ?>; font-size: 18px;"><?php echo number_format($usage_percent, 1); ?>%</span>
                </div>
                <div
                    style="background: #ecf0f1; border-radius: 10px; height: 30px; overflow: hidden; border: 1px solid #ccc;">
                    <div
                        style="background: <?php echo $bar_color; ?>; width: <?php echo min($usage_percent, 100); ?>%; height: 100%; transition: width 0.5s;">
                    </div>
                </div>
            </div>

            <!-- Add/Edit Transaction Form -->
            <form method="POST" id="financialForm" enctype="multipart/form-data"
                style="background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border-top: 5px solid <?php echo $edit_data ? '#f39c12' : '#3498db'; ?>;">

                <h3 style="margin-top: 0; color: #2c3e50; font-size: 24px; margin-bottom: 20px;">
                    <?php echo $edit_data ? '✏️ Edit Record (Correct & Resubmit)' : '➕ Add Record (Money In/Out)'; ?>
                </h3>

                <input type="hidden" name="activity_id" value="<?php echo $selected_activity_id; ?>">
                <input type="hidden" name="update_financial_id" value="<?php echo $edit_data['financial_id'] ?? ''; ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label>1. What kind of money is this?</label>
                        <select name="transaction_type" id="transactionType" required style="font-weight: bold;">
                            <option value="">-- Tap to Select --</option>
                            <option value="budget" <?php if (($edit_data['transaction_type'] ?? '') == 'budget')
                                echo 'selected'; ?>>💰 Budget (Starting Money)</option>
                            <option value="expense" <?php if (($edit_data['transaction_type'] ?? '') == 'expense')
                                echo 'selected'; ?>>💸 Expense (Spending Money)</option>
                            <option value="income" <?php if (($edit_data['transaction_type'] ?? '') == 'income')
                                echo 'selected'; ?>>💵 Income (Money Received)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>2. What Category?</label>
                        <!-- PHP Pre-filled for JS to pick up -->
                        <input type="hidden" id="preselectedCategory" value="<?php echo $edit_data['category'] ?? ''; ?>">
                        <select name="category" id="categorySelect" required>
                            <option value="">← Select Type in Step 1 First</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>3. How much? (RM)</label>
                        <input type="number" step="0.01" name="amount" placeholder="e.g. 150" required
                            value="<?php echo $edit_data['amount'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>4. When?</label>
                        <input type="date" name="transaction_date"
                            value="<?php echo $edit_data['transaction_date'] ?? date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>5. Receipt/Proof (Optional but Recommended)</label>
                    <input type="file" name="proof_file" accept=".jpg, .jpeg, .png, .pdf" style="padding: 10px;">
                    <?php if (!empty($edit_data['proof_file'])): ?>
                        <div style="margin-top: 5px;">
                            <a href="<?php echo $edit_data['proof_file']; ?>" target="_blank" style="color: #3498db;">📄 View Current Proof</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>6. Notes (Optional)</label>
                    <textarea name="description" rows="2" placeholder="Write simple note here..."
                        style="font-size: 18px;"><?php echo htmlspecialchars($edit_data['description'] ?? ''); ?></textarea>
                </div>

                <?php if ($edit_data): ?>
                    <button type="submit" name="save_financial" style="background: #f39c12;">🔄 UPDATE & RESUBMIT</button>
                    <a href="03.19-committee_financial.php?activity_id=<?php echo $selected_activity_id; ?>"
                        style="display:block; text-align:center; margin-top:10px; color:#555;">Cancel Edit</a>
                <?php else: ?>
                    <button type="submit" name="save_financial">✅ SAVE RECORD</button>
                <?php endif; ?>
            </form>

            <hr style="margin: 40px 0; border: 0; border-top: 2px solid #eee;">

            <!-- Breakdown & Filters -->
            <?php if (count($financial_entries) > 0): ?>
                <?php if (count($category_breakdown) > 0): ?>
                    <div class="breakdown-section">
                        <h3 style="color: #ef4444; margin: 0 0 15px 0;">💸 Expense Breakdown</h3>
                        <div class="breakdown-grid">
                            <?php foreach ($category_breakdown as $category => $amount): ?>
                                <div class="breakdown-card" style="border-left-color: #ef4444;">
                                    <div class="breakdown-category"><?php echo htmlspecialchars($category); ?></div>
                                    <div class="breakdown-amount" style="color: #ef4444;">RM <?php echo number_format($amount, 2); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <h2>📋 Financial Transactions</h2>

            <div class="filter-section">
                <button class="filter-btn active" onclick="filterTransactions('all')">📊 Show All</button>
                <button class="filter-btn" onclick="filterTransactions('budget')">💰 Budget Only</button>
                <button class="filter-btn" onclick="filterTransactions('expense')">💸 Expenses Only</button>
                <button class="filter-btn" onclick="filterTransactions('income')">💵 Income Only</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount (RM)</th>
                        <th>Proof</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="transactionTable">
                    <?php if (count($financial_entries) > 0): ?>
                        <?php foreach ($financial_entries as $entry): ?>
                            <tr data-type="<?php echo $entry['transaction_type']; ?>">
                                <td><?php echo date('d M Y', strtotime($entry['transaction_date'])); ?></td>
                                <td>
                                    <span
                                        class="<?php echo ($entry['transaction_type'] == 'expense' ? 'type-expense' : ($entry['transaction_type'] == 'budget' ? 'type-budget' : 'type-income')); ?>">
                                        <?php echo strtoupper($entry['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($entry['category']); ?></td>
                                <td><?php echo htmlspecialchars($entry['description']); ?></td>
                                <td style="font-weight: bold;">
                                    <?php
                                    if ($entry['transaction_type'] == 'expense')
                                        echo '<span style="color: #ef4444;">-' . number_format($entry['amount'], 2) . '</span>';
                                    elseif ($entry['transaction_type'] == 'income')
                                        echo '<span style="color: #3b82f6;">+' . number_format($entry['amount'], 2) . '</span>';
                                    else
                                        echo '<span style="color: #10b981;">' . number_format($entry['amount'], 2) . '</span>';
                                    ?>
                                </td>
                                <td>
                                    <?php if (!empty($entry['proof_file'])): ?>
                                        <a href="<?php echo $entry['proof_file']; ?>" target="_blank" style="text-decoration:none; font-size:20px;" title="View Proof">📎</a>
                                    <?php else: ?>
                                        <span style="color:#ccc;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status = $entry['status'] ?? 'pending';
                                    $statusColor = 'orange';
                                    if ($status == 'verified')
                                        $statusColor = 'green';
                                    if ($status == 'rejected')
                                        $statusColor = 'red';
                                    ?>
                                    <strong
                                        style="color: <?php echo $statusColor; ?>; text-transform: uppercase;"><?php echo $status; ?></strong>
                                    <?php if ($status == 'rejected' && !empty($entry['review_note'])): ?>
                                        <div
                                            style="color: red; font-size: 14px; margin-top: 5px; background: #fee; padding: 5px; border-radius: 5px;">
                                            ⚠️ Reason: <?php echo htmlspecialchars($entry['review_note']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status == 'rejected'): ?>
                                        <a href="?activity_id=<?php echo $selected_activity_id; ?>&edit_id=<?php echo $entry['financial_id']; ?>#financialForm"
                                            class="action-btn edit-btn">✏️ Edit & Resubmit</a>
                                    <?php endif; ?>

                                    <a href="?activity_id=<?php echo $selected_activity_id; ?>&delete_id=<?php echo $entry['financial_id']; ?>"
                                        class="action-btn delete-btn" onclick="return confirm('Confirm Delete?')">🗑️ Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No entries found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div style="margin-top: 30px; text-align: center;">
            <a href="03.18-committee_generate_report.php"
                style="color: #667eea; text-decoration: none; font-weight: bold;">← Back to Final Report</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const categories = {
                budget: ['Initial Budget', 'Government Grant', 'Community Fund', 'Sponsorship', 'Other Budget'],
                expense: [
                    '🍽️ Food & Drinks', '🚗 Transportation', '🔧 Equipment & Tools', '📋 Materials & Supplies',
                    '👕 Uniforms & Clothing', '🏠 Venue Rental', '📢 Promotion & Advertising', '🎁 Gifts & Prizes',
                    '⚡ Utilities (Electric/Water)', '👷 Labor & Services', '🎵 Entertainment',
                    '📝 Printing & Documentation', '🚑 Safety & First Aid', '🧹 Cleaning Supplies',
                    '📞 Communication', '🔄 Other Expenses'
                ],
                income: [
                    '💰 Donations', '🎟️ Ticket Sales', '🍜 Food Sales', '🎪 Fundraising Event',
                    '🏪 Stall Rental', '🎁 Sponsorship', '♻️ Recycling Income', '💵 Other Income'
                ]
            };

            const transactionType = document.getElementById('transactionType');
            const categorySelect = document.getElementById('categorySelect');
            const preselectedCategory = document.getElementById('preselectedCategory') ? document.getElementById('preselectedCategory').value : '';

            if (transactionType && categorySelect) {
                transactionType.addEventListener('change', () => updateCategories());

                function updateCategories() {
                    const type = transactionType.value;
                    categorySelect.innerHTML = '';

                    if (type && categories[type]) {
                        const defaultOption = document.createElement('option');
                        defaultOption.value = "";
                        defaultOption.textContent = "-- Select Category --";
                        categorySelect.appendChild(defaultOption);

                        categories[type].forEach(cat => {
                            const option = document.createElement('option');
                            option.value = cat;
                            option.textContent = cat;
                            if (cat === preselectedCategory) {
                                option.selected = true;
                            }
                            categorySelect.appendChild(option);
                        });
                    } else {
                        const option = document.createElement('option');
                        option.value = "";
                        option.textContent = "← Select Transaction Type First";
                        categorySelect.appendChild(option);
                    }
                }
                // Initial call to populate if we are in Edit mode
                updateCategories();
            }

            // Filter Buttons Logic
            window.filterTransactions = function (type) {
                const rows = document.querySelectorAll('#transactionTable tr[data-type]');
                const buttons = document.querySelectorAll('.filter-btn');

                buttons.forEach(btn => btn.classList.remove('active'));
                const clickedBtn = Array.from(buttons).find(b => b.textContent.toLowerCase().includes(type) || (type === 'all' && b.textContent.includes('Show All')));
                if (clickedBtn) clickedBtn.classList.add('active');

                rows.forEach(row => {
                    if (type === 'all' || row.getAttribute('data-type') === type) row.style.display = '';
                    else row.style.display = 'none';
                });
            };
        });
    </script>
</body>

</html>