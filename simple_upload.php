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
    
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $upload_dir = __DIR__ . '/uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . $_FILES['photo']['name'];
        $dest = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
            echo "✅ Uploaded to: uploads/$filename<br>";
            echo "<img src='uploads/$filename' width='200'>";
        } else {
            echo "❌ Move failed";
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Upload Test</title>
</head>
<body>
    <h2>Simple Upload Test</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="photo" required>
        <button type="submit">Upload</button>
    </form>
</body>
</html>