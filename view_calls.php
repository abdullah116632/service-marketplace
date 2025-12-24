<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'provider') header("Location: dashboard.php");
include 'includes/db.php';
include 'includes/header.php';

if (!isset($_GET['id'])) header("Location: dashboard.php");

$post_id = $_GET['id'];

// Verify it's their post
$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ? AND type = 'offer'");
$stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
$stmt->execute();
if ($stmt->get_result()->num_rows == 0) header("Location: dashboard.php");

// Handle accept action (multiple allowed)
if (isset($_GET['action']) && $_GET['action'] == 'accept' && isset($_GET['call_id'])) {
    $call_id = $_GET['call_id'];

    // Check if call exists for this post
    $check_stmt = $conn->prepare("SELECT seeker_id FROM calls WHERE id = ? AND post_id = ?");
    $check_stmt->bind_param("ii", $call_id, $post_id);
    $check_stmt->execute();
    $call = $check_stmt->get_result()->fetch_assoc();

    if ($call) {
        // Accept this call (no reset, multiple ok)
        $accept_stmt = $conn->prepare("UPDATE calls SET accepted = 1 WHERE id = ?");
        $accept_stmt->bind_param("i", $call_id);
        $accept_stmt->execute();

        // Get post title for notification
        $post_stmt = $conn->prepare("SELECT title FROM posts WHERE id = ?");
        $post_stmt->bind_param("i", $post_id);
        $post_stmt->execute();
        $post_title = $post_stmt->get_result()->fetch_assoc()['title'];

        // Send notification to seeker
        $message = "Your call on post '<a href=\"post.php?id=$post_id\">$post_title</a>' has been accepted!";
        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notify_stmt->bind_param("is", $call['seeker_id'], $message);
        $notify_stmt->execute();

        $message_success = "Call accepted and notification sent.";
    } else {
        $message_error = "Invalid call.";
    }
}

// Fetch calls
$call_stmt = $conn->prepare("SELECT c.*, u.username FROM calls c JOIN users u ON c.seeker_id = u.id WHERE c.post_id = ? ORDER BY c.created_at DESC");
$call_stmt->bind_param("i", $post_id);
$call_stmt->execute();
$calls = $call_stmt->get_result();
?>

<link rel="stylesheet" href="assets/css/view_calls.css">

<div class="view-calls-container">
    <div class="view-calls-wrapper">
        <nav class="view-calls-top-nav">
            <a href="dashboard.php" class="view-calls-back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </nav>

        <?php if (isset($message_success)): ?>
            <div class="view-calls-alert view-calls-alert-success">
                <span class="view-calls-alert-icon">✓</span>
                <?php echo $message_success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($message_error)): ?>
            <div class="view-calls-alert view-calls-alert-error">
                <span class="view-calls-alert-icon">✕</span>
                <?php echo $message_error; ?>
            </div>
        <?php endif; ?>

        <header class="view-calls-header">
            <div class="view-calls-header-content">
                <h1 class="view-calls-page-title">Calls for Your Post</h1>
            </div>
            <div class="view-calls-counter">
                <span class="view-calls-count"><?php echo $calls->num_rows; ?></span>
                <span class="view-calls-count-label">Calls</span>
            </div>
        </header>

        <?php if ($calls->num_rows == 0): ?>
            <div class="view-calls-empty-state">
                <i class="fas fa-inbox view-calls-empty-icon"></i>
                <h2 class="view-calls-empty-title">No Calls Yet</h2>
                <p class="view-calls-empty-text">It looks like there are no calls for this post yet. Check back later!</p>
            </div>
        <?php else: ?>
            <div class="view-calls-list">
                <?php while ($call = $calls->fetch_assoc()): ?>
                    <div class="view-calls-card <?php echo ($call['accepted'] == 1) ? 'view-calls-card-accepted' : ''; ?>">
                        <div class="view-calls-card-top">
                            <div class="view-calls-provider-info">
                                <h3 class="view-calls-provider-name">
                                    From: <a href="profile.php?id=<?php echo $call['seeker_id']; ?>" class="view-calls-provider-link"><?php echo $call['username']; ?></a>
                                </h3>
                            </div>
                            <div class="view-calls-time-price">
                                <span class="view-calls-date"><?php echo date('M d, Y', strtotime($call['created_at'])); ?></span>
                                <span class="view-calls-price">$<?php echo number_format($call['price'], 2); ?></span>
                            </div>
                        </div>

                        <div class="view-calls-card-body">
                            <span class="view-calls-proposal-label">Proposal</span>
                            <p class="view-calls-proposal-text"><?php echo nl2br(htmlspecialchars($call['proposal'])); ?></p>
                        </div>

                        <div class="view-calls-card-footer">
                            <div class="view-calls-left-actions">
                                <?php if ($call['accepted'] == 1): ?>
                                    <span class="view-calls-status-badge view-calls-status-accepted">
                                        <i class="fas fa-check"></i> Accepted
                                    </span>
                                    <?php
                                    $rated_check = $conn->prepare("SELECT id FROM ratings WHERE from_user_id = ? AND to_user_id = ? AND post_id = ?");
                                    $rated_check->bind_param("iii", $_SESSION['user_id'], $call['seeker_id'], $post_id);
                                    $rated_check->execute();
                                    $already_rated = $rated_check->get_result()->num_rows > 0;
                                    ?>
                                    <?php if (!$already_rated): ?>
                                        <a href="rate_user.php?to=<?php echo $call['seeker_id']; ?>&post=<?php echo $post_id; ?>" class="view-calls-action-btn view-calls-rate-btn">
                                            <i class="fas fa-star"></i> Rate Seeker
                                        </a>
                                    <?php else: ?>
                                        <span class="view-calls-status-badge view-calls-status-rated">
                                            <i class="fas fa-star"></i> Rated
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="view_calls.php?id=<?php echo $post_id; ?>&action=accept&call_id=<?php echo $call['id']; ?>" 
                                       class="view-calls-action-btn view-calls-accept-btn" 
                                       onclick="return confirm('Accept this call?')">
                                        <i class="fas fa-check"></i> Accept Call
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>