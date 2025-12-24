<?php
include('db.php');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Marketplace</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/header.js"></script>
    
    <!-- Main Stylesheets -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/hero.css">
    <link rel="stylesheet" href="css/featured-services.css">
    <link rel="stylesheet" href="css/latest-news.css">
    <link rel="stylesheet" href="css/footer.css">
    <link rel="stylesheet" href="css/post.css">
    <link rel="stylesheet" href="css/posts.css">
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="css/signup.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/create_post.css">
    <link rel="stylesheet" href="css/view_bids.css">
    <link rel="stylesheet" href="css/notifications.css">
    <link rel="stylesheet" href="css/profile.css">
    <link rel="stylesheet" href="css/edit_profile.css">
    <link rel="stylesheet" href="css/update_post.css">
    <link rel="stylesheet" href="css/admin_style.css">
    <link rel="stylesheet" href="css/manage_users.css">
    <link rel="stylesheet" href="css/manage_posts.css">
    <link rel="stylesheet" href="css/manage_news.css">
    <link rel="stylesheet" href="css/news.css">
    <link rel="stylesheet" href="css/view_calls.css">
    <link rel="stylesheet" href="css/rate_user.css">

    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='50' font-size='90' font-weight='bold' text-anchor='middle' dominant-baseline='middle' fill='%23667eea'>S</text></svg>">
</head>

<body>
    <nav class="navbar">
        <div class="navbar-container">
            <!-- Logo Section -->
            <div class="navbar-logo">
                <a href="index.php" class="logo-link">
                    <i class="fas fa-handshake logo-icon"></i>
                    <span class="logo-text">Service Marketplace</span>
                </a>
            </div>

            <!-- Toggle Button for Mobile -->
            <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle navigation">
                <span class="toggle-icon"></span>
                <span class="toggle-icon"></span>
                <span class="toggle-icon"></span>
            </button>

            <!-- Navigation Links -->
            <ul class="nav-menu" id="navMenu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="posts.php?type=offer" class="nav-link">Service Offers</a>
                </li>
                <li class="nav-item">
                    <a href="posts.php?type=need" class="nav-link">Service Needs</a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">Dashboard</a>
                    </li>
                    <!-- <li class="nav-item">
                        <a href="create_post.php" class="nav-link nav-link-primary">
                            <i class="fas fa-plus-circle"></i> Create Post
                        </a>
                    </li> -->
                    <li class="nav-item dropdown">
                        <a href="profile.php?id=<?php echo $_SESSION['user_id']; ?>" class="nav-link">
                            <i class="fas fa-user-circle"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <?php
                        $unread_stmt = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0");
                        $unread_stmt->bind_param("i", $_SESSION['user_id']);
                        $unread_stmt->execute();
                        $unread = $unread_stmt->get_result()->fetch_assoc()['unread'];
                        ?>
                        <a href="notifications.php" class="nav-link notification-link">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread > 0): ?>
                                <span class="badge badge-danger"><?php echo $unread; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <li class="nav-item">
                            <a href="admin/index.php" class="nav-link nav-link-admin">
                                <i class="fas fa-shield-alt"></i> Admin Panel
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link nav-link-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="login.php" class="nav-link">Login</a>
                    </li>
                    <li class="nav-item">
                        <a href="signup.php" class="nav-link nav-link-primary">
                            <i class="fas fa-user-plus"></i> Signup
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>




