<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') header("Location: ../login.php");
include '../includes/db.php';
include 'includes/header.php'; 

$providers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'provider'")->fetch_assoc()['count'];
$seekers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'seeker'")->fetch_assoc()['count'];
$total_users = $providers + $seekers;

// Fetch recent posts count
$posts = $conn->query("SELECT COUNT(*) as count FROM posts")->fetch_assoc()['count'];

// Fetch recent bids count
$bids = $conn->query("SELECT COUNT(*) as count FROM bids")->fetch_assoc()['count'];
?>

<div class="admin-dashboard-container">
    <div class="admin-dashboard-wrapper">
        
        <!-- Header Section -->
        <div class="admin-dashboard-header">
            <div class="admin-dashboard-header-content">
                <h1 class="admin-dashboard-title">Admin Dashboard</h1>
                <p class="admin-dashboard-subtitle">Welcome to the administration panel. Manage your platform here.</p>
            </div>
            <div class="admin-dashboard-date">
                <?php echo date('M d, Y • H:i'); ?>
            </div>
        </div>
        
        <!-- Statistics Grid -->
        <div class="admin-dashboard-stats-grid">
            
            <!-- Total Users Card -->
            <div class="admin-dashboard-stat-card admin-dashboard-stat-card-1">
                <div class="admin-dashboard-stat-icon">👥</div>
                <div class="admin-dashboard-stat-content">
                    <h3 class="admin-dashboard-stat-label">Total Users</h3>
                    <p class="admin-dashboard-stat-number"><?php echo $total_users; ?></p>
                </div>
            </div>
            
            <!-- Providers Card -->
            <div class="admin-dashboard-stat-card admin-dashboard-stat-card-2">
                <div class="admin-dashboard-stat-icon">🎯</div>
                <div class="admin-dashboard-stat-content">
                    <h3 class="admin-dashboard-stat-label">Providers</h3>
                    <p class="admin-dashboard-stat-number"><?php echo $providers; ?></p>
                </div>
            </div>
            
            <!-- Seekers Card -->
            <div class="admin-dashboard-stat-card admin-dashboard-stat-card-3">
                <div class="admin-dashboard-stat-icon">🔍</div>
                <div class="admin-dashboard-stat-content">
                    <h3 class="admin-dashboard-stat-label">Seekers</h3>
                    <p class="admin-dashboard-stat-number"><?php echo $seekers; ?></p>
                </div>
            </div>
            
            <!-- Posts Card -->
            <div class="admin-dashboard-stat-card admin-dashboard-stat-card-4">
                <div class="admin-dashboard-stat-icon">📝</div>
                <div class="admin-dashboard-stat-content">
                    <h3 class="admin-dashboard-stat-label">Total Posts</h3>
                    <p class="admin-dashboard-stat-number"><?php echo $posts; ?></p>
                </div>
            </div>
            
        </div>
        
        <!-- Management Buttons Section -->
        <div class="admin-dashboard-actions-section">
            <h2 class="admin-dashboard-actions-title">Management Options</h2>
            
            <div class="admin-dashboard-buttons-grid">
                
                <!-- Manage Users Button -->
                <a href="manage_users.php" class="admin-dashboard-action-btn admin-dashboard-btn-users">
                    <span class="admin-dashboard-btn-icon">👤</span>
                    <span class="admin-dashboard-btn-label">Manage Users</span>
                    <span class="admin-dashboard-btn-arrow">→</span>
                </a>
                
                <!-- Manage Posts Button -->
                <a href="manage_posts.php" class="admin-dashboard-action-btn admin-dashboard-btn-posts">
                    <span class="admin-dashboard-btn-icon">📋</span>
                    <span class="admin-dashboard-btn-label">Manage Posts</span>
                    <span class="admin-dashboard-btn-arrow">→</span>
                </a>
                
                <!-- Manage News Button -->
                <a href="manage_news.php" class="admin-dashboard-action-btn admin-dashboard-btn-news">
                    <span class="admin-dashboard-btn-icon">📰</span>
                    <span class="admin-dashboard-btn-label">Manage Job News</span>
                    <span class="admin-dashboard-btn-arrow">→</span>
                </a>
                
            </div>
        </div>
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>