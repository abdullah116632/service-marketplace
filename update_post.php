<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';

$post_id = $_GET['id'] ?? 0;
if ($post_id == 0) header("Location: dashboard.php");

$user_id = $_SESSION['user_id'];

// Fetch current post data and ensure it belongs to the user
$stmt = $conn->prepare("SELECT title, description, image, type, category_id FROM posts WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
if (!$post) header("Location: dashboard.php");

// Fetch categories (assuming categories table with id, name)
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories");
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
while ($cat = $cat_result->fetch_assoc()) {
    $categories[] = $cat;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $type = $_POST['type'] ?? '';
    $category_id = $_POST['category_id'] ?? 0;
    $image = $post['image']; // Keep existing if no new upload

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "images/uploads/";
        $image = basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image);
    }

    $update_stmt = $conn->prepare("UPDATE posts SET title = ?, description = ?, image = ?, type = ?, category_id = ? WHERE id = ? AND user_id = ?");
    $update_stmt->bind_param("ssssiii", $title, $description, $image, $type, $category_id, $post_id, $user_id);
    $update_stmt->execute();
    header("Location: dashboard.php");
    exit;
}
?>

<?php include 'includes/header.php'; ?>

<link rel="stylesheet" href="assets/css/update_post.css">

<div class="up-container">
    <div class="up-card">
        <div class="up-header">
            <a href="dashboard.php" class="up-back-btn">
                <span class="up-back-icon">←</span> Back to Dashboard
            </a>
            <h2 class="up-title">Update Post</h2>
            <div></div> <!-- spacer for alignment -->
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="up-form-group">
                <label class="up-label">Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($post['title'] ?? ''); ?>" required>
            </div>

            <div class="up-form-group">
                <label class="up-label">Description</label>
                <textarea name="description" required><?php echo htmlspecialchars($post['description'] ?? ''); ?></textarea>
            </div>

            <div class="up-form-group">
                <label class="up-label">Type</label>
                <select name="type" required>
                    <option value="need" <?php echo ($post['type'] == 'need') ? 'selected' : ''; ?>>Need</option>
                    <option value="offer" <?php echo ($post['type'] == 'offer') ? 'selected' : ''; ?>>Offer</option>
                </select>
            </div>

            <div class="up-form-group">
                <label class="up-label">Category</label>
                <select name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($post['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="up-form-group">
                <label class="up-label">Image</label>
                <input type="file" name="image" accept="image/*">
                <div class="up-preview-container">
                    <img id="up-preview-img" class="up-preview-img" alt="Image Preview" src="<?php echo !empty($post['image']) ? 'images/uploads/' . htmlspecialchars($post['image']) : ''; ?>" style="<?php echo empty($post['image']) ? 'display: none;' : ''; ?>">
                </div>
            </div>

            <button type="submit" class="up-submit-btn">Save Changes</button>
        </form>
    </div>
</div>

<script>
document.querySelector('input[name="image"]').addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('up-preview-img');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include 'includes/footer.php'; ?>