<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /auth/login.php");
    exit();
}
require_once __DIR__ . '/../config/db.php';

$attempt_id = $_GET['id'] ?? null;
if (!$attempt_id) {
    die("Invalid attempt ID");
}

$stmt = $conn->prepare("SELECT se.*, e.title, e.total_marks as max_score FROM student_exams se JOIN exams e ON se.exam_id = e.id WHERE se.id = ? AND se.student_id = ?");
$stmt->bind_param("ii", $attempt_id, $_SESSION['user_id']);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();

if (!$attempt || $attempt['status'] !== 'submitted') {
    die("Result not available");
}

// Get Breakdown
$stmt = $conn->prepare("SELECT q.question_text, sa.answer_text, sa.points_awarded, q.points, q.type FROM student_answers sa JOIN questions q ON sa.question_id = q.id WHERE sa.student_exam_id = ?");
$stmt->bind_param("i", $attempt_id);
$stmt->execute();
$answers = $stmt->get_result();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card">
    <div class="card-header bg-success text-white">
        <h2>Result: <?php echo htmlspecialchars($attempt['title']); ?></h2>
    </div>
    <div class="card-body">
        <h4 class="card-title">Score: <?php echo $attempt['score']; ?></h4>
        <p>Completed on: <?php echo $attempt['end_time']; ?></p>
        <hr>
        <h5>Details:</h5>
        <ul class="list-group">
            <?php while($ans = $answers->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?php echo htmlspecialchars($ans['question_text']); ?></strong>
                        <br>
                        <small>Your Answer: 
                            <?php 
                            if ($ans['type'] == 'single_choice' || $ans['type'] == 'true_false') {
                                // Fetch option text
                                $opt_id = intval($ans['answer_text']);
                                $opt_stmt = $conn->prepare("SELECT option_text FROM question_options WHERE id = ?");
                                $opt_stmt->bind_param("i", $opt_id);
                                $opt_stmt->execute();
                                $opt_res = $opt_stmt->get_result()->fetch_assoc();
                                echo $opt_res ? htmlspecialchars($opt_res['option_text']) : 'Invalid';
                            } elseif ($ans['type'] == 'multiple_choice') {
                                // Decode JSON
                                $ids = json_decode($ans['answer_text']);
                                if (is_array($ids) && count($ids) > 0) {
                                    $in = str_repeat('?,', count($ids) - 1) . '?';
                                    $opt_stmt = $conn->prepare("SELECT option_text FROM question_options WHERE id IN ($in)");
                                    $types = str_repeat('i', count($ids));
                                    $opt_stmt->bind_param($types, ...$ids);
                                    $opt_stmt->execute();
                                    $res = $opt_stmt->get_result();
                                    $texts = [];
                                    while($row = $res->fetch_assoc()) $texts[] = $row['option_text'];
                                    echo htmlspecialchars(implode(', ', $texts));
                                }
                            } else {
                                echo htmlspecialchars($ans['answer_text']);
                            }
                            ?>
                        </small>
                    </div>
                    <span class="badge bg-<?php echo $ans['points_awarded'] > 0 ? 'success' : 'danger'; ?> rounded-pill">
                        <?php echo $ans['points_awarded']; ?> / <?php echo $ans['points']; ?>
                    </span>
                </li>
            <?php endwhile; ?>
        </ul>
        <a href="/student/dashboard.php" class="btn btn-primary mt-3">Back to Dashboard</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
