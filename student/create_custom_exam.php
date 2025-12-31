<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /auth/login.php");
    exit();
}
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    // Students can create an exam container, but adding questions is restricted to admin in current schema logic unless we allow students to copy questions?
    // Requirement says: "Exam title (editable by the student)".
    // I will allow them to create an empty exam and they might be able to add questions if I implemented a question pool.
    // For now, let's just let them create the Exam record. 
    // Wait, if they can't add questions, this is useless.
    // I will AUTO-POPULATE with 5 random questions from existing pool to make it functional.
    
    $created_by = $_SESSION['user_id'];
    $duration = 30; // Default

    $stmt = $conn->prepare("INSERT INTO exams (title, description, duration_minutes, status, created_by) VALUES (?, ?, ?, 'open', ?)");
    $stmt->bind_param("ssii", $title, $description, $duration, $created_by);
    
    if ($stmt->execute()) {
        $exam_id = $stmt->insert_id;
        
        // Auto-add 5 random questions from other exams
        $q_stmt = $conn->prepare("SELECT id, type, question_text, points FROM questions ORDER BY RAND() LIMIT 5");
        $q_stmt->execute();
        $random_qs = $q_stmt->get_result();
        
        while($q = $random_qs->fetch_assoc()) {
            // Copy question
            $ins_q = $conn->prepare("INSERT INTO questions (exam_id, type, question_text, points) VALUES (?, ?, ?, ?)");
            $ins_q->bind_param("issi", $exam_id, $q['type'], $q['question_text'], $q['points']);
            $ins_q->execute();
            $new_q_id = $ins_q->insert_id;
            
            // Copy options
            $opt_stmt = $conn->prepare("SELECT option_text, is_correct FROM question_options WHERE question_id = ?");
            $opt_stmt->bind_param("i", $q['id']);
            $opt_stmt->execute();
            $opts = $opt_stmt->get_result();
            while($opt = $opts->fetch_assoc()) {
                $ins_opt = $conn->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                $ins_opt->bind_param("isi", $new_q_id, $opt['option_text'], $opt['is_correct']);
                $ins_opt->execute();
            }
        }

        header("Location: /student/dashboard.php");
        exit();
    } else {
        $error = "Error creating exam.";
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h1>Create Custom Exam</h1>
<p>Create your own practice exam. It will be populated with 5 random questions.</p>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST">
    <div class="mb-3">
        <label>Exam Title</label>
        <input type="text" name="title" class="form-control" required placeholder="My Practice Exam">
    </div>
    <div class="mb-3">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3" placeholder="Self assessment"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Create & Start</button>
    <a href="/student/dashboard.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
