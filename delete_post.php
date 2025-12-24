<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: login.php");
include 'includes/db.php';

$post_id = $_GET['id'] ?? 0;
if ($post_id == 0) header("Location: dashboard.php");

$user_id = $_SESSION['user_id'];

// Fetch current image to delete file if exists
$stmt = $conn->prepare("SELECT image FROM posts WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $post_id, $user_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
if (!$post) header("Location: dashboard.php");

// Delete the image file if it exists
if (!empty($post['image'])) {
    $image_path = "images/uploads/" . $post['image'];
    if (file_exists($image_path)) {
        unlink($image_path);
    }
}

// Delete related bids or calls if any (assuming tables exist)
if ($_SESSION['role'] == 'seeker') {
    $del_bids = $conn->prepare("DELETE FROM bids WHERE post_id = ?");
    $del_bids->bind_param("i", $post_id);
    $del_bids->execute();
} elseif ($_SESSION['role'] == 'provider') {
    $del_calls = $conn->prepare("DELETE FROM calls WHERE post_id = ?");
    $del_calls->bind_param("i", $post_id);
    $del_calls->execute();
}

// Delete the post
$del_stmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
$del_stmt->bind_param("ii", $post_id, $user_id);
$del_stmt->execute();

header("Location: dashboard.php");
exit;
?>