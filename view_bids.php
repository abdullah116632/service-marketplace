<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seeker') header("Location: dashboard.php");
include 'includes/db.php';
include 'includes/header.php';

if (!isset($_GET['id'])) header("Location: dashboard.php");

$post_id = intval($_GET['id']);

// Verify it's their post
$stmt = $conn->prepare("SELECT id, title, description FROM posts WHERE id = ? AND user_id = ? AND type = 'need'");
$stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
$stmt->execute();
$post_result = $stmt->get_result();
if ($post_result->num_rows == 0) header("Location: dashboard.php");
$post = $post_result->fetch_assoc();

$message_success = '';
$message_error = '';

// Handle accept action
if (isset($_GET['action']) && $_GET['action'] == 'accept' && isset($_GET['bid_id'])) {
    $bid_id = intval($_GET['bid_id']);

    // Check if bid exists for this post
    $check_stmt = $conn->prepare("SELECT provider_id FROM bids WHERE id = ? AND post_id = ?");
    $check_stmt->bind_param("ii", $bid_id, $post_id);
    $check_stmt->execute();
    $bid = $check_stmt->get_result()->fetch_assoc();

    if ($bid) {
        // Reset all bids for this post to not accepted
        $reset_stmt = $conn->prepare("UPDATE bids SET accepted = 0 WHERE post_id = ?");
        $reset_stmt->bind_param("i", $post_id);
        $reset_stmt->execute();

        // Accept this bid
        $accept_stmt = $conn->prepare("UPDATE bids SET accepted = 1 WHERE id = ?");
        $accept_stmt->bind_param("i", $bid_id);
        $accept_stmt->execute();

        // Get post title for notification
        $post_title = htmlspecialchars($post['title']);

        // Send notification to bidder (provider)
        $message = "Your bid on post '<a href=\"post.php?id=$post_id\">$post_title</a>' has been accepted!";
        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notify_stmt->bind_param("is", $bid['provider_id'], $message);
        $notify_stmt->execute();

        $message_success = "Bid accepted and notification sent to provider.";
    } else {
        $message_error = "Invalid bid or bid does not belong to this post.";
    }
}

// Fetch bids with provider information
$bid_stmt = $conn->prepare("SELECT b.id, b.provider_id, b.price, b.proposal, b.accepted, b.created_at, u.username FROM bids b JOIN users u ON b.provider_id = u.id WHERE b.post_id = ? ORDER BY b.accepted DESC, b.created_at DESC");
$bid_stmt->bind_param("i", $post_id);
$bid_stmt->execute();
$bids = $bid_stmt->get_result();

// Check if there's already an accepted bid
$has_accepted = false;
$all_bids = [];
while ($row = $bids->fetch_assoc()) {
    $all_bids[] = $row;
    if ($row['accepted'] == 1) {
        $has_accepted = true;
    }
}
?>

<div class="view-bids-container">
    <div class="view-bids-wrapper">
        
        <!-- Back Button at Top -->
        <div class="view-bids-top-nav">
            <a href="dashboard.php" class="view-bids-back-btn">← Back to Dashboard</a>
        </div>
        
        <!-- Messages -->
        <?php if (!empty($message_success)): ?>
            <div class="view-bids-alert view-bids-alert-success">
                <span class="view-bids-alert-icon">✓</span>
                <?php echo htmlspecialchars($message_success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($message_error)): ?>
            <div class="view-bids-alert view-bids-alert-error">
                <span class="view-bids-alert-icon">✕</span>
                <?php echo htmlspecialchars($message_error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="view-bids-header">
            <div class="view-bids-header-content">
                <h1 class="view-bids-page-title">Bids Received</h1>
                <p class="view-bids-post-title">Post: <strong><?php echo htmlspecialchars($post['title']); ?></strong></p>
            </div>
            <div class="view-bids-counter">
                <span class="view-bids-count"><?php echo count($all_bids); ?></span>
                <span class="view-bids-count-label">Total Bids</span>
            </div>
        </div>
        
        <!-- Bids List -->
        <div class="view-bids-list">
            <?php if (count($all_bids) == 0): ?>
                <div class="view-bids-empty-state">
                    <div class="view-bids-empty-icon">📭</div>
                    <h3 class="view-bids-empty-title">No Bids Yet</h3>
                    <p class="view-bids-empty-text">You haven't received any bids on this post. Check back later or share your post to get more responses.</p>
                </div>
            <?php else: ?>
                <?php foreach ($all_bids as $index => $bid): ?>
                    <div class="view-bids-card <?php echo ($bid['accepted'] == 1) ? 'view-bids-card-accepted' : ''; ?>">
                        
                        <!-- Card Header -->
                        <div class="view-bids-card-top">
                            <div class="view-bids-provider-info">
                                <h3 class="view-bids-provider-name">
                                    <a href="profile.php?id=<?php echo $bid['provider_id']; ?>" class="view-bids-provider-link">
                                        <?php echo htmlspecialchars($bid['username']); ?>
                                    </a>
                                </h3>
                                <div class="view-bids-bid-number">Bid #<?php echo ($index + 1); ?></div>
                            </div>
                            <div class="view-bids-time-price">
                                <div class="view-bids-date">
                                    <?php echo date('M d, Y H:i', strtotime($bid['created_at'])); ?>
                                </div>
                                <div class="view-bids-price">
                                    $<?php echo number_format($bid['price'], 2); ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Body -->
                        <div class="view-bids-card-body">
                            <div class="view-bids-proposal-label">Proposal:</div>
                            <div class="view-bids-proposal-text">
                                <?php echo nl2br(htmlspecialchars($bid['proposal'])); ?>
                            </div>
                        </div>
                        
                        <!-- Card Footer with Actions -->
                        <div class="view-bids-card-footer">
                            <div class="view-bids-left-actions">
                                <?php if ($bid['accepted'] == 1): ?>
                                    <div class="view-bids-status-badge view-bids-status-accepted">
                                        ✓ Accepted
                                    </div>
                                    <?php
                                    $rated_check = $conn->prepare("SELECT id FROM ratings WHERE from_user_id = ? AND to_user_id = ? AND post_id = ?");
                                    $rated_check->bind_param("iii", $_SESSION['user_id'], $bid['provider_id'], $post_id);
                                    $rated_check->execute();
                                    $already_rated = $rated_check->get_result()->num_rows > 0;
                                    ?>
                                    <?php if (!$already_rated): ?>
                                        <a href="rate_user.php?to=<?php echo $bid['provider_id']; ?>&post=<?php echo $post_id; ?>" class="view-bids-action-btn view-bids-rate-btn">
                                            ⭐ Rate Provider
                                        </a>
                                    <?php else: ?>
                                        <div class="view-bids-status-badge view-bids-status-rated">
                                            ✓ You Rated This Provider
                                        </div>
                                    <?php endif; ?>
                                <?php elseif (!$has_accepted): ?>
                                    <a href="view_bids.php?id=<?php echo $post_id; ?>&action=accept&bid_id=<?php echo $bid['id']; ?>" 
                                       class="view-bids-action-btn view-bids-accept-btn"
                                       onclick="return confirm('Are you sure you want to accept this bid?')">
                                        ✓ Accept Bid
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>