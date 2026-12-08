<?php
require __DIR__ . '/config.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? 'Other';
    $city = trim($_POST['city'] ?? '');
    $dob = $_POST['date_of_birth'] ?? null;
    $courseId = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);

    if ($name === '') $errors[] = 'Student name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $gender = 'Other';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO students (full_name, email, phone, date_of_birth, gender, city)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $phone ?: null, $dob ?: null, $gender, $city ?: null]);
            $studentId = (int)$pdo->lastInsertId();

            if ($courseId) {
                $enroll = $pdo->prepare(
                    'INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)'
                );
                $enroll->execute([$studentId, $courseId]);
            }
            $pdo->commit();
            $success = 'Student added successfully.';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getCode() === '23000'
                ? 'This email is already registered, or the selected course is invalid.'
                : 'Could not save the student. Check your database tables.';
        }
    }
}

if (isset($_GET['delete'])) {
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare('DELETE FROM students WHERE student_id = ?');
        $stmt->execute([$id]);
    }
    header('Location: index.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) $success = 'Student deleted.';

$courses = $pdo->query('SELECT course_id, course_name FROM courses ORDER BY course_name')->fetchAll();
$students = $pdo->query(
    'SELECT s.student_id, s.full_name, s.email, s.phone, s.city,
            GROUP_CONCAT(c.course_name ORDER BY c.course_name SEPARATOR ", ") AS courses
     FROM students s
     LEFT JOIN enrollments e ON e.student_id = s.student_id
     LEFT JOIN courses c ON c.course_id = e.course_id
     GROUP BY s.student_id
     ORDER BY s.created_at DESC'
)->fetchAll();
$totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalCourses = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Database</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="brand-mark">S</span><span>Student<span class="muted-brand">Desk</span></span></div>
  <span class="top-label">DATABASE MANAGEMENT</span>
</header>

<main class="wrap">
  <section class="hero">
    <div>
      <p class="eyebrow">STUDENT INFORMATION SYSTEM</p>
      <h1>Student Database</h1>
      <p class="subhead">Manage student records, courses and enrollments in one place.</p>
    </div>
    <div class="hero-chip"><span class="live-dot"></span> MySQL connected</div>
  </section>

  <?php if ($success): ?><div class="alert success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php foreach ($errors as $error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endforeach; ?>

  <section class="stats">
    <article class="stat-card"><span class="stat-label">TOTAL STUDENTS</span><strong><?= $totalStudents ?></strong><span class="stat-note">Registered records</span></article>
    <article class="stat-card"><span class="stat-label">AVAILABLE COURSES</span><strong><?= $totalCourses ?></strong><span class="stat-note">Courses in database</span></article>
  </section>

  <section class="content-grid">
    <section class="panel form-panel">
      <div class="panel-heading"><div><p class="eyebrow">NEW RECORD</p><h2>Add student</h2></div><span class="plus">+</span></div>
      <form method="post" action="index.php">
        <label>Full name <input name="full_name" placeholder="e.g. Rahul Patel" required maxlength="120"></label>
        <label>Email address <input type="email" name="email" placeholder="rahul@example.com" required maxlength="150"></label>
        <div class="two-col">
          <label>Phone <input name="phone" placeholder="98765 43210" maxlength="20"></label>
          <label>City <input name="city" placeholder="Surat" maxlength="80"></label>
        </div>
        <div class="two-col">
          <label>Date of birth <input type="date" name="date_of_birth"></label>
          <label>Gender
            <select name="gender"><option>Other</option><option>Male</option><option>Female</option></select>
          </label>
        </div>
        <label>Course
          <select name="course_id">
            <option value="">Choose a course (optional)</option>
            <?php foreach ($courses as $course): ?>
              <option value="<?= (int)$course['course_id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="submit-btn">Add student <span>→</span></button>
      </form>
    </section>

    <section class="panel records-panel">
      <div class="panel-heading records-heading"><div><p class="eyebrow">DATABASE RECORDS</p><h2>All students</h2></div><span class="count"><?= count($students) ?> records</span></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>STUDENT</th><th>CONTACT</th><th>COURSE</th><th>CITY</th><th></th></tr></thead>
          <tbody>
          <?php if (!$students): ?>
            <tr><td colspan="5" class="empty">No students yet. Add your first record using the form.</td></tr>
          <?php else: foreach ($students as $student): ?>
            <tr>
              <td><strong><?= htmlspecialchars($student['full_name']) ?></strong><small>ID #<?= (int)$student['student_id'] ?></small></td>
              <td><?= htmlspecialchars($student['email']) ?><small><?= htmlspecialchars($student['phone'] ?? '—') ?></small></td>
              <td><?= htmlspecialchars($student['courses'] ?: 'Not enrolled') ?></td>
              <td><?= htmlspecialchars($student['city'] ?: '—') ?></td>
              <td><a class="delete" href="?delete=<?= (int)$student['student_id'] ?>" onclick="return confirm('Delete this student record?')">Delete</a></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </section>
  <footer>StudentDesk <span>•</span> Student database project</footer>
</main>
</body>
</html>
