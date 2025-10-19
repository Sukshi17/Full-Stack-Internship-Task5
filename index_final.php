<?php
session_start();
include "db.php"; // database connection
$msg = "";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ------------------ Registration ------------------
if (isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = ($_POST['role'] == "1") ? "student" : "faculty";

    // Get role_id
    $stmt = $conn->prepare("SELECT id FROM roles WHERE role_name=?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $roleResult = $stmt->get_result()->fetch_assoc();
    $role_id = $roleResult['id'];

    // Photo upload
    $photo = "default.png";
    if (!empty($_FILES['photo']['name'])) {
        $photo = time() . "_" . basename($_FILES["photo"]["name"]);
        move_uploaded_file($_FILES["photo"]["tmp_name"], "uploads/" . $photo);
    }

    $check = $conn->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $check->bind_param("ss", $email, $username);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $msg = "❌ Email or Username already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (email,name,username,password,role_id,photo) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssss", $email, $name, $username, $password, $role_id, $photo);
        if ($stmt->execute()) {
            $msg = "✅ Registered successfully as $role!";
        } else {
            $msg = "⚠️ Registration failed!";
        }
    }
}

// ------------------ Login ------------------
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = $user['username'];
        $_SESSION['role'] = $user['role_name'];
        $_SESSION['photo'] = $user['photo'];
    } else {
        $msg = "❌ Invalid email or password!";
    }
}

// ------------------ Profile Update ------------------
if (isset($_POST['update_profile']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $new_name = trim($_POST['name']);
    $new_username = trim($_POST['username']);
    $photo = $_SESSION['photo'];

    if (!empty($_FILES['photo']['name'])) {
        $photo = time() . "_" . basename($_FILES["photo"]["name"]);
        move_uploaded_file($_FILES["photo"]["tmp_name"], "uploads/" . $photo);
    }

    $stmt = $conn->prepare("UPDATE users SET name=?, username=?, photo=? WHERE id=?");
    $stmt->bind_param("sssi", $new_name, $new_username, $photo, $user_id);
    if ($stmt->execute()) {
        $_SESSION['user'] = $new_username;
        $_SESSION['photo'] = $photo;
        $msg = "✅ Profile updated successfully!";
    } else {
        $msg = "⚠️ Failed to update profile!";
    }
}

// ------------------ Faculty Adds Assignment ------------------
if (isset($_POST['add_assignment']) && isset($_SESSION['role']) && $_SESSION['role'] === 'faculty') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $student_id = intval($_POST['student_id']);
    $faculty_id = $_SESSION['user_id'];

    if ($title !== '' && $desc !== '' && $student_id > 0) {
        $stmt = $conn->prepare("INSERT INTO assignments (title, description, student_id, faculty_id, submitted) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("ssii", $title, $desc, $student_id, $faculty_id);
        $stmt->execute();
        $msg = "✅ Assignment added successfully!";
    }
}

// ------------------ Faculty Marks Attendance ------------------
if (isset($_POST['mark_attendance']) && isset($_SESSION['role']) && $_SESSION['role'] === 'faculty') {
    $student_id = intval($_POST['student_id']);
    $status = $_POST['status'];
    $faculty_id = $_SESSION['user_id'];
    $date = date("Y-m-d");

    $stmt = $conn->prepare("INSERT INTO attendance (student_id, faculty_id, date, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $student_id, $faculty_id, $date, $status);
    $stmt->execute();
    $msg = "🗓️ Attendance marked successfully!";
}

// ------------------ Student Submits Assignment ------------------
if (isset($_POST['submit_assignment']) && isset($_SESSION['role']) && $_SESSION['role'] === 'student') {
    $assignment_id = intval($_POST['assignment_id']);
    $stmt = $conn->prepare("UPDATE assignments SET submitted = 1 WHERE id = ? AND student_id = ?");
    $stmt->bind_param("ii", $assignment_id, $_SESSION['user_id']);
    $stmt->execute();
    $msg = "✅ Assignment submitted successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher-Student Portal</title>

    <!-- ✅ Styles and scripts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <style>
        html, body {
            height: 100%;
            scroll-behavior: smooth;
        }
        body {
            background-color: #f8f9fa;
            padding-top: 80px;
        }
        section { min-height: 90vh; }
        .profile-img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#home">Portal</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#academics">Academics</a></li>
                    <li class="nav-item"><a class="nav-link" href="#syllabus">Syllabus</a></li>
                    <?php if(isset($_SESSION['user'])): ?>
                        <li class="nav-item"><a class="nav-link" href="#profile"><?= $_SESSION['user'] ?></a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                        <button class="btn btn-outline-light ms-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#profileSidebar">
                            <i class="fa fa-user"></i>
                        </button>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="#auth">Register/Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ✅ Sidebar (Offcanvas) -->
    <?php if (isset($_SESSION['user'])): ?>
    <div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="profileSidebar">
      <div class="offcanvas-header">
        <h5>👤 Profile Panel</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body text-center">
        <img src="uploads/<?= $_SESSION['photo'] ?>" class="rounded-circle mb-3" width="90" height="90">
        <h5><?= $_SESSION['user'] ?></h5>
        <p class="text-secondary"><?= ucfirst($_SESSION['role']) ?></p>
        <hr>

        <div class="d-grid gap-2">
          <a href="#home" class="btn btn-outline-light">🏠 Home</a>
          <a href="#academics" class="btn btn-outline-light">📚 Academics</a>
          <a href="logout.php" class="btn btn-danger">🚪 Logout</a>
        </div>

        <hr>

        <?php if ($_SESSION['role'] === 'student'): ?>
          <h6 class="mt-3">📘 My Assignments</h6>
          <?php
          $stmt = $conn->prepare("SELECT id, title, description, submitted FROM assignments WHERE student_id=?");
          $stmt->bind_param("i", $_SESSION['user_id']);
          $stmt->execute();
          $assignments = $stmt->get_result();
          if ($assignments->num_rows > 0):
              while ($a = $assignments->fetch_assoc()): ?>
                <div class="border-bottom pb-2 mb-2">
                  <b><?= htmlspecialchars($a['title']) ?></b><br>
                  <small><?= htmlspecialchars($a['description']) ?></small><br>
                  <?php if ($a['submitted'] == 0): ?>
                    <form method="POST" class="mt-1">
                        <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                        <button type="submit" name="submit_assignment" class="btn btn-sm btn-success">Submit</button>
                    </form>
                  <?php else: ?>
                    <span class="badge bg-success mt-1">Submitted</span>
                  <?php endif; ?>
                </div>
          <?php endwhile; else: echo "<em>No assignments yet.</em>"; endif; ?>

          <h6 class="mt-4">🕒 Attendance</h6>
          <?php
          $stmt = $conn->prepare("SELECT date, status FROM attendance WHERE student_id=? ORDER BY date DESC LIMIT 5");
          $stmt->bind_param("i", $_SESSION['user_id']);
          $stmt->execute();
          $att = $stmt->get_result();
          if ($att->num_rows > 0):
              while ($r = $att->fetch_assoc()):
                  echo "<div>{$r['date']} - <b>{$r['status']}</b></div>";
              endwhile;
          else:
              echo "<em>No attendance records.</em>";
          endif;
          ?>

        <?php elseif ($_SESSION['role'] === 'faculty'): ?>
          <h6 class="mt-3">➕ Add Assignment</h6>
          <form method="POST" class="text-start">
              <input type="text" name="title" class="form-control mb-2" placeholder="Title" required>
              <textarea name="description" class="form-control mb-2" placeholder="Description" required></textarea>
              <select name="student_id" class="form-control mb-2" required>
                  <option value="">Select Student</option>
                  <?php
                  $st = $conn->query("SELECT u.id AS user_id, u.username FROM users u JOIN roles r ON u.role_id=r.id WHERE r.role_name='student'");
                  while ($s = $st->fetch_assoc()) echo "<option value='{$s['user_id']}'>{$s['username']}</option>";
                  ?>
              </select>
              <button type="submit" name="add_assignment" class="btn btn-success w-100">Add Assignment</button>
          </form>

          <h6 class="mt-4">🗓️ Mark Attendance</h6>
          <form method="POST" class="text-start">
              <select name="student_id" class="form-control mb-2" required>
                  <option value="">Select Student</option>
                  <?php
                  $result = $conn->query("SELECT u.id AS user_id, u.username FROM users u JOIN roles r ON u.role_id=r.id WHERE r.role_name='student'");
                  while ($st = $result->fetch_assoc()) echo "<option value='{$st['user_id']}'>{$st['username']}</option>";
                  ?>
              </select>
              <select name="status" class="form-control mb-2">
                  <option value="Present">Present</option>
                  <option value="Absent">Absent</option>
              </select>
              <button type="submit" name="mark_attendance" class="btn btn-primary w-100">Mark Attendance</button>
          </form>

        <?php elseif ($_SESSION['role'] === 'admin'): ?>
          <h6 class="mt-3">📊 Analytics</h6>
          <canvas id="adminChart" width="200" height="200"></canvas>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Sections (unchanged) -->
    <section id="home" class="bg-light text-center">
        <div class="container" style="margin-top: 80px;">
            <h1 class="mb-4">Welcome to Teacher-Student Portal</h1>
            <p class="lead">Manage academics, assignments, and attendance in one place.</p>
            <p>Steps: Register as Student → Faculty assigns tasks → Admin manages roles.</p>
        </div>
    </section>

    <section id="academics" class="bg-light">
        <div class="container text-center">
            <h2>Academics</h2>
            <div class="ticker mt-3">
                <span>Computer Science</span>
                <span>Mathematics</span>
                <span>Electronics</span>
                <span>Data Science</span>
                <span>AI & ML</span>
            </div>
        </div>
    </section>

    <section id="syllabus" class="bg-white">
        <div class="container text-center">
            <h2>Syllabus</h2>
            <div class="row mt-4">
                <div class="col-md-4"><div class="card syllabus-card p-3"><h5>Computer Science</h5><p>Intro to Programming, DBMS, OS...</p></div></div>
                <div class="col-md-4"><div class="card syllabus-card p-3"><h5>Mathematics</h5><p>Linear Algebra, Probability, Statistics...</p></div></div>
                <div class="col-md-4"><div class="card syllabus-card p-3"><h5>AI & ML</h5><p>Neural Networks, Deep Learning, NLP...</p></div></div>
            </div>
        </div>
    </section>

    <section id="auth" class="bg-white">
        <div class="container">
            <h2 class="text-center">Register / Login</h2>
            <?php if ($msg): ?><div class="alert alert-info text-center"><?= $msg ?></div><?php endif; ?>
            <?php if (!isset($_SESSION['user'])): ?>
            <div class="row">
                <div class="col-md-6">
                    <h4>Register</h4>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                        <input type="text" name="name" class="form-control mb-2" placeholder="Name" required>
                        <input type="text" name="username" class="form-control mb-2" placeholder="Username" required>
                        <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                        <input type="file" name="photo" class="form-control mb-2">
                        <select name="role" class="form-control mb-2">
                            <option value="1">Student</option>
                            <option value="0">Faculty</option>
                        </select>
                        <button type="submit" name="register" class="btn btn-success w-100">Register</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <h4>Login</h4>
                    <form method="POST">
                        <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                        <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-dark text-white text-center p-3">
        Contact: admin@portal.com | © 2025 Teacher-Student Portal
    </footer>

    <!-- ✅ JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</body>
</html>