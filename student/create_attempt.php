<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /auth/login.php");
    exit();
}
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $exam_id = $_POST['exam_id'];
    $student_id = $_SESSION['user_id'];

    // Check if already has an open attempt
    $stmt = $conn->prepare("SELECT id FROM student_exams WHERE student_id = ? AND exam_id = ? AND status = 'in_progress'");
    $stmt->bind_param("ii", $student_id, $exam_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "You already have an exam in progress.";
        // Redirect to it?
    } else {
        // Create new attempt
        $start_time = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO student_exams (student_id, exam_id, start_time, status) VALUES (?, ?, ?, 'in_progress')");
        $stmt->bind_param("iis", $student_id, $exam_id, $start_time);
        if ($stmt->execute()) {
             $attempt_id = $stmt->insert_id;
             header("Location: /student/take_exam.php?id=$attempt_id");
             exit();
        } else {
             die("Error starting exam");
        }
    }
}
?>
