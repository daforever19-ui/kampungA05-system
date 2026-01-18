<?php
session_start();
include 'dbconnect.php';

if (!isset($_SESSION['villager_id'])) {
    header('Location: 01-login.php');
    exit();
}

include 'villagers_navbar.php';

$villager_id = $_SESSION['villager_id'];
$villager_name = $_SESSION['villager_name'] ?? '';

$sql = "SELECT * FROM issue_reporting WHERE villager_id='$villager_id' ORDER BY issue_id DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Issues - Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        h2, h3 {
            text-align: center;
            color: #2c3e50;
        }

        .table-container {
            max-width: 1100px;
            margin: 25px auto;
            background: #fff;
            padding: 30px 35px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }

        th, td {
            padding: 14px 10px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
            vertical-align: middle;
        }

        th {
            background: linear-gradient(135deg, #4169e1, #27408b);
            color: #fff;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        tr:hover {
            background: #f1f9f8;
        }

        img {
            border-radius: 8px;
            border: 1px solid #d0e6dd;
            transition: transform 0.3s ease;
        }

        img:hover {
            transform: scale(1.05);
        }

        .reject-reason {
            color: #c0392b;
            font-style: italic;
            font-size: 13px;
            margin-bottom: 5px;
            display: block;
        }

        .progress-wrapper {
            margin-top: 6px;
            text-align: left;
        }

        .progress-bar-bg {
            background: #e0e0e0;
            border-radius: 20px;
            height: 10px;
            width: 100%;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 20px;
            transition: width 0.6s ease;
        }

        .progress-text {
            font-size: 12px;
            margin-top: 4px;
            color: #555;
            font-style: italic;
        }

        .progress-note {
            font-style: italic;
            color: #34495e;
            font-size: 13px;
        }

        /* Status colors */
        .status-submitted { color: #7f8c8d; font-weight: bold; }      
        .status-approved { color: #27ae60; font-weight: bold; }    
        .status-in_progress { color: #f39c12; font-weight: bold; }       
        .status-resolved { color: #2980b9; font-weight: bold; }       
        .status-rejected { color: #c0392b; font-weight: bold; }       

        @media (max-width: 900px) {
            table, th, td { font-size: 12px; }
            img { width: 70px; }
        }

        @media (max-width: 600px) {
            .table-container { padding: 25px 15px; }
            h2, h3 { font-size: 20px; }
        }
    </style>
</head>
<body>
    <h2>Welcome, <?php echo htmlspecialchars($villager_name); ?></h2>
    <h3>Your Issues Dashboard</h3>

    <div class="table-container">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <table>
                <tr>
                    <th>Complaint ID</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Image</th>
                    <th>Status & Progress</th>
                    <th>Progress Notes</th>
                    <th>Expected Reply</th>
                    <th>Reject Reason / Resubmit</th>
                </tr>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <?php
                    $status = strtolower($row['current_status'] ?? 'submitted');

                    // Progress % for bar
                    switch ($status) {
                        case 'submitted': $progress = 10; break;
                        case 'approved': $progress = 40; break;
                        case 'in_progress': $progress = 70; break;
                        case 'resolved': $progress = 100; break;
                        case 'rejected': $progress = 100; break;
                        default: $progress = 0; break;
                    }

                    // Progress bar color
                    switch ($status) {
                        case 'rejected': $color = '#c0392b'; break;
                        case 'resolved': $color = '#2980b9'; break;
                        case 'approved': $color = '#27ae60'; break;
                        case 'in_progress': $color = '#f39c12'; break;
                        default: $color = '#7f8c8d'; break;
                    }

                    // Expected reply date
                    $expected_date = !empty($row['expected_reply_date']) ? date('d M Y', strtotime($row['expected_reply_date'])) : '-';
                    ?>
                    <tr>
                        <td><?php echo $row['issue_id']; ?></td>
                        <td><?php echo htmlspecialchars($row['issue_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                        <td>
                            <?php if (!empty($row['image']) && file_exists($row['image'])): ?>
                                <img src="<?php echo $row['image']; ?>" width="100">
                            <?php else: ?>
                                No Image
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong class="status-<?php echo $status; ?>">
                                <?php echo ucwords(str_replace('_',' ', $status)); ?>
                            </strong>
                            <div class="progress-wrapper">
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?php echo $progress; ?>%; background: <?php echo $color; ?>;"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                                echo !empty($row['progress_notes']) ? '<span class="progress-note">' . htmlspecialchars($row['progress_notes']) . '</span>' : '-';
                            ?>
                        </td>
                        <td>
                            <?php echo $expected_date; ?>
                        </td>
                        <td>
                            <?php 
                            if ($status === 'rejected') {
                                echo '<span class="reject-reason">' . htmlspecialchars($row['reject_reason']) . '</span>';
                                echo '<form action="04.09-villagers_resubmit_complaint.php" method="POST">
                                        <input type="hidden" name="issue_id" value="' . $row['issue_id'] . '">
                                        <input type="submit" value="Resubmit" class="resubmit-btn">
                                      </form>';
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p style="text-align:center; font-weight:bold; color:#2c3e50;">You haven't submitted any complaints yet.</p>
        <?php endif; ?>
    </div>
</body>
</html>