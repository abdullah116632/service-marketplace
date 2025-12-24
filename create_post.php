<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $type = ($_SESSION['role'] == 'provider') ? 'offer' : 'need';
    $category_id = $_POST['category_id'];
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "images/uploads/";
        $image = basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image);
    }

    $stmt = $conn->prepare("INSERT INTO posts (user_id, title, description, image, type, category_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssi", $_SESSION['user_id'], $title, $description, $image, $type, $category_id);
    $stmt->execute();
    header("Location: dashboard.php");
}
?>
<?php include 'includes/header.php'; ?>
<div class="create-post-page">
    <div class="create-post-container">
        <h2 class="create-post-title">Create Post</h2>
        <form method="POST" enctype="multipart/form-data" class="create-post-form">
            <div class="create-post-form-group">
                <label class="create-post-form-label">Title</label>
                <input type="text" name="title" class="create-post-form-input" required>
            </div>
            <div class="create-post-form-group">
                <label class="create-post-form-label">Description</label>
                <textarea name="description" class="create-post-form-textarea" required></textarea>
            </div>
            <div class="create-post-form-group">
                <label class="create-post-form-label">Category</label>
                <select name="category_id" class="create-post-form-select" required>
                    <?php
                    $result = $conn->query("SELECT * FROM categories");
                    while ($cat = $result->fetch_assoc()) {
                        echo "<option value='" . $cat['id'] . "'>" . $cat['name'] . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="create-post-form-group">
                <label class="create-post-form-label">Image</label>
                <input type="file" name="image" class="create-post-form-file">
            </div>
            <button type="submit" class="create-post-btn">Create</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>