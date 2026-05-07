<?php
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Category name cannot be empty.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO blog_categories (name) VALUES (?)");
        $stmt->execute([$name]);
        $new_id = $pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'id' => $new_id,
            'name' => htmlspecialchars($name)
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => 'This category already exists.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}
?>
