<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

$bug_id = isset($_GET['bug_id']) ? intval($_GET['bug_id']) : 0;

if (!$bug_id) {
    echo '<div class="alert alert-danger text-center mt-3">Invalid bug ID.</div>';
    include 'includes/footer.php';
    exit;
}

// Fetch the bug details
$bug_query = "
    SELECT b.*, u.username 
    FROM bugs b 
    LEFT JOIN users u ON b.user_id = u.id 
    WHERE b.bug_id = $bug_id
";
$bug = mysqli_fetch_assoc(mysqli_query($conn, $bug_query));

// Fetch the solutions for this bug
$sol_query = "
    SELECT s.*, u.username 
    FROM solutions s 
    LEFT JOIN users u ON s.user_id = u.id 
    WHERE s.bug_id = $bug_id 
    ORDER BY s.votes DESC
";
$sols = mysqli_query($conn, $sol_query);
?>

<div class="container my-4">
    <div class="row">
        <!-- Bug Details -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm border-0 p-4 mb-3">
                <h3 class="mb-2 text-primary">
                    <?php echo htmlspecialchars($bug['title']); ?>
                </h3>
                <p class="small text-muted">
                    Reported by <strong><?php echo htmlspecialchars($bug['username']); ?></strong>
                </p>
                <p><?php echo nl2br(htmlspecialchars($bug['description'])); ?></p>

                <?php if (!empty($bug['screenshot_path'])): ?>
                    <img src="<?php echo htmlspecialchars($bug['screenshot_path']); ?>" 
                         alt="Screenshot" class="img-fluid rounded my-3">
                <?php endif; ?>

                <?php if (!empty($bug['file_path'])): ?>
                    <p>
                        <a class="btn btn-outline-primary btn-sm"
                           href="download.php?type=project&bug_id=<?php echo $bug['bug_id']; ?>">
                            📦 Download Project ZIP
                        </a>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Solutions Section -->
            <h5 class="mt-4 mb-3">💡 Solutions</h5>

            <?php while ($s = mysqli_fetch_assoc($sols)): ?>
                <div class="card card-custom border-0 shadow-sm p-3 mb-3">
                    <div>
                        <strong><?php echo htmlspecialchars($s['username']); ?></strong><br>
                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($s['description'])); ?></p>
                        <div class="d-flex align-items-center">
                            <span class="me-2">Votes: <strong><?php echo $s['votes']; ?></strong></span>
                            <a href="vote.php?solution_id=<?php echo $s['solution_id']; ?>&vote=up"
                               onclick="event.preventDefault(); sendVote(this.href)" 
                               class="btn btn-sm btn-outline-success">👍 Upvote</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>

            <!-- Submit Solution -->
            <?php if (isset($_SESSION['user'])): ?>
                <div class="card card-custom border-0 shadow-sm p-3">
                    <h6>Submit a New Solution</h6>
                    <form method="POST" action="submit_solution.php">
                        <input type="hidden" name="bug_id" value="<?php echo $bug_id; ?>">
                        <textarea class="form-control mb-3" 
                                  name="description" 
                                  rows="3" 
                                  placeholder="Describe your solution..." 
                                  required></textarea>
                        <button class="btn btn-primary" type="submit">Submit Solution</button>
                    </form>
                </div>
            <?php else: ?>
                <p class="mt-3">
                    <a href="login.php">Login</a> to submit solutions.
                </p>
            <?php endif; ?>
        </div>

        <!-- Sidebar: Bug Info -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6>📋 Bug Details</h6>
                <p class="small mb-1">
                    <strong>Status:</strong> <?php echo htmlspecialchars($bug['status']); ?>
                </p>
                <p class="small mb-1">
                    <strong>Reported on:</strong> <?php echo htmlspecialchars($bug['created_at']); ?>
                </p>
                <p class="small mb-0">
                    <strong>Category:</strong> <?php echo htmlspecialchars($bug['category']); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
