<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php'; // تأكد أن المسار صحيح

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tracking_id = trim($_POST['tracking_id']);

    if (empty($tracking_id)) {
        echo "Tracking ID is required.";
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM requests WHERE request_code = :tracking_id");
        $stmt->execute(['tracking_id' => $tracking_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($request) {
            echo "<h3>Request Details</h3>";
            echo "<p><strong>Request Number:</strong> " . htmlspecialchars($request['request_code']) . "</p>";
            echo "<p><strong>Title:</strong> " . htmlspecialchars($request['title']) . "</p>";
            echo "<p><strong>Status:</strong> " . htmlspecialchars($request['status']) . "</p>";
            echo "<p><strong>Submitted On:</strong> " . htmlspecialchars($request['submission_date']) . "</p>";
        } else {
            echo "<p style='color:red;'>No request found with the given ID.</p>";
        }

    } catch (PDOException $e) {
        echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "Invalid request method.";
}
?>
