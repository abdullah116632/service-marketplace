<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['to']) || !isset($_GET['post'])) {
    echo "<div class='rate-user-container'><p>Invalid request.</p></div>";
    include 'includes/footer.php';
    exit;
}

$to_user_id   = (int)$_GET['to'];
$post_id      = (int)$_GET['post'];
$from_user_id = $_SESSION['user_id'];

// === Step 1: Get post owner (who created the post) ===
$post_owner_stmt = $conn->prepare("SELECT user_id, title FROM posts WHERE id = ?");
$post_owner_stmt->bind_param("i", $post_id);
$post_owner_stmt->execute();
$post_result = $post_owner_stmt->get_result();

if ($post_result->num_rows == 0) {
    echo "<div class='rate-user-container'><p>Post not found.</p></div>";
    include 'includes/footer.php';
    exit;
}

$post = $post_result->fetch_assoc();
$post_owner_id = $post['user_id'];
$post_title    = $post['title'];

// === Step 2: Determine if this is a valid accepted deal ===
// Case 1: Seeker (post owner) rating Provider (via accepted bid)
$is_bid = false;
if ($_SESSION['role'] === 'seeker' && $post_owner_id === $from_user_id) {
    $bid_stmt = $conn->prepare("SELECT provider_id FROM bids WHERE post_id = ? AND accepted = 1");
    $bid_stmt->bind_param("i", $post_id);
    $bid_stmt->execute();
    $bid = $bid_stmt->get_result()->fetch_assoc();

    if ($bid && $bid['provider_id'] == $to_user_id) {
        $is_bid = true;
    }
}

// Case 2: Provider (post owner) rating Seeker (via accepted call)
$is_call = false;
if ($_SESSION['role'] === 'provider' && $post_owner_id === $from_user_id) {
    $call_stmt = $conn->prepare("SELECT seeker_id FROM calls WHERE post_id = ? AND accepted = 1");
    $call_stmt->bind_param("i", $post_id);
    $call_stmt->execute();
    $call = $call_stmt->get_result()->fetch_assoc();

    if ($call && $call['seeker_id'] == $to_user_id) {
        $is_call = true;
    }
}

if (!$is_bid && !$is_call) {
    echo "<div class='rate-user-container'><p>You cannot rate this user. Only after accepting a bid/call.</p></div>";
    include 'includes/footer.php';
    exit;
}

// === Step 3: Check if already rated ===
$check_stmt = $conn->prepare("SELECT id FROM ratings WHERE from_user_id = ? AND to_user_id = ? AND post_id = ?");
$check_stmt->bind_param("iii", $from_user_id, $to_user_id, $post_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    echo "<div class='rate-user-container'><p>You have already rated this user for this deal.</p></div>";
    include 'includes/footer.php';
    exit;
}

// === Step 4: Handle rating submission ===
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating  = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating from 1 to 5.";
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO ratings (from_user_id, to_user_id, post_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("iiiis", $from_user_id, $to_user_id, $post_id, $rating, $comment);

        if ($insert_stmt->execute()) {
            // Send notification
            include 'includes/notification_helper.php';

            $from_user_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
            $from_user_stmt->bind_param("i", $from_user_id);
            $from_user_stmt->execute();
            $from_name = $from_user_stmt->get_result()->fetch_assoc()['username'];

            $msg = "$from_name rated you $rating star(s) on post '<a href=\"post.php?id=$post_id\">$post_title</a>'.";
            if ($comment) $msg .= "<br>Comment: " . htmlspecialchars($comment);

            send_notification($to_user_id, $msg);

            echo "<div class='rate-user-alert rate-user-alert-success'><span class='rate-user-alert-icon'>✓</span>Thank you! Your rating has been submitted.</div>";
        } else {
            $error = "Error saving rating.";
        }
    }
}

// === Step 5: Show rating form ===
$to_user_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$to_user_stmt->bind_param("i", $to_user_id);
$to_user_stmt->execute();
$to_user = $to_user_stmt->get_result()->fetch_assoc();
?>

<link rel="stylesheet" href="assets/css/rate_user.css">

<div class="rate-user-container">
    <div class="rate-user-wrapper">
        <nav class="rate-user-top-nav">
            <a href="post.php?id=<?php echo $post_id; ?>" class="rate-user-back-btn">
                <i class="fas fa-arrow-left"></i> Back to Post
            </a>
        </nav>

        <?php if (isset($error)): ?>
            <div class="rate-user-alert rate-user-alert-error">
                <span class="rate-user-alert-icon">✕</span>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <header class="rate-user-header">
            <div class="rate-user-header-content">
                <h1 class="rate-user-page-title">Rate <?php echo htmlspecialchars($to_user['username']); ?></h1>
                <p class="rate-user-post-title">Post: <strong><?php echo htmlspecialchars($post_title); ?></strong></p>
            </div>
        </header>

        <form method="POST" class="rate-user-form">
            <div class="rate-user-form-group">
                <label class="rate-user-form-label">Rating (1–5 stars)</label>
                <select name="rating" class="rate-user-form-select" required>
                    <option value="">-- Select Rating --</option>
                    <option value="5">5 stars - Excellent</option>
                    <option value="4">4 stars - Very Good</option>
                    <option value="3">3 stars - Average</option>
                    <option value="2">2 stars - Below Average</option>
                    <option value="1">1 star - Poor</option>
                </select>
            </div>

            <div class="rate-user-form-group">
                <label class="rate-user-form-label">Comment (optional)</label>
                <textarea name="comment" class="rate-user-form-textarea" rows="4" placeholder="Share your experience..."></textarea>
            </div>

            <div class="rate-user-form-actions">
                <button type="submit" class="rate-user-submit-btn">Submit Rating</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>