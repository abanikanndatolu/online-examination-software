<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit();
}
if ($_SESSION['role'] !== 'student') {
    header("Location: /admin/dashboard.php");
    exit();
}
require_once __DIR__ . '/../config/db.php';

// Get available exams
$stmt = $conn->prepare("SELECT * FROM exams WHERE status = 'open'");
$stmt->execute();
$available_exams = $stmt->get_result();

// Get my exams
$stmt = $conn->prepare("SELECT se.*, e.title FROM student_exams se JOIN exams e ON se.exam_id = e.id WHERE se.student_id = ? ORDER BY se.created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$my_exams = $stmt->get_result();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="display-5 text-primary">Student Dashboard</h1>
        <p class="lead">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">Available Exams</div>
            <div class="card-body">
                <div class="row">
                    <?php if($available_exams->num_rows > 0): ?>
                        <?php while($exam = $available_exams->fetch_assoc()): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100 border-light shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title text-primary"><?php echo htmlspecialchars($exam['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo htmlspecialchars($exam['description']); ?></p>
                                        <p class="mb-2"><i class="bi bi-clock"></i> Duration: <?php echo $exam['duration_minutes']; ?> mins</p>
                                        <form action="/student/create_attempt.php" method="POST">
                                            <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                            <button type="submit" class="btn btn-outline-primary w-100">Start Exam</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted text-center p-3">No exams available at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">Create Practice Exam</div>
            <div class="card-body d-flex justify-content-between align-items-center">
                <p class="mb-0">Create a custom exam with random questions for practice.</p>
                <a href="/student/create_custom_exam.php" class="btn btn-success">Create Custom Exam</a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">My Attempts</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php while($attempt = $my_exams->fetch_assoc()): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($attempt['title']); ?></h6>
                                <small><?php echo date('M d', strtotime($attempt['created_at'])); ?></small>
                            </div>
                            <p class="mb-1">
                                Status: 
                                <span class="badge bg-<?php echo $attempt['status'] == 'submitted' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($attempt['status']); ?>
                                </span>
                            </p>
                            <?php if($attempt['score'] !== null): ?>
                                <small>Score: <strong><?php echo $attempt['score']; ?></strong></small>
                            <?php endif; ?>
                            <div class="mt-2">
                                <?php if($attempt['status'] == 'in_progress'): ?>
                                    <a href="/student/take_exam.php?id=<?php echo $attempt['id']; ?>" class="btn btn-primary btn-sm w-100">Continue</a>
                                <?php elseif($attempt['status'] == 'submitted'): ?>
                                    <a href="/student/result.php?id=<?php echo $attempt['id']; ?>" class="btn btn-secondary btn-sm w-100">View Result</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
