<?php
include 'includes/db_connect.php';
include 'includes/header.php';

// Filter options
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'newest';

switch ($filter) {
    case 'voted':
        $order = "ORDER BY b.votes DESC";
        $where = "";
        break;
    case 'fixed':
        $where = "WHERE b.status='Fixed'";
        $order = "ORDER BY b.created_at DESC";
        break;
    case 'open':
        $where = "WHERE b.status='Open'";
        $order = "ORDER BY b.created_at DESC";
        break;
    default:
        $where = "";
        $order = "ORDER BY b.created_at DESC";
}

// Fetch all bugs
$bugs = mysqli_query($conn, "
    SELECT b.*, u.username 
    FROM bugs b 
    LEFT JOIN users u ON b.user_id=u.id 
    $where 
    $order
");

// ✅ Top contributors (no points column used)
$topUsers = mysqli_query($conn, "
    SELECT u.username, COUNT(s.solution_id) AS solutions
    FROM users u
    LEFT JOIN solutions s ON u.id=s.user_id
    GROUP BY u.id
    ORDER BY solutions DESC
    LIMIT 5
");
?>

<div class="container my-5">
    <div class="row">
        <!-- Left: Bug Feed -->
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3>🪲 Community Bug Feed</h3>
                <form method="GET" class="d-flex align-items-center">
                    <label class="me-2">Filter:</label>
                    <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="newest" <?php if($filter=='newest') echo 'selected'; ?>>Newest</option>
                        <option value="voted" <?php if($filter=='voted') echo 'selected'; ?>>Most Voted</option>
                        <option value="open" <?php if($filter=='open') echo 'selected'; ?>>Open</option>
                        <option value="fixed" <?php if($filter=='fixed') echo 'selected'; ?>>Fixed</option>
                    </select>
                </form>
            </div>

            <?php if (mysqli_num_rows($bugs) > 0): ?>
                <?php while ($bug = mysqli_fetch_assoc($bugs)): ?>
                    <div class="card mb-3 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title text-primary">
                                <?php echo htmlspecialchars($bug['title']); ?>
                            </h5>
                            <p class="text-muted small mb-2">
                                Reported by <b><?php echo htmlspecialchars($bug['username']); ?></b> 
                                on <?php echo htmlspecialchars($bug['created_at']); ?>
                            </p>
                            <p><?php echo nl2br(substr(htmlspecialchars($bug['description']), 0, 150)); ?>...</p>
                            <p>
                                <span class="badge bg-info text-dark">Category: <?php echo htmlspecialchars($bug['category']); ?></span>
                                <span class="badge bg-<?php echo ($bug['status']=='Fixed'?'success':'warning'); ?>">
                                    <?php echo htmlspecialchars($bug['status']); ?>
                                </span>
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if($bug['file_path']): ?>
                                        <a href="<?php echo htmlspecialchars($bug['file_path']); ?>" class="btn btn-sm btn-outline-primary">📦 Download ZIP</a>
                                    <?php endif; ?>
                                    <?php if($bug['screenshot_path']): ?>
                                        <a href="<?php echo htmlspecialchars($bug['screenshot_path']); ?>" class="btn btn-sm btn-outline-secondary">🖼 Screenshot</a>
                                    <?php endif; ?>
                                </div>
                                <a href="bug_details.php?bug_id=<?php echo $bug['bug_id']; ?>" class="btn btn-primary btn-sm">View Details →</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-info">No bugs found in this category.</div>
            <?php endif; ?>
        </div>

        <!-- Right: Top Contributors -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header text-white" style="background:linear-gradient(45deg,#5a2ff4,#6c63ff);">
                    <h5 class="mb-0">🏆 Top Contributors</h5>
                </div>
                <ul class="list-group list-group-flush">
                    <?php while($u = mysqli_fetch_assoc($topUsers)): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?php echo htmlspecialchars($u['username']); ?></span>
                            <span class="badge bg-success"><?php echo $u['solutions']; ?> solutions</span>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
