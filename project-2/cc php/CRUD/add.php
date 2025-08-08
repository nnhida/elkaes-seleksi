<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'config.php';

require 'vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

$successMessage = ""; 

$s3Client = new S3Client([
    'version' => 'latest',
    'region'  => 'us-east-1',
]);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = htmlspecialchars(trim($_POST['nama']));
    $kelas = htmlspecialchars(trim($_POST['kelas']));

    $foto = $_FILES['foto']['name'];

    $bucket = 'hida-bucket';
    $key = basename($foto);

    try {
        $result = $s3Client->putObject([
            'Bucket' => $bucket,
            'Key'    => $key,
            'SourceFile' => $_FILES['foto']['tmp_name'],
        ]);

        $fotoURL = $result['ObjectURL'];

        $stmt = $conn->prepare("INSERT INTO students (nama, kelas, foto) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nama, $kelas, $fotoURL);

        if ($stmt->execute()) {
            $successMessage = "Student added successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } catch (AwsException $e) {
        echo "Error uploading file: " . $e->getMessage();
    }

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Student</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
        }
        h1 {
            color: #333;
        }
        form {
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            margin: auto;
        }
        label, input {
            display: block;
            margin: 10px 0;
        }
        input[type="text"], input[type="file"] {
            padding: 10px;
            width: 100%;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            padding: 10px 15px;
            background: #28a745;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #218838;
        }
        a {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .success {
            color: green;
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>Add New Student</h1>

    <?php if ($successMessage): ?>
        <div class="success"><?= $successMessage ?></div>
    <?php endif; ?>

    <form action="add.php" method="post" enctype="multipart/form-data">
        <label for="nama">Name:</label>
        <input type="text" name="nama" id="nama" required><br>

        <label for="kelas">Class:</label>
        <input type="text" name="kelas" id="kelas" required><br>

        <label for="foto">Photo:</label>
        <input type="file" name="foto" id="foto" accept="image/*" required><br>

        <button type="submit">Send</button>
    </form>

    <div style="text-align: center;">
        <a href="list.php">Show List</a>
        <a href="index.html">Back to Home</a>
    </div>
</body>
</html>