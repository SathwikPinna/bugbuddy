<?php
include 'includes/db_connect.php';
include 'includes/header.php';

$bug_id = isset($_GET['bug_id']) ? intval($_GET['bug_id']) : 0;

if(!$bug_id){
  echo '<div class="alert alert-danger">Invalid bug ID.</div>';
  include 'includes/footer.php';
  exit;
}

// Fetch bug details
$bug = mysqli_fetch_assoc(mysqli_query($conn, "
  SELECT b.*, u.username 
  FROM bugs b 
  LEFT JOIN users u ON b.user_id=u.id 
  WHERE b.bug_id=$bug_id
"));

// If bug not found
if(!$bug){
  echo '<div class="alert alert-warning">Bug not found.</div>';
  include 'includes/footer.php';
  exit;
}

// Fetch all solutions
$solutions = mysqli_query($conn, "
  SELECT s.*, u.username 
  FROM solutions s 
  LEFT JOIN users u ON s.user_id=u.id 
  WHERE s.bug_id=$bug_id
  ORDER BY s.votes DESC
");
?>

<div class="container my-4">
  <!-- 🔙 Back Button -->
  <a href="community.php" class="btn btn-secondary mb-3">⬅ Back to Community</a>

  <!-- 🪲 Bug Details -->
  <div class="card card-custom p-4 mb-3 shadow-sm">
    <h3 class="mb-2 text-primary"><?php echo htmlspecialchars($bug['title']); ?></h3>
    <p class="text-muted small">Reported by <strong><?php echo htmlspecialchars($bug['username']); ?></strong> on <?php echo $bug['created_at']; ?></p>
    <p><?php echo nl2br(htmlspecialchars($bug['description'])); ?></p>

    <div class="mt-2">
      <strong>Category:</strong> <?php echo htmlspecialchars($bug['category']); ?> |
      <strong>Status:</strong> <?php echo htmlspecialchars($bug['status']); ?>
    </div>

    <?php if($bug['screenshot_path']) { ?>
      <div class="mt-3">
        <strong>Screenshot:</strong><br>
        <img src="<?php echo htmlspecialchars($bug['screenshot_path']); ?>" alt="Screenshot" class="img-fluid rounded shadow-sm" style="max-width: 400px;">
      </div>
    <?php } ?>

    <?php if($bug['file_path']) { ?>
      <div class="mt-3">
        <a href="<?php echo htmlspecialchars($bug['file_path']); ?>" class="btn btn-outline-primary btn-sm" download>
          ⬇ Download Project ZIP
        </a>
      </div>
    <?php } ?>
  </div>

  <!-- 💡 Solutions -->
  <h4 class="mt-4">💡 Submitted Solutions</h4>

  <?php if(mysqli_num_rows($solutions) == 0) { ?>
    <div class="alert alert-info">No solutions yet. Be the first to submit one!</div>
  <?php } ?>

  <?php while($sol = mysqli_fetch_assoc($solutions)) { ?>
    <div class="card card-custom p-3 mb-3 shadow-sm">
      <b><?php echo htmlspecialchars($sol['username']); ?></b>
      <p class="mb-1"><?php echo nl2br(htmlspecialchars($sol['description'])); ?></p>
      <small>Votes: <?php echo $sol['votes']; ?> 
      <a href="vote.php?solution_id=<?php echo $sol['solution_id']; ?>&vote=up" class="ms-2">👍</a> 
      <a href="vote.php?solution_id=<?php echo $sol['solution_id']; ?>&vote=down" class="ms-2">👎</a>
      </small>
    </div>
  <?php } ?>

  <!-- 📝 Submit a Solution -->
  <?php if(isset($_SESSION['user'])) { ?>
    <div class="card card-custom p-3 mt-4 shadow-sm">
      <h5>Submit Your Solution</h5>
      <form method="POST" action="submit_solution.php">
        <input type="hidden" name="bug_id" value="<?php echo $bug_id; ?>">
        <div class="mb-2">
          <textarea name="description" class="form-control" rows="3" placeholder="Describe your solution..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Submit Solution</button>
      </form>
    </div>
  <?php } else { ?>
    <p><a href="login.php">Login</a> to submit solutions.</p>
  <?php } ?>
</div>

<?php include 'includes/footer.php'; ?>
