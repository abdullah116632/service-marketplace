<?php
session_start();
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email    = $_POST['email'];
    $phone    = $_POST['phone'];          // <-- NEW
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    // Insert with phone
    $stmt = $conn->prepare("INSERT INTO users (username, email, phone, password, role) 
                            VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $email, $phone, $password, $role);

    if ($stmt->execute()) {
        header("Location: login.php");
        exit;
    } else {
        $error = "Error: " . $stmt->error;
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="signup-container">
    <div class="signup-wrapper">
        <div class="signup-header">
            <h2 class="signup-title">Create Account</h2>
            <p class="signup-subtitle">Join our community today</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="signup-error-message">
                <span class="signup-error-text"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="signup-form">
            <div class="signup-form-group">
                <label class="signup-label">Username</label>
                <input type="text" name="username" class="signup-input" placeholder="Enter your username" required>
            </div>

            <div class="signup-form-group">
                <label class="signup-label">Email Address</label>
                <input type="email" name="email" class="signup-input" placeholder="Enter your email" required>
            </div>

            <div class="signup-form-group">
                <label class="signup-label">Phone Number <small class="signup-optional">(optional)</small></label>
                <input type="text" name="phone" class="signup-input" placeholder="01 .......">
            </div>

            <div class="signup-form-group">
                <label class="signup-label">Password</label>
                <input type="password" name="password" class="signup-input" placeholder="Create a strong password" required>
            </div>

            <div class="signup-form-group">
                <label class="signup-label">Select Your Role</label>
                <select name="role" class="signup-select" required>
                    <option value="">Choose a role...</option>
                    <option value="provider"> Service Provider</option>
                    <option value="seeker"> Service Seeker</option>
                </select>
            </div>

            <div class="signup-terms">
                <input type="checkbox" id="terms" class="signup-checkbox" required>
                <label for="terms" class="signup-checkbox-label">I agree to the Terms & Conditions</label>
            </div>

            <button type="submit" class="signup-btn">Create Account</button>
        </form>

        <div class="signup-footer">
            <p class="signup-footer-text">Already have an account? <a href="login.php" class="signup-link">Login here</a></p>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>