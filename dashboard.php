<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';
include 'includes/header.php';
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
?>
<div class="dashboard-container">
    <div class="dashboard-wrapper">
        <div class="dashboard-header">
            <h2 class="dashboard-welcome">Welcome, <?php echo htmlspecialchars($role); ?>!</h2>
            <a href="create_post.php" class="dashboard-create-btn">+ Create a Post</a>
        </div>
        <div class="dashboard-posts-section">
            <h3 class="dashboard-section-title">Your Posts</h3>
            <?php
            $stmt = $conn->prepare("SELECT id, title, description, image, type, created_at FROM posts WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 0) {
                echo "<div class='dashboard-no-posts'><p class='dashboard-no-posts-text'>No posts yet. <a href='create_post.php' class='dashboard-link'>Create your first post!</a></p></div>";
            } else {
                echo "<div class='dashboard-posts-grid'>";
                while ($post = $result->fetch_assoc()) {
                    $post_id = $post['id'];
                    $post_title = htmlspecialchars($post['title']);
                    $post_description = htmlspecialchars(substr($post['description'], 0, 100));
                    $post_type = $post['type'];
                    
                    // Image path handling
                    $image_path = 'images/uploads/' . htmlspecialchars($post['image']);
                    $default_image = 'images/uploads/default-post.jpg';
                    $display_image = (!empty($post['image']) && file_exists($image_path)) ? $image_path : $default_image;
                    
                    echo "<div class='dashboard-post-card'>";
                    
                    // Post Image Section
                    echo "<div class='dashboard-post-image-container'>";
                    echo "<img src='" . $display_image . "' alt='" . $post_title . "' class='dashboard-post-image' onerror=\"this.src='images/uploads/default-post.jpg'\">";
                    echo "<span class='dashboard-post-type-badge dashboard-post-badge-" . htmlspecialchars($post_type) . "'>" . ucfirst($post_type) . "</span>";
                    echo "</div>";
                    
                    // Post Content Section
                    echo "<div class='dashboard-post-body'>";
                    echo "<div class='dashboard-post-header'>";
                    echo "<h4 class='dashboard-post-title'><a href='post.php?id=" . $post_id . "' class='dashboard-post-link'>" . $post_title . "</a></h4>";
                    echo "</div>";
                    echo "<p class='dashboard-post-description'>" . $post_description . "...</p>";
                    
                    // Post Stats Section
                    echo "<div class='dashboard-post-stats'>";
                    if ($role == 'seeker' && $post_type == 'need') {
                        $bid_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM bids WHERE post_id = ?");
                        $bid_count_stmt->bind_param("i", $post_id);
                        $bid_count_stmt->execute();
                        $bid_count = $bid_count_stmt->get_result()->fetch_assoc()['count'];
                        echo "<span class='dashboard-stat-badge'><strong>" . $bid_count . "</strong> Bids</span>";
                    } elseif ($role == 'provider' && $post_type == 'offer') {
                        $call_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM calls WHERE post_id = ?");
                        $call_count_stmt->bind_param("i", $post_id);
                        $call_count_stmt->execute();
                        $call_count = $call_count_stmt->get_result()->fetch_assoc()['count'];
                        echo "<span class='dashboard-stat-badge'><strong>" . $call_count . "</strong> Calls</span>";
                    } else {
                        echo "<span class='dashboard-stat-badge'></span>"; // Placeholder for consistency
                    }
                    echo "<div class='dashboard-actions'>";
                    if ($role == 'seeker' && $post_type == 'need') {
                        echo "<a href='view_bids.php?id=" . $post_id . "' class='dashboard-view-btn'>View Bids →</a>";
                    } elseif ($role == 'provider' && $post_type == 'offer') {
                        echo "<a href='view_calls.php?id=" . $post_id . "' class='dashboard-view-btn'>View Calls →</a>";
                    }
                    echo "<a href='update_post.php?id=" . $post_id . "' class='dashboard-update-btn'>Update</a>";
                    echo "<a href='delete_post.php?id=" . $post_id . "' class='dashboard-delete-btn' onclick=\"return confirm('Are you sure you want to delete this post?');\">Delete</a>";
                    echo "</div>";
                    echo "</div>";
                    
                    echo "</div>";
                    echo "</div>";
                }
                echo "</div>";
            }
            $stmt->close();
            ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>