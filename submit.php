<?php
session_start();
require 'db.php';

// Check kung naka-login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $type = $_POST['type'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $category = $_POST['category'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $contact_name = trim($_POST['contact_name'] ?? '');
    $contact_info = trim($_POST['contact_info'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $user_id = $_SESSION['user_id'];

    $imagePath = null;

    if (
        empty($type) || empty($title) || empty($category) ||
        empty($location) || empty($contact_name) || empty($contact_info)
    ) {
        header("Location: index.php?error=Punan ang lahat ng required fields#report");
        exit;
    }

    if (!in_array($type, ['Lost', 'Found'])) {
        header("Location: index.php?error=Hindi wasto ang uri#report");
        exit;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            header("Location: index.php?error=May problema sa pag-upload ng larawan#report");
            exit;
        }

        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            header("Location: index.php?error=Masyadong malaki ang larawan. Max: 5MB#report");
            exit;
        }

        $tmpFile = $_FILES['image']['tmp_name'];
        $imageInfo = getimagesize($tmpFile);

        if ($imageInfo === false) {
            header("Location: index.php?error=Hindi valid na larawan#report");
            exit;
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];

        $mime = $imageInfo['mime'];

        if (!isset($allowedTypes[$mime])) {
            header("Location: index.php?error=Hindi suportadong uri ng larawan. Gamitin: JPG, PNG, GIF, WebP#report");
            exit;
        }

        $uploadDir = __DIR__ . '/uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = uniqid('item_', true) . '.' . $allowedTypes[$mime];
        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpFile, $destination)) {
            header("Location: index.php?error=Hindi ma-save ang larawan#report");
            exit;
        }

        $imagePath = 'uploads/' . $fileName;
    }

    try {
        $sql = "INSERT INTO listings
        (title, type, category, location, description, image, contact_name, contact_info, status, user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active', ?)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $title,
            $type,
            $category,
            $location,
            $description,
            $imagePath,
            $contact_name,
            $contact_info,
            $user_id
        ]);

        header("Location: index.php?success=✅ Matagumpay na naisave!#report");
        exit;

    } catch (PDOException $e) {
        if ($imagePath && file_exists(__DIR__ . '/' . $imagePath)) {
            unlink(__DIR__ . '/' . $imagePath);
        }
        header("Location: index.php?error=❌ Error sa database: " . urlencode($e->getMessage()) . "#report");
        exit;
    }
}

header("Location: index.php");
exit;
?>
