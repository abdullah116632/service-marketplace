<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') header("Location: ../login.php");
include '../includes/db.php';
include '../includes/header.php';

$message_success = '';
$message_error = '';

if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // Check if user exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role != 'admin'");
    $check_stmt->bind_param("i", $delete_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $message_success = "User deleted successfully.";
        } else {
            $message_error = "Error deleting user.";
        }
    } else {
        $message_error = "User not found or cannot be deleted.";
    }
}

$result = $conn->query("SELECT id, username, email, role, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC");
$total_users = $result->num_rows;
?>

<div class="manage-users-container">
    <div class="manage-users-wrapper">
        
        <!-- Back Button -->
        <div class="manage-users-back-nav">
            <a href="index.php" class="manage-users-back-btn">← Back to Dashboard</a>
        </div>
        
        <!-- Messages -->
        <?php if (!empty($message_success)): ?>
            <div class="manage-users-alert manage-users-alert-success">
                <span class="manage-users-alert-icon">✓</span>
                <?php echo htmlspecialchars($message_success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($message_error)): ?>
            <div class="manage-users-alert manage-users-alert-error">
                <span class="manage-users-alert-icon">✕</span>
                <?php echo htmlspecialchars($message_error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="manage-users-header">
            <div class="manage-users-header-content">
                <h1 class="manage-users-title">Manage Users</h1>
                <p class="manage-users-subtitle">View and manage all registered users on your platform</p>
            </div>
            <div class="manage-users-counter">
                <span class="manage-users-count"><?php echo $total_users; ?></span>
                <span class="manage-users-count-label">Total Users</span>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="manage-users-table-wrapper">
            <?php if ($total_users == 0): ?>
                <div class="manage-users-empty-state">
                    <div class="manage-users-empty-icon">👥</div>
                    <h3 class="manage-users-empty-title">No Users Found</h3>
                    <p class="manage-users-empty-text">There are no registered users (excluding admins) on your platform yet.</p>
                </div>
            <?php else: ?>
                <table class="manage-users-table">
                    <thead class="manage-users-table-head">
                        <tr>
                            <th class="manage-users-th manage-users-th-id">ID</th>
                            <th class="manage-users-th manage-users-th-username">Username</th>
                            <th class="manage-users-th manage-users-th-email">Email</th>
                            <th class="manage-users-th manage-users-th-role">Role</th>
                            <th class="manage-users-th manage-users-th-joined">Joined</th>
                            <th class="manage-users-th manage-users-th-action">Action</th>
                        </tr>
                    </thead>
                    <tbody class="manage-users-table-body">
                        <?php $row_number = 1; while ($user = $result->fetch_assoc()): ?>
                            <tr class="manage-users-tr <?php echo $row_number % 2 == 0 ? 'manage-users-tr-even' : ''; ?>">
                                <td class="manage-users-td manage-users-td-id">
                                    <span class="manage-users-id-badge"><?php echo htmlspecialchars($user['id']); ?></span>
                                </td>
                                <td class="manage-users-td manage-users-td-username">
                                    <div class="manage-users-user-name">
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </div>
                                </td>
                                <td class="manage-users-td manage-users-td-email">
                                    <div class="manage-users-email-text">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </div>
                                </td>
                                <td class="manage-users-td manage-users-td-role">
                                    <span class="manage-users-role-badge manage-users-role-<?php echo htmlspecialchars($user['role']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                    </span>
                                </td>
                                <td class="manage-users-td manage-users-td-joined">
                                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td class="manage-users-td manage-users-td-action">
                                    <a href="?delete=<?php echo $user['id']; ?>" 
                                       class="manage-users-delete-btn"
                                       onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                        🗑 Delete
                                    </a>
                                </td>
                            </tr>
                            <?php $row_number++; endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>