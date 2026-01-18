<?php
// ================================
// 04.10-villagers_feedback.php
// ================================

// Start output buffering
ob_start();

session_start();
include 'dbconnect.php';

// ===== SECURITY CHECK =====
if (!isset($_SESSION['villager_id'])) {
    header("Location: 01-login.php");
    exit();
}

$villager_id = $_SESSION['villager_id'];
$message = '';
$message_type = '';

// ===== GET ACTIVITY ID =====
$activity_id = isset($_REQUEST['activity_id']) ? mysqli_real_escape_string($conn, $_REQUEST['activity_id']) : '';

if (empty($activity_id)) {
    header("Location: 04.07-villagers_registered_activities.php");
    exit();
}

// ===== FETCH ACTIVITY =====
$activity_sql = "SELECT activity_name FROM activity WHERE activity_id='$activity_id'";
$activity_result = mysqli_query($conn, $activity_sql);
$activity = mysqli_fetch_assoc($activity_result);

if (!$activity) {
    die("Activity not found.");
}

// ===== CHECK EXISTING FEEDBACK =====
$check_sql = "SELECT * FROM feedback WHERE villager_id='$villager_id' AND activity_id='$activity_id'";
$check_result = mysqli_query($conn, $check_sql);
$existing_feedback = mysqli_fetch_assoc($check_result);

// ===== HANDLE FORM SUBMISSION =====
if (isset($_POST['submitFeedback'])) {
    $q1 = mysqli_real_escape_string($conn, $_POST['q1_meaningful']);
    $q2 = mysqli_real_escape_string($conn, $_POST['q2_organization']);
    $rating = mysqli_real_escape_string($conn, $_POST['rating']);
    $q4 = mysqli_real_escape_string($conn, $_POST['q4_recommend']);
    $feedback_text = mysqli_real_escape_string($conn, $_POST['feedback_text']);

    if ($existing_feedback) {
        $sql = "UPDATE feedback SET 
                    q1_meaningful='$q1',
                    q2_organization='$q2',
                    rating='$rating',
                    q4_recommend='$q4',
                    feedback_text='$feedback_text',
                    created_at=NOW()
                WHERE feedback_id='{$existing_feedback['feedback_id']}'";
    } else {
        $sql = "INSERT INTO feedback (activity_id, villager_id, feedback_text, rating, q1_meaningful, q2_organization, q4_recommend, created_at)
                VALUES ('$activity_id', '$villager_id', '$feedback_text', '$rating', '$q1', '$q2', '$q4', NOW())";
    }

    if (mysqli_query($conn, $sql)) {
        $message = "Thank you! Your feedback has been submitted successfully.";
        $message_type = "success";
        // Reload existing_feedback so the form shows updated values
        $existing_feedback = [
            'q1_meaningful' => $q1,
            'q2_organization' => $q2,
            'rating' => $rating,
            'q4_recommend' => $q4,
            'feedback_text' => $feedback_text
        ];
    } else {
        $message = "Error: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// ===== INCLUDE NAVBAR AFTER HEADER LOGIC =====
include 'villagers_navbar.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Give Feedback - <?= htmlspecialchars($activity['activity_name']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .feedback-container { max-width: 600px; margin: 0 auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { border-bottom: 2px solid #eee; padding-bottom: 10px; color: #333; }
        .form-group { margin-bottom: 20px; }
        .question-text { font-weight: bold; display: block; margin-bottom: 10px; }
        .rating-stars { display: flex; flex-direction: row-reverse; justify-content: flex-end; }
        .rating-stars input { display: none; }
        .rating-stars label { font-size: 30px; color: #ccc; cursor: pointer; }
        .rating-stars label:before { content: '★'; }
        .rating-stars input:checked~label, .rating-stars label:hover, .rating-stars label:hover~label { color: #f39c12; }
        textarea { width: 100%; height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { background-color: #27ae60; color: #fff; border: none; padding: 12px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        .btn-submit:hover { background-color: #2ecc71; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>

<body>
    <div class="feedback-container">
        <h2>Feedback for: <?= htmlspecialchars($activity['activity_name']); ?></h2>

        <?php if ($message != ''): ?>
            <div class="message <?= $message_type; ?>"><?= $message; ?></div>
        <?php endif; ?>

        <form method="POST">
            <!-- Q1 -->
            <div class="form-group">
                <span class="question-text">1. Was this activity meaningful?</span>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="q1-s<?= $i; ?>" name="q1_meaningful" value="<?= $i; ?>" required
                            <?= (isset($existing_feedback['q1_meaningful']) && $existing_feedback['q1_meaningful'] == $i) ? 'checked' : ''; ?>>
                        <label for="q1-s<?= $i; ?>"></label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Q2 -->
            <div class="form-group">
                <span class="question-text">2. How was the organization?</span>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="q2-s<?= $i; ?>" name="q2_organization" value="<?= $i; ?>" required
                            <?= (isset($existing_feedback['q2_organization']) && $existing_feedback['q2_organization'] == $i) ? 'checked' : ''; ?>>
                        <label for="q2-s<?= $i; ?>"></label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Q3 -->
            <div class="form-group">
                <span class="question-text">3. Overall satisfaction?</span>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="q3-s<?= $i; ?>" name="rating" value="<?= $i; ?>" required
                            <?= (isset($existing_feedback['rating']) && $existing_feedback['rating'] == $i) ? 'checked' : ''; ?>>
                        <label for="q3-s<?= $i; ?>"></label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Q4 -->
            <div class="form-group">
                <span class="question-text">4. Would you recommend this?</span>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="q4-s<?= $i; ?>" name="q4_recommend" value="<?= $i; ?>" required
                            <?= (isset($existing_feedback['q4_recommend']) && $existing_feedback['q4_recommend'] == $i) ? 'checked' : ''; ?>>
                        <label for="q4-s<?= $i; ?>"></label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Comments -->
            <div class="form-group">
                <span class="question-text">Comments:</span>
                <textarea name="feedback_text"><?= isset($existing_feedback['feedback_text']) ? htmlspecialchars($existing_feedback['feedback_text']) : ''; ?></textarea>
            </div>

            <button type="submit" name="submitFeedback" class="btn-submit">Submit Feedback</button>
        </form>
    </div>
</body>
</html>

<?php
// End output buffering
ob_end_flush();
?>