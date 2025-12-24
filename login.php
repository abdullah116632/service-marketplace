<?php
session_start();
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        header("Location: dashboard.php");
    } else {
        echo "Invalid credentials.";
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="login-container">
    <div class="login-wrapper">
        <div class="login-header">
            <h2 class="login-title">Welcome Back</h2>
            <p class="login-subtitle">Sign in to your account</p>
        </div>
        
        <form method="POST" class="login-form">
            <div class="login-form-group">
                <label class="login-label">Email Address</label>
                <input type="email" name="email" class="login-input" placeholder="Enter your email" required>
                <!-- <span class="login-input-icon">✉️</span> -->
            </div>

            <div class="login-form-group">
                <label class="login-label">Password</label>
                <input type="password" name="password" class="login-input" placeholder="Enter your password" required>
                <!-- <span class="login-input-icon">🔒</span> -->
            </div>

            <button type="submit" class="login-btn">Login</button>
        </form>

        <div class="login-footer">
            <p class="login-footer-text">Don't have an account? <a href="signup.php" class="login-link">Sign up here</a></p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>