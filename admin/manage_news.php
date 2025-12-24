<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../includes/db.php';
include '../includes/header.php';

$message_success = '';
$message_error = '';
$edit_id = null;
$edit_news = null;

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM job_news WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message_success = "News deleted successfully.";
    } else {
        $message_error = "Error deleting news.";
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $image   = '';

    if (empty($title) || empty($content)) {
        $message_error = "Title and content are required.";
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = basename($_FILES["image"]["name"]);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $unique_name = time() . '_' . $filename;
                $target = "../images/news/" . $unique_name;
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target)) {
                    $image = $unique_name;
                }
            }
        }

        if (isset($_POST['id']) && $_POST['id']) {
            // Update
            $id = intval($_POST['id']);
            if ($image) {
                $stmt = $conn->prepare("UPDATE job_news SET title = ?, content = ?, image = ? WHERE id = ?");
                $stmt->bind_param("sssi", $title, $content, $image, $id);
            } else {
                $stmt = $conn->prepare("UPDATE job_news SET title = ?, content = ? WHERE id = ?");
                $stmt->bind_param("ssi", $title, $content, $id);
            }
            $stmt->execute();
            $message_success = "News updated successfully.";
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO job_news (title, content, image) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $title, $content, $image);
            $stmt->execute();
            $message_success = "News added successfully.";
        }
    }
}

// Check if editing
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM job_news WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_news = $stmt->get_result()->fetch_assoc();
}

// Fetch all news
$result = $conn->query("SELECT id, title, content, image, created_at FROM job_news ORDER BY created_at DESC");
$total_news = $result->num_rows;
?>

<div class="manage-news-container">
    <div class="manage-news-wrapper">
        
        <!-- Back Button -->
        <div class="manage-news-back-nav">
            <a href="index.php" class="manage-news-back-btn">← Back to Dashboard</a>
        </div>
        
        <!-- Messages -->
        <?php if (!empty($message_success)): ?>
            <div class="manage-news-alert manage-news-alert-success">
                <span class="manage-news-alert-icon">✓</span>
                <?php echo htmlspecialchars($message_success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($message_error)): ?>
            <div class="manage-news-alert manage-news-alert-error">
                <span class="manage-news-alert-icon">✕</span>
                <?php echo htmlspecialchars($message_error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="manage-news-header">
            <div class="manage-news-header-content">
                <h1 class="manage-news-title">Manage Job News & Blog</h1>
                <p class="manage-news-subtitle">Create, edit, and manage news articles and blog posts</p>
            </div>
            <div class="manage-news-counter">
                <span class="manage-news-count"><?php echo $total_news; ?></span>
                <span class="manage-news-count-label">Total News</span>
            </div>
        </div>
        
        <!-- Add/Edit Form Section -->
        <div class="manage-news-form-section">
            <button class="manage-news-form-toggle" onclick="document.querySelector('.manage-news-form-wrapper').classList.toggle('manage-news-form-active')">
                <span class="manage-news-form-toggle-icon">+</span>
                <?php echo $edit_id ? 'Edit News' : 'Add New News'; ?>
            </button>
            
            <div class="manage-news-form-wrapper <?php echo $edit_id ? 'manage-news-form-active' : ''; ?>">
                <form method="POST" enctype="multipart/form-data" class="manage-news-form">
                    <input type="hidden" name="id" value="<?php echo $edit_id ?? ''; ?>">
                    
                    <div class="manage-news-form-group">
                        <label class="manage-news-form-label">Title *</label>
                        <input type="text" name="title" required class="manage-news-form-input" 
                               value="<?php echo $edit_news ? htmlspecialchars($edit_news['title']) : ''; ?>"
                               placeholder="Enter news title">
                    </div>
                    
                    <div class="manage-news-form-group">
                        <label class="manage-news-form-label">Content *</label>
                        <textarea name="content" rows="6" required class="manage-news-form-textarea" 
                                  placeholder="Enter news content"><?php echo $edit_news ? htmlspecialchars($edit_news['content']) : ''; ?></textarea>
                    </div>
                    
                    <div class="manage-news-form-group">
                        <label class="manage-news-form-label">Image <?php echo $edit_id ? '(optional)' : ''; ?></label>
                        <input type="file" name="image" accept="image/*" class="manage-news-form-file">
                        <?php if ($edit_news && $edit_news['image']): ?>
                            <div class="manage-news-current-image">
                                <p class="manage-news-current-image-label">Current Image:</p>
                                <img src="../images/news/<?php echo htmlspecialchars($edit_news['image']); ?>" alt="Current image" class="manage-news-current-image-preview">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="manage-news-form-buttons">
                        <button type="submit" class="manage-news-form-btn manage-news-form-btn-primary">
                            <?php echo $edit_id ? '✎ Update News' : '+ Save News'; ?>
                        </button>
                        <?php if ($edit_id): ?>
                            <a href="manage_news.php" class="manage-news-form-btn manage-news-form-btn-secondary">
                                ✕ Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- News List Section -->
        <div class="manage-news-list-section">
            <h2 class="manage-news-list-title">All News & Articles</h2>
            
            <?php if ($total_news == 0): ?>
                <div class="manage-news-empty-state">
                    <div class="manage-news-empty-icon">📰</div>
                    <h3 class="manage-news-empty-title">No News Yet</h3>
                    <p class="manage-news-empty-text">Start creating news articles and blog posts to engage your community.</p>
                </div>
            <?php else: ?>
                <div class="manage-news-grid">
                    <?php $item_number = 1; while ($news = $result->fetch_assoc()): ?>
                        <div class="manage-news-card">
                            
                            <!-- Card Header -->
                            <div class="manage-news-card-header">
                                <h3 class="manage-news-card-title">
                                    <?php echo htmlspecialchars(substr($news['title'], 0, 50)); ?>
                                    <?php if (strlen($news['title']) > 50) echo '...'; ?>
                                </h3>
                                <span class="manage-news-card-id">#<?php echo $news['id']; ?></span>
                            </div>
                            
                            <!-- Card Image -->
                            <?php if ($news['image'] && file_exists("../images/news/" . $news['image'])): ?>
                                <div class="manage-news-card-image-wrapper">
                                    <img src="../images/news/<?php echo htmlspecialchars($news['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($news['title']); ?>" 
                                         class="manage-news-card-image">
                                </div>
                            <?php else: ?>
                                <div class="manage-news-card-image-placeholder">
                                    <span class="manage-news-placeholder-icon">🖼</span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Card Content -->
                            <div class="manage-news-card-content">
                                <p class="manage-news-card-excerpt">
                                    <?php echo htmlspecialchars(substr(strip_tags($news['content']), 0, 120)); ?>...
                                </p>
                                <div class="manage-news-card-meta">
                                    <span class="manage-news-card-date">
                                        📅 <?php echo date('M d, Y', strtotime($news['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Card Actions -->
                            <div class="manage-news-card-actions">
                                <a href="?edit=<?php echo $news['id']; ?>" class="manage-news-card-btn manage-news-card-btn-edit">
                                    ✎ Edit
                                </a>
                                <a href="?delete=<?php echo $news['id']; ?>" class="manage-news-card-btn manage-news-card-btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this news? This action cannot be undone.')">
                                    🗑 Delete
                                </a>
                            </div>
                        </div>
                    <?php $item_number++; endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>