<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'offer';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "SELECT p.*, u.username, c.name as category_name FROM posts p 
          JOIN users u ON p.user_id = u.id 
          JOIN categories c ON p.category_id = c.id 
          WHERE p.type = ?";

if ($category) {
    $query .= " AND p.category_id = ?";
}

$query .= " LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
if ($category) {
    $stmt->bind_param("siii", $type, $category, $limit, $offset);
} else {
    $stmt->bind_param("sii", $type, $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!-- POSTS LIST PAGE - HTML -->
<div class="posts-list-container">
    <h2 class="posts-list-title"><?php echo ucfirst($type) . " Posts"; ?></h2>

    <form class="posts-list-filter-form" method="GET">
        <select name="category" class="posts-list-filter-select">
            <option value="">All Categories</option>
            <?php
            $cat_result = $conn->query("SELECT * FROM categories");
            while ($cat = $cat_result->fetch_assoc()) {
                echo "<option value='" . $cat['id'] . "' " . ($category == $cat['id'] ? 'selected' : '') . ">" . $cat['name'] . "</option>";
            }
            ?>
        </select>
        <input type="hidden" name="type" class="posts-list-type-input" value="<?php echo $type; ?>">
        <button type="submit" class="posts-list-filter-btn">Filter</button>
    </form>

    <div class="posts-list-grid">
        <?php while ($post = $result->fetch_assoc()): ?>
            <div class="posts-list-card">
                <?php if ($post['image']): ?>
                    <img src="images/uploads/<?php echo $post['image']; ?>" alt="Post Image" class="posts-list-card-image">
                <?php endif; ?>
                <div class="posts-list-card-content">
                    <h3 class="posts-list-card-title">
                        <a href="post.php?id=<?php echo $post['id']; ?>" class="posts-list-card-link"><?php echo $post['title']; ?></a>
                    </h3>
                    <p class="posts-list-card-description"><?php echo substr($post['description'], 0, 200); ?>...</p>
                    <p class="posts-list-card-category"><?php echo $post['category_name']; ?></p>
                    <p class="posts-list-card-author">
                        <a href="profile.php?id=<?php echo $post['user_id']; ?>" class="post-profile-link">
                            <?php echo $post['username']; ?>
                        </a>
                    </p>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <div class="posts-list-pagination">
        <?php for ($i = 1; $i <= 5; $i++) echo "<a href='?page=$i&type=$type&category=$category' class='posts-list-page-link'>$i</a> "; // Expand dynamically 
        ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>