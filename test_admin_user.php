<?php
require_once 'php/config.php';

$sql = "SELECT * FROM users WHERE (username = 'admin' OR email = 'admin@cms.com') AND is_active = 1";
$stmt = $pdo->query($sql);
$user = $stmt->fetch();

if ($user) {
    echo "✅ حساب المشرف موجود ومفعّل.<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Role ID: " . $user['role_id'] . "<br>";
    echo "Password Hash: " . $user['password_hash'];
} else {
    echo "❌ حساب المشرف غير موجود أو غير مفعّل.";
}
