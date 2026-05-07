<?php
require_once __DIR__ . '/../../../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $description = trim($_POST['description'] ?? '');
    
    if (empty($name) || empty($slug)) {
        echo json_encode(['success' => false, 'message' => 'Name and Slug are required.']);
        exit;
    }

    $image_url = '';
    if (isset($_FILES['cat_image']) && $_FILES['cat_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../assets/uploads/categories/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', basename($_FILES['cat_image']['name']));
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['cat_image']['tmp_name'], $target_file)) {
            $image_url = 'assets/uploads/categories/' . $file_name;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image_url) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $slug, $description, $image_url]);
        
        echo json_encode([
            'success' => true,
            'id' => $pdo->lastInsertId(),
            'name' => htmlspecialchars($name)
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => 'This slug or name already exists.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}
?>
