<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';
include 'includes/notification_helper.php';

if (!isset($_GET['id'])) header("Location: posts.php");

// Fetch post
$stmt = $conn->prepare("SELECT p.*, u.username, u.bio, u.profile_image, c.name as category_name FROM posts p 
                        JOIN users u ON p.user_id = u.id 
                        JOIN categories c ON p.category_id = c.id 
                        WHERE p.id = ?");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) header("Location: posts.php");

// Handle bid submission (existing for needs)
// ---------- BID HANDLING (provider → seeker) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bid_submit']) && 
    isset($_SESSION['user_id']) && $_SESSION['role'] == 'provider' && $post['type'] == 'need') {

    $post_id     = $_GET['id'];
    $provider_id = $_SESSION['user_id'];
    $proposal    = $_POST['proposal'];
    $price       = (float)$_POST['price'];

    // 1. Get the seeker (owner of the post)
    $owner_stmt = $conn->prepare("SELECT user_id, title FROM posts WHERE id = ?");
    $owner_stmt->bind_param("i", $post_id);
    $owner_stmt->execute();
    $owner_res = $owner_stmt->get_result()->fetch_assoc();
    $seeker_id = $owner_res['user_id'];
    $post_title = $owner_res['title'];

    $check_stmt = $conn->prepare("SELECT id FROM bids WHERE post_id = ? AND provider_id = ?");
    $check_stmt->bind_param("ii", $post_id, $provider_id);
    $check_stmt->execute();
    $existing = $check_stmt->get_result()->num_rows > 0;

    if ($existing) {
        // UPDATE
        $update_stmt = $conn->prepare(
            "UPDATE bids SET proposal = ?, price = ? WHERE post_id = ? AND provider_id = ?"
        );
        $update_stmt->bind_param("sdii", $proposal, $price, $post_id, $provider_id);
        $update_stmt->execute();
        $msg = "Bid updated successfully.";
    } else {
        // INSERT
        $insert_stmt = $conn->prepare(
            "INSERT INTO bids (post_id, provider_id, proposal, price) VALUES (?, ?, ?, ?)"
        );
        $insert_stmt->bind_param("iisd", $post_id, $provider_id, $proposal, $price);
        $insert_stmt->execute();
        $msg = "Bid submitted successfully.";
    }

    // ---------- NOTIFICATION ----------
    $provider_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $provider_stmt->bind_param("i", $provider_id);
    $provider_stmt->execute();
    $provider_name = $provider_stmt->get_result()->fetch_assoc()['username'];

    $notif_msg = "New " . ($existing ? "updated " : "") . "bid from <strong>$provider_name</strong> on your post 
                  '<a href=\"post.php?id=$post_id\">$post_title</a>' – Price: \$$price";

    send_notification($seeker_id, $notif_msg);
    // -----------------------------------------

    $message = $msg;
}

// NEW: Handle call submission for offers
// ---------- CALL HANDLING (seeker → provider) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['call_submit']) && 
    isset($_SESSION['user_id']) && $_SESSION['role'] == 'seeker' && $post['type'] == 'offer') {

    $post_id    = $_GET['id'];
    $seeker_id  = $_SESSION['user_id'];
    $proposal   = $_POST['proposal'];
    $price      = (float)$_POST['price'];

    // 1. Get the provider (owner of the post)
    $owner_stmt = $conn->prepare("SELECT user_id, title FROM posts WHERE id = ?");
    $owner_stmt->bind_param("i", $post_id);
    $owner_stmt->execute();
    $owner_res = $owner_stmt->get_result()->fetch_assoc();
    $provider_id = $owner_res['user_id'];
    $post_title  = $owner_res['title'];

    $check_stmt = $conn->prepare("SELECT id FROM calls WHERE post_id = ? AND seeker_id = ?");
    $check_stmt->bind_param("ii", $post_id, $seeker_id);
    $check_stmt->execute();
    $existing = $check_stmt->get_result()->num_rows > 0;

    if ($existing) {
        // UPDATE
        $update_stmt = $conn->prepare(
            "UPDATE calls SET proposal = ?, price = ? WHERE post_id = ? AND seeker_id = ?"
        );
        $update_stmt->bind_param("sdii", $proposal, $price, $post_id, $seeker_id);
        $update_stmt->execute();
        $msg = "Call updated successfully.";
    } else {
        // INSERT
        $insert_stmt = $conn->prepare(
            "INSERT INTO calls (post_id, seeker_id, proposal, price) VALUES (?, ?, ?, ?)"
        );
        $insert_stmt->bind_param("iisd", $post_id, $seeker_id, $proposal, $price);
        $insert_stmt->execute();
        $msg = "Call submitted successfully.";
    }

    // ---------- NOTIFICATION ----------
    $seeker_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $seeker_stmt->bind_param("i", $seeker_id);
    $seeker_stmt->execute();
    $seeker_name = $seeker_stmt->get_result()->fetch_assoc()['username'];

    $notif_msg = "New " . ($existing ? "updated " : "") . "call from <strong>$seeker_name</strong> on your post 
                  '<a href=\"post.php?id=$post_id\">$post_title</a>' – Offered: \$$price";

    send_notification($provider_id, $notif_msg);
    // -----------------------------------------

    $message = $msg;
}
?>
<div class="post-page">
    <div class="post-container">
        <?php if (isset($message)) echo "<p class='post-success-message'>$message</p>"; ?>
        <h2 class="post-title"><?php echo $post['title']; ?></h2>
        <?php if ($post['image']): ?>
            <img src="images/uploads/<?php echo $post['image']; ?>" 
                 alt="Post Image" class="post-image">
        <?php endif; ?>
        <p class="post-description"><?php echo nl2br($post['description']); ?></p>
        <p class="post-category-tag">Category: <?php echo $post['category_name']; ?></p>
        
        <h3 class="post-section-title">Posted by:</h3>
        <div class="post-profile">
            <img src="<?php echo $post['profile_image'] ? 'images/uploads/' . $post['profile_image'] : 'default.jpg'; ?>" 
                 alt="Profile" class="post-profile-image">
            <p class="post-profile-text">
                <a href="profile.php?id=<?php echo $post['user_id']; ?>" class="post-profile-link">
                    <?php echo $post['username']; ?>
                </a>
            </p>
            <p class="post-profile-text"><?php echo $post['bio']; ?></p>
        </div>

        <?php if ($post['type'] == 'need' && isset($_SESSION['user_id']) && $_SESSION['role'] == 'provider'): ?>
            <h3 class="post-section-title">Submit/Edit Bid</h3>
            <form method="POST" class="post-form">
                <input type="hidden" name="bid_submit" value="1">
                <div class="post-form-group">
                    <label class="post-form-label">Proposal</label>
                    <textarea name="proposal" class="post-form-textarea" required placeholder="Describe your offer..."></textarea>
                </div>
                <div class="post-form-group">
                    <label class="post-form-label">Price ($)</label>
                    <input type="number" step="0.01" name="price" class="post-form-input" required>
                </div>
                <button type="submit" class="post-btn">Submit Bid</button>
            </form>
        <?php endif; ?>

        <!-- Similar updates for offer/call forms -->

        <?php if ($post['type'] == 'need' && isset($_SESSION['user_id']) && $_SESSION['role'] == 'seeker' && $post['user_id'] == $_SESSION['user_id']): ?>
            <a href="view_bids.php?id=<?php echo $post['id']; ?>" class="post-btn">View Bids</a>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>