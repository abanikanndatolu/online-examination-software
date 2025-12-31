<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /auth/login.php");
    exit();
}
require_once __DIR__ . '/../config/db.php';

$attempt_id = $_POST['attempt_id'] ?? $_GET['id'] ?? null;
if (!$attempt_id) {
    die("Invalid attempt ID");
}

// Verify ownership
$stmt = $conn->prepare("SELECT * FROM student_exams WHERE id = ? AND student_id = ?");
$stmt->bind_param("ii", $attempt_id, $_SESSION['user_id']);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();

if (!$attempt || $attempt['status'] !== 'in_progress') {
    // If already submitted, redirect to result
    if ($attempt && $attempt['status'] == 'submitted') {
        header("Location: /student/result.php?id=$attempt_id");
        exit();
    }
    die("Invalid attempt status");
}

// Process Answers
// Answers come in $_POST['answers'] array. Key is question_id.
// For radio/text: value is string/id.
// For checkbox: value is array of ids.

$answers = $_POST['answers'] ?? [];
$total_score = 0;

foreach ($answers as $q_id => $ans) {
    // Fetch question details for grading
    $q_stmt = $conn->prepare("SELECT * FROM questions WHERE id = ?");
    $q_stmt->bind_param("i", $q_id);
    $q_stmt->execute();
    $question = $q_stmt->get_result()->fetch_assoc();
    
    if (!$question) continue;

    $points_awarded = 0;
    $answer_text_stored = '';

    if ($question['type'] == 'single_choice' || $question['type'] == 'true_false') {
        $selected_opt_id = intval($ans);
        $answer_text_stored = $selected_opt_id; // Store ID
        
        // Check correctness
        $opt_stmt = $conn->prepare("SELECT is_correct FROM question_options WHERE id = ?");
        $opt_stmt->bind_param("i", $selected_opt_id);
        $opt_stmt->execute();
        $opt_res = $opt_stmt->get_result()->fetch_assoc();
        
        if ($opt_res && $opt_res['is_correct']) {
            $points_awarded = $question['points'];
        }
    } 
    elseif ($question['type'] == 'multiple_choice') {
        // ans is array of IDs
        if (is_array($ans)) {
            $selected_ids = array_map('intval', $ans);
            $answer_text_stored = json_encode($selected_ids);
            
            // Get all correct options for this question
            $corr_stmt = $conn->prepare("SELECT id FROM question_options WHERE question_id = ? AND is_correct = 1");
            $corr_stmt->bind_param("i", $q_id);
            $corr_stmt->execute();
            $correct_options = $corr_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $correct_ids = array_column($correct_options, 'id');
            
            // Strict grading: must match exactly
            sort($selected_ids);
            sort($correct_ids);
            
            if ($selected_ids == $correct_ids) {
                $points_awarded = $question['points'];
            }
        }
    }
    elseif ($question['type'] == 'short_answer' || $question['type'] == 'fill_blank') {
        $student_text = trim($ans);
        $answer_text_stored = $student_text;
        
        // Get correct answer
        $corr_stmt = $conn->prepare("SELECT option_text FROM question_options WHERE question_id = ? AND is_correct = 1");
        $corr_stmt->bind_param("i", $q_id);
        $corr_stmt->execute();
        $res = $corr_stmt->get_result()->fetch_assoc();
        
        if ($res && strcasecmp($student_text, $res['option_text']) == 0) {
             $points_awarded = $question['points'];
        }
    }

    $total_score += $points_awarded;

    // Save answer
    $ins_stmt = $conn->prepare("INSERT INTO student_answers (student_exam_id, question_id, answer_text, points_awarded) VALUES (?, ?, ?, ?)");
    $ins_stmt->bind_param("iisd", $attempt_id, $q_id, $answer_text_stored, $points_awarded);
    $ins_stmt->execute();
}

// Update Attempt Status
$end_time = date('Y-m-d H:i:s');
$up_stmt = $conn->prepare("UPDATE student_exams SET status = 'submitted', end_time = ?, score = ? WHERE id = ?");
$up_stmt->bind_param("sdi", $end_time, $total_score, $attempt_id);
$up_stmt->execute();

header("Location: /student/result.php?id=$attempt_id");
exit();
