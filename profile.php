<?php
session_start();

include 'includes/db.php';
include 'includes/header.php';

/*
  Profile access logic:
  - If ?id is present → public profile view
  - Else if logged in → own profile
  - Else → redirect (no profile to show)
*/

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
} elseif (isset($_SESSION['user_id'])) {
    $id = intval($_SESSION['user_id']);
} else {
    header("Location: dashboard.php");
    exit;
}

/* Fetch user data */
$stmt = $conn->prepare("SELECT id, username, role, email, phone, bio, profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user_result = $stmt->get_result();

if ($user_result->num_rows === 0) {
    header("Location: dashboard.php");
    exit;
}

$user = $user_result->fetch_assoc();

/* Check ownership */
$is_own_profile = (isset($_SESSION['user_id']) && $id == $_SESSION['user_id']);
?>

<div class="profile-container">
    <div class="profile-wrapper">

        <!-- Back Button -->
        <div class="profile-back-nav">
            <a href="dashboard.php" class="profile-back-btn">← Back to Dashboard</a>
        </div>

        <!-- Profile Header -->
        <div class="profile-header-card">
            <div class="profile-image-wrapper">
                <?php if (!empty($user['profile_image']) && file_exists('images/uploads/' . $user['profile_image'])): ?>
                    <img src="images/uploads/<?php echo htmlspecialchars($user['profile_image']); ?>"
                         alt="<?php echo htmlspecialchars($user['username']); ?>"
                         class="profile-image"
                         onerror="this.src='images/default.jpg'">
                <?php else: ?>
                    <img src="images/default.jpg" alt="Default Profile" class="profile-image">
                <?php endif; ?>

                <div class="profile-role-badge profile-badge-<?php echo htmlspecialchars($user['role']); ?>">
                    <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                </div>
            </div>

            <div class="profile-header-content">
                <h1 class="profile-username"><?php echo htmlspecialchars($user['username']); ?></h1>

                <!-- Rating -->
                <?php
                $avg_stmt = $conn->prepare(
                    "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total 
                     FROM ratings WHERE to_user_id = ?"
                );
                $avg_stmt->bind_param("i", $id);
                $avg_stmt->execute();
                $rating_data = $avg_stmt->get_result()->fetch_assoc();

                $avg_rating = $rating_data['avg_rating'] ? round($rating_data['avg_rating'], 1) : 0;
                $total_ratings = $rating_data['total'];
                ?>

                <div class="profile-rating">
                    <div class="profile-stars">
                        <?php
                        $full_stars = floor($avg_rating);
                        $has_half = ($avg_rating - $full_stars) >= 0.5;

                        for ($i = 0; $i < 5; $i++) {
                            if ($i < $full_stars) {
                                echo '<span class="profile-star profile-star-full">★</span>';
                            } elseif ($i == $full_stars && $has_half) {
                                echo '<span class="profile-star profile-star-half">★</span>';
                            } else {
                                echo '<span class="profile-star profile-star-empty">★</span>';
                            }
                        }
                        ?>
                    </div>

                    <div class="profile-rating-info">
                        <span class="profile-rating-value"><?php echo $avg_rating; ?></span>
                        <span class="profile-rating-count">
                            (<?php echo $total_ratings; ?> <?php echo $total_ratings == 1 ? 'review' : 'reviews'; ?>)
                        </span>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="profile-contact-info">
                    <div class="profile-contact-item">
                        <span class="profile-contact-label">Email:</span>
                        <span class="profile-contact-value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>

                    <?php if (!empty($user['phone'])): ?>
                        <div class="profile-contact-item">
                            <span class="profile-contact-label">Phone:</span>
                            <span class="profile-contact-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Edit Button (Owner Only) -->
                <?php if ($is_own_profile): ?>
                    <div class="profile-action-buttons">
                        <a href="edit_profile.php" class="profile-btn profile-btn-primary">
                            ✎ Edit Profile
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bio -->
        <?php if (!empty($user['bio'])): ?>
            <div class="profile-bio-card">
                <h3 class="profile-section-title">About</h3>
                <p class="profile-bio-text">
                    <?php echo nl2br(htmlspecialchars($user['bio'])); ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Reviews -->
        <div class="profile-reviews-card">
            <h3 class="profile-section-title">Reviews</h3>

            <?php
            $reviews_stmt = $conn->prepare(
                "SELECT r.rating, r.comment, r.created_at, u.username
                 FROM ratings r
                 JOIN users u ON r.from_user_id = u.id
                 WHERE r.to_user_id = ?
                 ORDER BY r.created_at DESC"
            );
            $reviews_stmt->bind_param("i", $id);
            $reviews_stmt->execute();
            $reviews = $reviews_stmt->get_result();
            ?>

            <?php if ($reviews->num_rows === 0): ?>
                <p class="profile-no-reviews-text">No reviews yet.</p>
            <?php else: ?>
                <div class="profile-reviews-list">
                    <?php while ($review = $reviews->fetch_assoc()): ?>
                        <div class="profile-review-item">
                            <div class="profile-review-header">
                                <h4><?php echo htmlspecialchars($review['username']); ?></h4>
                                <span><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                            </div>

                            <div class="profile-review-rating">
                                <?php
                                for ($i = 0; $i < 5; $i++) {
                                    echo ($i < $review['rating'])
                                        ? '<span class="profile-review-star-full">★</span>'
                                        : '<span class="profile-review-star-empty">★</span>';
                                }
                                ?>
                                <?php echo $review['rating']; ?>/5
                            </div>

                            <?php if (!empty($review['comment'])): ?>
                                <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
