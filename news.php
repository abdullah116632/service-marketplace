<?php
session_start();
include 'includes/header.php';

if (!isset($_GET['id'])) {
    echo "<div class='sn-container'><p>Invalid news ID.</p></div>";
    include 'includes/footer.php';
    exit;
}

$news_id = (int)$_GET['id'];

// Fetch single news
$stmt = $conn->prepare("
    SELECT title, content, image, created_at 
    FROM job_news 
    WHERE id = ?
");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<div class='sn-container'><p>News not found.</p></div>";
    include 'includes/footer.php';
    exit;
}

$news = $result->fetch_assoc();
?>

<link rel="stylesheet" href="assets/css/single_news.css">

<div class="sn-container">
    <a href="index.php" class="sn-back-btn">Back to Home</a>

    <article class="sn-article">
        <?php if ($news['image']): ?>
            <img src="images/news/<?php echo htmlspecialchars($news['image']); ?>" 
                 alt="<?php echo htmlspecialchars($news['title']); ?>"
                 class="sn-image">
        <?php endif; ?>

        <h1 class="sn-title"><?php echo htmlspecialchars($news['title']); ?></h1>

        <p class="sn-published">
            Published on: <strong><?php echo date('F j, Y \a\t g:i A', strtotime($news['created_at'])); ?></strong>
        </p>

        <div class="sn-content">
            <?php echo nl2br(htmlspecialchars($news['content'])); ?>
        </div>
    </article>

    <div class="sn-footer">
        <a href="index.php" class="sn-back-btn">Back to Home</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>