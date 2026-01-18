<?php
session_start();
include 'dbconnect.php';

// ===== SECURITY CHECK =====
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: 01-login.php");
    exit();
}

$error_msg = "";
$success_msg = "";

// ===== UPDATE COMMITTEE STATUS =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['saveCommittee'])) {
    $new_status = $_POST['user_status'];
    $target_id  = $_POST['target_user_id'];

    $sql_update = "UPDATE user SET user_status = ? WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt, "si", $new_status, $target_id);

    if (mysqli_stmt_execute($stmt)) {
        $success_msg = "Committee status updated successfully.";
    } else {
        $error_msg = "Failed to update status.";
    }
    mysqli_stmt_close($stmt);
}

// ===== FETCH ALL COMMITTEE MEMBERS =====
$sql = "SELECT * FROM user WHERE user_role = 'committee' ORDER BY user_id";
$result = mysqli_query($conn, $sql);

$members = [];
while ($row = mysqli_fetch_assoc($result)) {
    $members[] = $row;
}

$total_members = count($members);

// ===== CURRENT INDEX (SWIPE) =====
$index = isset($_GET['index']) ? (int)$_GET['index'] : 0;

if ($index < 0) $index = 0;
if ($index >= $total_members) $index = $total_members - 1;

$member = $total_members > 0 ? $members[$index] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Committee Members</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f1ee;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        .card-header {
            background: #2d4a3e;
            color: white;
            padding: 25px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .main-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .info-table td:first-child {
            font-weight: bold;
            width: 200px;
            background: #f4f1ee;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-prev {
            background: #8c7b70;
            color: white;
        }

        .btn-next {
            background: #2d4a3e;
            color: white;
        }

        .btn-save {
            background: #4a7c6a;
            color: white;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .alert-error {
            background: #fef2f2;
            color: #c62828;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<?php include 'admin_navbar.php'; ?>

<div class="container">

    <div class="card-header">
        <h2>Committee Member</h2>

        <div>
            <?php if ($index > 0): ?>
                <a href="?index=<?php echo $index - 1; ?>">
                    <button class="btn btn-prev">← Previous</button>
                </a>
            <?php endif; ?>

            <?php if ($index < $total_members - 1): ?>
                <a href="?index=<?php echo $index + 1; ?>">
                    <button class="btn btn-next">Next →</button>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="main-content">

        <?php if ($success_msg): ?>
            <div class="alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <?php if ($member): ?>

            <table class="info-table">
                <tr>
                    <td>Full Name</td>
                    <td><?php echo htmlspecialchars($member['user_name']); ?></td>
                </tr>
                <tr>
                    <td>IC Number</td>
                    <td><?php echo htmlspecialchars($member['user_ic']); ?></td>
                </tr>
                <tr>
                    <td>Phone</td>
                    <td><?php echo htmlspecialchars($member['user_phone']); ?></td>
                </tr>
                <tr>
                    <td>Gender</td>
                    <td><?php echo htmlspecialchars($member['user_gender']); ?></td>
                </tr>
                <tr>
                    <td>Birthday</td>
                    <td><?php echo htmlspecialchars($member['user_birthday']); ?></td>
                </tr>
                <tr>
                    <td>Username</td>
                    <td><?php echo htmlspecialchars($member['user_username']); ?></td>
                </tr>
                <tr>
                    <td>Status</td>
                    <td><strong><?php echo strtoupper($member['user_status']); ?></strong></td>
                </tr>
            </table>

            <br>

            <form method="POST">
                <input type="hidden" name="target_user_id" value="<?php echo $member['user_id']; ?>">

                <label>
                    <input type="radio" name="user_status" value="active"
                        <?php if ($member['user_status'] == 'active') echo 'checked'; ?>>
                    Active
                </label>

                <label style="margin-left:20px;">
                    <input type="radio" name="user_status" value="inactive"
                        <?php if ($member['user_status'] == 'inactive') echo 'checked'; ?>>
                    Inactive
                </label>

                <br><br>

                <button type="submit" name="saveCommittee" class="btn btn-save">
                    Save Status
                </button>
            </form>

            <p style="margin-top:20px; font-size:0.9rem;">
                Member <?php echo $index + 1; ?> of <?php echo $total_members; ?>
            </p>

        <?php else: ?>
            <p>No committee members found.</p>
        <?php endif; ?>

    </div>
</div>

</body>
</html>