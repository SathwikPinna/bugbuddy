<?php
include 'includes/db_connect.php';
include 'includes/header.php';

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit;
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Filters and search
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$username = $_GET['username'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$where = [];
if ($category) $where[] = "b.category = '" . mysqli_real_escape_string($conn, $category) . "'";
if ($status) $where[] = "b.status = '" . mysqli_real_escape_string($conn, $status) . "'";
if ($search) $where[] = "(b.title LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR b.description LIKE '%" . mysqli_real_escape_string($conn, $search) . "%')";
if ($username) $where[] = "u.username = '" . mysqli_real_escape_string($conn, $username) . "'";

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$orderSQL = ($sort == 'votes') ? 'b.votes DESC' : 'b.created_at DESC';

// Total bugs count
$totalRes = mysqli_query($conn, "SELECT COUNT(*) AS total FROM bugs b LEFT JOIN users u ON b.user_id=u.id $whereSQL");
$total = mysqli_fetch_assoc($totalRes)['total'];
$totalPages = ceil($total / $limit);

// Fetch bugs
$query = "SELECT b.*, u.username FROM bugs b LEFT JOIN users u ON b.user_id=u.id $whereSQL ORDER BY $orderSQL LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Top contributors
$contributors = mysqli_query($conn, "SELECT id, username, reputation FROM users ORDER BY reputation DESC LIMIT 5");
?>

<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="text-gradient fw-bold">🐞 BugBuddy Dashboard</h2>
    <a href="community.php" class="btn btn-outline-primary btn-sm">🌐 Community Feed</a>
  </div>

  <!-- Search & Filters -->
  <form class="row g-2 mb-4" method="GET">
    <div class="col-md-3">
      <input type="text" name="search" class="form-control" placeholder="🔍 Search bugs..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-2">
      <select name="category" class="form-select">
        <option value="">All Categories</option>
        <?php
        $cats = mysqli_query($conn, "SELECT DISTINCT category FROM bugs");
        while ($cat = mysqli_fetch_assoc($cats)) {
          $sel = ($cat['category'] == $category) ? 'selected' : '';
          echo "<option value='{$cat['category']}' $sel>{$cat['category']}</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="status" class="form-select">
        <option value="">All Status</option>
        <option value="Open" <?php if ($status == 'Open') echo 'selected'; ?>>Open</option>
        <option value="In Progress" <?php if ($status == 'In Progress') echo 'selected'; ?>>In Progress</option>
        <option value="Fixed" <?php if ($status == 'Fixed') echo 'selected'; ?>>Fixed</option>
      </select>
    </div>
    <div class="col-md-2">
      <select name="sort" class="form-select">
        <option value="newest" <?php if ($sort == 'newest') echo 'selected'; ?>>Newest</option>
        <option value="votes" <?php if ($sort == 'votes') echo 'selected'; ?>>Most Voted</option>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-primary w-100">Apply</button>
    </div>
  </form>

  <div class="row">
    <div class="col-lg-9">
      <div class="card p-3 shadow-sm">
        <table class="table align-middle table-hover">
          <thead class="table-light">
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Status</th>
              <th>Votes</th>
              <th>Reporter</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($result) > 0) {
              while ($bug = mysqli_fetch_assoc($result)) {
                echo "
                <tr>
                  <td>" . htmlspecialchars($bug['title']) . "</td>
                  <td>" . htmlspecialchars($bug['category']) . "</td>
                  <td><span class='badge bg-" .
                    ($bug['status'] == 'Fixed' ? 'success' : ($bug['status'] == 'In Progress' ? 'warning' : 'danger')) .
                    "'>" . htmlspecialchars($bug['status']) . "</span></td>
                  <td>{$bug['votes']}</td>
                  <td>
                    <a href='#' class='user-link' data-bs-toggle='modal' data-bs-target='#userModal'
                      data-uid='{$bug['user_id']}' data-username='" . htmlspecialchars($bug['username']) . "'>
                      " . htmlspecialchars($bug['username']) . "
                    </a>
                  </td>
                  <td>" . date('Y-m-d', strtotime($bug['created_at'])) . "</td>
                  <td>
                    <a href='bug_details.php?bug_id={$bug['bug_id']}' class='btn btn-sm btn-outline-primary'>View</a>";
                if ($bug['file_path'])
                  echo " <a href='" . htmlspecialchars($bug['file_path']) . "' class='btn btn-sm btn-outline-success' download>ZIP</a>";
                echo "</td></tr>";
              }
            } else {
              echo "<tr><td colspan='7' class='text-center text-muted'>No bugs found</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <nav class="mt-3">
        <ul class="pagination justify-content-center">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
              <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>&search=<?php echo $search; ?>&sort=<?php echo $sort; ?>"><?php echo $i; ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>

    <!-- SIDEBAR -->
    <div class="col-lg-3">
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">🏆 Top Contributors</div>
        <ul class="list-group list-group-flush">
          <?php
          if (mysqli_num_rows($contributors) > 0) {
            while ($user = mysqli_fetch_assoc($contributors)) {
              echo "
              <li class='list-group-item d-flex justify-content-between align-items-center'>
                <a href='#' class='text-decoration-none user-link' data-bs-toggle='modal'
                   data-bs-target='#userModal' data-uid='{$user['id']}' data-username='" . htmlspecialchars($user['username']) . "'
                   data-reputation='{$user['reputation']}'>
                   " . htmlspecialchars($user['username']) . "
                </a>
                <span class='badge bg-success rounded-pill'>{$user['reputation']}</span>
              </li>";
            }
          } else echo "<li class='list-group-item text-center'>No contributors yet</li>";
          ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- USER PROFILE MODAL -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="userModalLabel">User Profile</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="userModalBody">
        <p>Loading...</p>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.user-link').forEach(btn => {
    btn.addEventListener('click', () => {
      const uid = btn.dataset.uid;
      const username = btn.dataset.username;
      const rep = btn.dataset.reputation || 'N/A';
      const modalBody = document.getElementById('userModalBody');
      modalBody.innerHTML = "<p>Loading...</p>";

      fetch('fetch_user_bugs.php?user_id=' + uid)
        .then(res => res.text())
        .then(data => {
          modalBody.innerHTML = `
            <h5>${username}</h5>
            <p>Reputation: <strong>${rep}</strong></p>
            <hr>
            <h6>Recent Bugs</h6>
            ${data}
            <div class='mt-3 text-end'>
              <a href='dashboard.php?username=${encodeURIComponent(username)}' class='btn btn-outline-primary btn-sm'>View All Bugs by ${username}</a>
            </div>`;
        });
    });
  });
});
</script>

<style>
.text-gradient {
  background: linear-gradient(90deg, #5a2ff4, #6c63ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
</style>

<?php include 'includes/footer.php'; ?>
