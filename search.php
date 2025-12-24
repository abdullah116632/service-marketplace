<?php
session_start();
include 'includes/db.php';
include 'includes/header.php';

if (isset($_GET['q'])) {
    $search = "%" . $_GET['q'] . "%";
    $stmt = $conn->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE title LIKE ? OR description LIKE ?");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    echo "<div class='container'><h2>Search Results for '" . $_GET['q'] . "'</h2>";
    while ($post = $result->fetch_assoc()) {
        echo "<div class='post-card'><h3><a href='post.php?id=" . $post['id'] . "'>" . $post['title'] . "</a></h3><p>" . substr($post['description'], 0, 200) . "</p></div>";
    }
    echo "</div>";
}
?>
<!-- Add search form to header or here if needed -->
<?php include 'includes/footer.php'; ?>