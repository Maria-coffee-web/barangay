<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<h3>📦 POST Data:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";

    echo "<h3>📁 FILES Data:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";

    if (isset($_FILES['test_file']) && $_FILES['test_file']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

        $dest = $upload_dir . basename($_FILES['test_file']['name']);
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $dest)) {
            echo "✅ File uploaded to: uploads/" . basename($_FILES['test_file']['name']);
        } else {
            echo "❌ Move failed";
        }
    } else {
        echo "❌ No file or upload error";
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Upload</title>
</head>
<body>
    <h2>Test Upload</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="test_file" required>
        <button type="submit">Upload</button>
    </form>
</body>
</html>