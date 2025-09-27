<?php
include '../includes/db.php';
include '../includes/functions.php';

$success = $error = null;

// Check if teacher session exists and has an active lecture
if (!isset($_SESSION['active_lecture_id']) || !is_teacher()) {
    $error = "No active class—teacher must be logged in and have an active lecture.";
} else {
    // Handle GET for URL/NFC (auto-mark with student_id)
    if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['student_id'])) {
        $student_id = $_GET['student_id'];
        $lecture_id = $_SESSION['active_lecture_id'];
        
        // Verify lecture is active
        $check_lecture = $pdo->prepare("SELECT a.class_id FROM lectures l JOIN assignments a ON l.assignment_id = a.id WHERE l.id = ? AND l.end_time IS NULL");
        $check_lecture->execute([$lecture_id]);
        $lecture_class = $check_lecture->fetchColumn();
        
        if (!$lecture_class) {
            $error = "Invalid or ended lecture";
        } else {
            // Get student's class
            $check_student = $pdo->prepare("SELECT class_id FROM students WHERE id = ?");
            $check_student->execute([$student_id]);
            $student_class = $check_student->fetchColumn();
            
            if (!$student_class) {
                $error = "Invalid student ID";
            } elseif ($student_class != $lecture_class) {
                $error = "Student not in this lecture's class";
            } else {
                // Check duplicate
                $check_duplicate = $pdo->prepare("SELECT id FROM attendances WHERE lecture_id = ? AND student_id = ?");
                $check_duplicate->execute([$lecture_id, $student_id]);
                if (!$check_duplicate->fetch()) {
                    $stmt = $pdo->prepare("INSERT INTO attendances (lecture_id, student_id) VALUES (?, ?)");
                    $stmt->execute([$lecture_id, $student_id]);
                    $success = "Attendance marked for student $student_id in lecture $lecture_id";
                    header("Refresh:2; url=../dashboard.php"); // Back to teacher's dashboard
                } else {
                    $error = "Already marked for this lecture";
                }
            }
        }
    }
}

// Optional: Keep GET form if manual needed (e.g., teacher enters student_id)
if ($_SERVER['REQUEST_METHOD'] == 'GET' && !isset($_GET['student_id'])) {
    // No action needed—form below handles manual input
}

include '../includes/header.php';
?>
<h1 class="text-2xl">Mark Attendance (URL-Based)</h1>
<?php if (isset($success)): ?><p class="text-green-500"><?php echo $success; ?></p><?php endif; ?>
<?php if (isset($error)): ?><p class="text-red-500"><?php echo $error; ?></p><?php endif; ?>
<p>Paste URL like ?student_id=5 to mark (teacher must be logged in and have active lecture).</p>
<!-- Optional manual form -->
<form method="GET" class="space-y-4">
    <input type="text" name="student_id" placeholder="Student ID" class="border p-2 w-full" required>
    <button type="submit" class="bg-blue-500 text-white p-2">Mark Manually</button>
</form>
<?php include '../includes/footer.php'; ?>