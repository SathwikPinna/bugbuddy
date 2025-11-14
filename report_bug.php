<?php
include 'includes/db_connect.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $title = mysqli_real_escape_string($conn, $_POST['title']);
  $description = mysqli_real_escape_string($conn, $_POST['description']);
  $category = mysqli_real_escape_string($conn, $_POST['category']);
  $user_id = $_SESSION['user']['id'];
  $status = "Open";

  // Define upload directories
  $projectDir = "uploads/projects/";
  $screenshotDir = "uploads/screenshots/";

  // Ensure folders exist
  if (!is_dir($projectDir)) mkdir($projectDir, 0777, true);
  if (!is_dir($screenshotDir)) mkdir($screenshotDir, 0777, true);

  // Handle ZIP Upload (Mandatory)
  if (isset($_FILES['project_zip']) && $_FILES['project_zip']['error'] == 0) {
    $zipName = basename($_FILES['project_zip']['name']);
    $zipTmp = $_FILES['project_zip']['tmp_name'];
    $zipSize = $_FILES['project_zip']['size'];
    $zipExt = strtolower(pathinfo($zipName, PATHINFO_EXTENSION));

    // Validate ZIP file
    if ($zipExt !== 'zip') {
      die("<p class='alert alert-danger'>❌ Only ZIP files are allowed.</p>");
    }
    if ($zipSize > 50 * 1024 * 1024) { // 50 MB limit
      die("<p class='alert alert-danger'>❌ ZIP file is too large (max 50MB).</p>");
    }

    $zipNewName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $zipName);
    $zipPath = $projectDir . $zipNewName;

    if (!move_uploaded_file($zipTmp, $zipPath)) {
      die("<p class='alert alert-danger'>❌ Failed to upload project ZIP.</p>");
    }
  } else {
    die("<p class='alert alert-danger'>❌ Project ZIP upload is required.</p>");
  }

  // Handle Screenshot Upload (Optional)
  $screenshotPath = null;
  if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] == 0) {
    $imgName = basename($_FILES['screenshot']['name']);
    $imgTmp = $_FILES['screenshot']['tmp_name'];
    $imgExt = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));

    $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($imgExt, $allowedExt)) {
      die("<p class='alert alert-danger'>❌ Invalid image format.</p>");
    }

    $imgNewName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $imgName);
    $screenshotPath = $screenshotDir . $imgNewName;

    if (!move_uploaded_file($imgTmp, $screenshotPath)) {
      $screenshotPath = null; // just skip if failed
    }
  }

  // Insert into database
  $stmt = $conn->prepare("INSERT INTO bugs (title, description, category, user_id, status, file_path, screenshot_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("sssisss", $title, $description, $category, $user_id, $status, $zipPath, $screenshotPath);
  $stmt->execute();

  echo "<p class='alert alert-success'>✅ Bug reported successfully!</p>";
  echo "<a href='dashboard.php' class='btn btn-primary mt-2'>Go Back to Dashboard</a>";
  exit();
}
?>

<?php include 'includes/header.php'; ?>

<div class="container mt-4">
  <h2>🐞 Report a New Bug</h2>
  <form method="POST" enctype="multipart/form-data" class="card p-4">
    <div class="mb-3">
      <label class="form-label">Title:</label>
      <input type="text" name="title" class="form-control" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Description:</label>
      <textarea name="description" class="form-control" rows="4" required></textarea>
    </div>

    <div class="mb-3">
      <label class="form-label">Category:</label>
      <select name="category" class="form-select" required>
        <option value="">Select</option>
        <option value="Frontend">Frontend</option>
        <option value="Backend">Backend</option>
        <option value="Database">Database</option>
        <option value="API">API</option>
        <option value="Deployment">Deployment</option>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Upload Project ZIP (Max 50 MB):</label>
      <input type="file" name="project_zip" class="form-control" accept=".zip" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Upload Screenshot (Optional):</label>
      <input type="file" name="screenshot" class="form-control" accept=".jpg,.jpeg,.png,.gif">
    </div>

    <button type="submit" class="btn btn-primary">Submit Bug</button>
  </form>
</div>

<?php include 'includes/footer.php'; ?>
