<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bio   = $_POST['bio'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $profile_image = '';

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "images/uploads/";
        $profile_image = basename($_FILES["profile_image"]["name"]);
        move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_dir . $profile_image);
    }

    $stmt = $conn->prepare("UPDATE users SET bio = ?, phone = ?, profile_image = ? WHERE id = ?");
    $stmt->bind_param("sssi", $bio, $phone, $profile_image, $_SESSION['user_id']);
    $stmt->execute();
    header("Location: profile.php");
    exit;
}

// Fetch current values for pre-filling
$stmt = $conn->prepare("SELECT bio, phone, profile_image FROM users WHERE id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<?php include 'includes/header.php'; ?>

<link rel="stylesheet" href="assets/css/edit_profile.css">

<div class="ep-container">
    <div class="ep-card">
        <div class="ep-header">
            <a href="profile.php" class="ep-back-btn">
                <span class="ep-back-icon">←</span> Back to Profile
            </a>
            <h2 class="ep-title">Edit Profile</h2>
            <div></div> <!-- spacer for alignment -->
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="ep-form-group">
                <label class="ep-label">Bio</label>
                <textarea name="bio"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
            </div>

            <div class="ep-form-group">
                <label class="ep-label">Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>

            <div class="ep-form-group">
                <label class="ep-label">Profile Image</label>
                <input type="file" name="profile_image" accept="image/*">
                <div class="ep-preview-container">
                    <img id="ep-preview-img" class="ep-preview-img" alt="Image Preview" src="<?php echo !empty($user['profile_image']) ? 'images/uploads/' . htmlspecialchars($user['profile_image']) : ''; ?>" style="<?php echo empty($user['profile_image']) ? 'display: none;' : ''; ?>">
                </div>
            </div>

            <button type="submit" class="ep-submit-btn">Save Changes</button>
        </form>
    </div>
</div>

<script>
document.querySelector('input[name="profile_image"]').addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('ep-preview-img');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include 'includes/footer.php'; ?>