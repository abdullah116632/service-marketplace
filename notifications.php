<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';
include 'includes/header.php';

$message_success = '';

// Mark as read (if action=mark_read&id=xx)
if (isset($_GET['action']) && $_GET['action'] == 'mark_read' && isset($_GET['id'])) {
    $notify_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notify_id, $_SESSION['user_id']);
    $stmt->execute();
    $message_success = "Notification marked as read.";
}

// Fetch notifications
$stmt = $conn->prepare("SELECT id, message, created_at, is_read FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

// Separate unread and read notifications
$unread_notifications = [];
$read_notifications = [];

while ($notify = $result->fetch_assoc()) {
    if ($notify['is_read'] == 0) {
        $unread_notifications[] = $notify;
    } else {
        $read_notifications[] = $notify;
    }
}

$total_notifications = count($unread_notifications) + count($read_notifications);
?>

<div class="notif-container">
    <div class="notif-wrapper">
        
        <!-- Page Header -->
        <div class="notif-header">
            <div class="notif-header-content">
                <h1 class="notif-page-title">Notifications</h1>
                <p class="notif-subtitle">Stay updated with all your activities</p>
            </div>
            <div class="notif-counter">
                <span class="notif-count"><?php echo $total_notifications; ?></span>
                <span class="notif-count-label">Total</span>
            </div>
        </div>
        
        <!-- Success Message -->
        <?php if (!empty($message_success)): ?>
            <div class="notif-alert notif-alert-success">
                <span class="notif-alert-icon">✓</span>
                <?php echo htmlspecialchars($message_success); ?>
            </div>
        <?php endif; ?>
        
        <!-- Notifications List -->
        <?php if ($total_notifications == 0): ?>
            <div class="notif-empty-state">
                <div class="notif-empty-icon">🔔</div>
                <h3 class="notif-empty-title">No Notifications</h3>
                <p class="notif-empty-text">You're all caught up! Check back later for updates.</p>
            </div>
        <?php else: ?>
            
            <!-- Unread Notifications Section -->
            <?php if (count($unread_notifications) > 0): ?>
                <div class="notif-section">
                    <h3 class="notif-section-title">
                        <span class="notif-section-icon">●</span>
                        Unread (<?php echo count($unread_notifications); ?>)
                    </h3>
                    <div class="notif-list">
                        <?php foreach ($unread_notifications as $index => $notify): ?>
                            <div class="notif-item notif-item-unread">
                                <div class="notif-item-indicator"></div>
                                
                                <div class="notif-item-content">
                                    <div class="notif-item-message">
                                        <?php echo nl2br($notify['message']); ?>
                                    </div>
                                    <div class="notif-item-time">
                                        <?php echo date('M d, Y • H:i', strtotime($notify['created_at'])); ?>
                                    </div>
                                </div>
                                
                                <div class="notif-item-actions">
                                    <a href="notifications.php?action=mark_read&id=<?php echo $notify['id']; ?>" class="notif-mark-read-btn">
                                        ✓ Mark as Read
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Read Notifications Section -->
            <?php if (count($read_notifications) > 0): ?>
                <div class="notif-section">
                    <h3 class="notif-section-title">
                        <span class="notif-section-icon">○</span>
                        Read (<?php echo count($read_notifications); ?>)
                    </h3>
                    <div class="notif-list">
                        <?php foreach ($read_notifications as $index => $notify): ?>
                            <div class="notif-item notif-item-read">
                                <div class="notif-item-indicator"></div>
                                
                                <div class="notif-item-content">
                                    <div class="notif-item-message">
                                        <?php echo nl2br($notify['message']); ?>
                                    </div>
                                    <div class="notif-item-time">
                                        <?php echo date('M d, Y • H:i', strtotime($notify['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>