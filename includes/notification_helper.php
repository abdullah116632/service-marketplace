<?php
// includes/notification_helper.php
if (!isset($conn)) {
    include 'db.php';
}

/**
 * Send a notification to a user.
 *
 * @param int    $to_user_id  Receiver user ID
 * @param string $message     HTML message (you may include <a> links)
 */
function send_notification($to_user_id, $message) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $to_user_id, $message);
    $stmt->execute();
}
?>