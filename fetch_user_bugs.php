<?php
include 'includes/db_connect.php';

// Validate input
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if ($user_id <= 0) {
    echo "<p class='text-danger'>Invalid user ID.</p>";
    exit;
}

// Fetch recent 5 bugs by this user
$query = "SELECT bug_id, title, status, created_at FROM bugs 
          WHERE user_id = $user_id 
          ORDER BY created_at DESC LIMIT 5";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    echo "<ul class='list-group'>";
    while ($bug = mysqli_fetch_assoc($result)) {
        $statusBadge = ($bug['status'] == 'Fixed') ? 'success' :
                       (($bug['status'] == 'In Progress') ? 'warning' : 'danger');
        echo "
        <li class='list-group-item d-flex justify-content-between align-items-center'>
            <a href='bug_details.php?bug_id={$bug['bug_id']}' 
               class='text-decoration-none fw-semibold'>
               " . htmlspecialchars($bug['title']) . "
            </a>
            <span class='badge bg-$statusBadge'>" . htmlspecialchars($bug['status']) . "</span>
        </li>";
    }
    echo "</ul>";
} else {
    echo "<p class='text-muted'>No bugs reported yet by this user.</p>";
}
?>
