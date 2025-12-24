<?php 
session_start(); 
include 'includes/header.php'; 
?>

<section class="hero">
    <div class="hero-container">
        <div class="hero-content">
            <h1 class="hero-title">Welcome to Service Marketplace</h1>
            <p class="hero-description">Connect service providers and seekers easily.</p>
            <a href="posts.php" class="btn btn-primary">Browse Services</a>
        </div>
    </div>
</section>

<!-- === 1. Featured Services (FIRST) === -->
<section class="featured-services">
    <div class="featured-container">
        <h2 class="featured-title">Featured Services</h2>
        <?php
        $featured_query = "
            SELECT p.id, p.title, p.description, p.image, p.type, p.user_id, u.username, c.name as category_name
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN categories c ON p.category_id = c.id
            ORDER BY RAND()
            LIMIT 4
        ";
        $featured_result = $conn->query($featured_query);
        ?>
        <?php if ($featured_result && $featured_result->num_rows > 0): ?>
            <div class="featured-grid">
                <?php while ($post = $featured_result->fetch_assoc()): ?>
                    <div class="featured-card">
                        <?php if ($post['image']): ?>
                            <img src="images/uploads/<?php echo $post['image']; ?>" alt="Post Image" class="featured-card-image">
                        <?php endif; ?>
                        <div class="featured-card-content">
                            <h3 class="featured-card-title">
                                <a href="post.php?id=<?php echo $post['id']; ?>" class="featured-card-link"><?php echo $post['title']; ?></a>
                            </h3>
                            <p class="featured-card-description"><?php echo substr($post['description'], 0, 200); ?>...</p>
                            <p class="featured-card-category"><?php echo $post['category_name']; ?></p>
                            <p class="featured-card-author">
                                <a href="profile.php?id=<?php echo $post['user_id']; ?>" class="featured-profile-link">
                                    <?php echo $post['username']; ?>
                                </a>
                            </p>
                            <span class="featured-type-badge <?php echo strtolower($post['type']); ?>">
                                <?php echo ucfirst($post['type']); ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="featured-no-posts">
                <i class="fas fa-inbox"></i>
                <p>No services available yet.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- === 2. Job News Section (NOW BELOW) === -->
<?php
$news_result = $conn->query("
    SELECT id, title, content, image, created_at 
    FROM job_news 
    ORDER BY created_at DESC 
    LIMIT 3
");
?>

<?php if ($news_result && $news_result->num_rows > 0): ?>
<section class="latest-news">
    <div class="news-container">
        <h2 class="news-title">Latest Job Opportunities & News</h2>

        <div class="news-grid">
            <?php while ($news = $news_result->fetch_assoc()): ?>
                <div class="news-card" onclick="window.location='news.php?id=<?php echo $news['id']; ?>'">
                    <div class="news-image-wrapper">
                        <?php if ($news['image']): ?>
                            <img src="images/news/<?php echo $news['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($news['title']); ?>"
                                 class="news-image">
                        <?php else: ?>
                            <div class="news-image-placeholder">
                                <i class="fas fa-newspaper"></i>
                            </div>
                        <?php endif; ?>
                        <div class="news-overlay"></div>
                    </div>

                    <div class="news-content">
                        <h3 class="news-title-card">
                            <?php echo htmlspecialchars($news['title']); ?>
                        </h3>
                        <p class="news-excerpt">
                            <?php echo substr(strip_tags($news['content']), 0, 120); ?>...
                        </p>
                        <div class="news-meta">
                            <i class="fas fa-calendar-alt"></i>
                            <span class="news-date">
                                <?php echo date('M j, Y', strtotime($news['created_at'])); ?>
                            </span>
                        </div>
                        <div class="news-read-more">
                            <span class="read-more-text">Read More</span>
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>