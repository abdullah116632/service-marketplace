<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') header("Location: ../login.php");
include '../includes/db.php';
include '../includes/header.php';

$message_success = '';
$message_error = '';

if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);

    // Check if post exists
    $check_stmt = $conn->prepare("SELECT id FROM posts WHERE id = ?");
    $check_stmt->bind_param("i", $delete_id);
    $check_stmt->execute();

    if ($check_stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $message_success = "Post deleted successfully.";
        } else {
            $message_error = "Error deleting post.";
        }
    } else {
        $message_error = "Post not found.";
    }
}

$result = $conn->query("SELECT p.id, p.title, p.type, p.created_at, p.user_id, u.username FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
$total_posts = $result->num_rows;
?>

<div class="manage-posts-container">
    <div class="manage-posts-wrapper">

        <!-- Back Button -->
        <div class="manage-posts-back-nav">
            <a href="index.php" class="manage-posts-back-btn">← Back to Dashboard</a>
        </div>

        <!-- Messages -->
        <?php if (!empty($message_success)): ?>
            <div class="manage-posts-alert manage-posts-alert-success">
                <span class="manage-posts-alert-icon">✓</span>
                <?php echo htmlspecialchars($message_success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($message_error)): ?>
            <div class="manage-posts-alert manage-posts-alert-error">
                <span class="manage-posts-alert-icon">✕</span>
                <?php echo htmlspecialchars($message_error); ?>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="manage-posts-header">
            <div class="manage-posts-header-content">
                <h1 class="manage-posts-title">Manage Posts</h1>
                <p class="manage-posts-subtitle">View and manage all posts on your platform</p>
            </div>
            <div class="manage-posts-counter">
                <span class="manage-posts-count"><?php echo $total_posts; ?></span>
                <span class="manage-posts-count-label">Total Posts</span>
            </div>
        </div>

        <!-- Posts Table -->
        <div class="manage-posts-table-wrapper">
            <?php if ($total_posts == 0): ?>
                <div class="manage-posts-empty-state">
                    <div class="manage-posts-empty-icon">📝</div>
                    <h3 class="manage-posts-empty-title">No Posts Found</h3>
                    <p class="manage-posts-empty-text">There are no posts on your platform yet. Check back when users start creating posts.</p>
                </div>
            <?php else: ?>
                <table class="manage-posts-table">
                    <thead class="manage-posts-table-head">
                        <tr>
                            <th class="manage-posts-th manage-posts-th-id">ID</th>
                            <th class="manage-posts-th manage-posts-th-title">Title</th>
                            <th class="manage-posts-th manage-posts-th-author">Author</th>
                            <th class="manage-posts-th manage-posts-th-type">Type</th>
                            <th class="manage-posts-th manage-posts-th-date">Posted</th>
                            <th class="manage-posts-th manage-posts-th-action">Action</th>
                        </tr>
                    </thead>
                    <tbody class="manage-posts-table-body">
                        <?php $row_number = 1;
                        while ($post = $result->fetch_assoc()): ?>
                            <tr class="manage-posts-tr <?php echo $row_number % 2 == 0 ? 'manage-posts-tr-even' : ''; ?>">
                                <td class="manage-posts-td manage-posts-td-id">
                                    <span class="manage-posts-id-badge"><?php echo htmlspecialchars($post['id']); ?></span>
                                </td>
                                <td class="manage-posts-td manage-posts-td-title">
                                    <div class="manage-posts-post-title">
                                        <?php echo htmlspecialchars(substr($post['title'], 0, 60)); ?>
                                        <?php if (strlen($post['title']) > 60) echo '...'; ?>
                                    </div>
                                </td>
                                <td class="manage-posts-td manage-posts-td-author">
                                    <div class="manage-posts-author-name">
                                        <a href="../profile.php?id=<?php echo $post['user_id']; ?>" class="post-profile-link">
                                            <?php echo $post['username']; ?>
                                        </a>
                                    </div>
                                </td>
                                <td class="manage-posts-td manage-posts-td-type">
                                    <span class="manage-posts-type-badge manage-posts-type-<?php echo htmlspecialchars($post['type']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($post['type'])); ?>
                                    </span>
                                </td>
                                <td class="manage-posts-td manage-posts-td-date">
                                    <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                                </td>
                                <td class="manage-posts-td manage-posts-td-action">
                                    <a href="?delete=<?php echo $post['id']; ?>"
                                        class="manage-posts-delete-btn"
                                        onclick="return confirm('Are you sure you want to delete this post? This action cannot be undone.')">
                                        🗑 Delete
                                    </a>
                                </td>
                            </tr>
                        <?php $row_number++;
                        endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>