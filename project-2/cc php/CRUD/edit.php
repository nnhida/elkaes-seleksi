<?php
include 'config.php';

require 'vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $sql = "SELECT * FROM students WHERE id = '$id'";
    $result = $conn->query($sql);
    $student = $result->fetch_assoc();
}

$s3Client = new S3Client([
    'version' => 'latest',
    'region'  => 'us-east-1',
]);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $nama = htmlspecialchars(trim($_POST['nama']));
    $kelas = htmlspecialchars(trim($_POST['kelas']));

    $bucket = 'hida-bucket'; 

    if ($_FILES['foto']['name']) {
        $foto = $_FILES['foto']['name'];
        $key = basename($foto);

        try {
            $result = $s3Client->putObject([
                'Bucket' => $bucket,
                'Key'    => $key,
                'SourceFile' => $_FILES['foto']['tmp_name'],
            ]);

            $fotoURL = $result['ObjectURL'];

            $sql = "UPDATE students SET nama = '$nama', kelas = '$kelas', foto = '$fotoURL' WHERE id = '$id'";
        } catch (AwsException $e) {
            echo "Error uploading file: " . $e->getMessage();
            exit;
        }
    } else {
        $foto = $_POST['existing_foto'];
        $sql = "UPDATE students SET nama = '$nama', kelas = '$kelas', foto = '$foto' WHERE id = '$id'";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: list.php"); 
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student</title>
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
    </style>
</head>
<body>
    <h1>Edit Student</h1>
    <form action="edit.php?id=<?= $student['id'] ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $student['id'] ?>">

        <label for="nama">Name:</label>
        <input type="text" name="nama" id="nama" value="<?= htmlspecialchars($student['nama']) ?>" required><br>

        <label for="kelas">Class:</label>
        <input type="text" name="kelas" id="kelas" value="<?= htmlspecialchars($student['kelas']) ?>" required><br>

        <label for="foto">Photo:</label>
        <input type="file" name="foto" id="foto" accept="image/*"><br>
        <input type="hidden" name="existing_foto" value="<?= htmlspecialchars($student['foto']) ?>">

        <button type="submit">Update</button>
    </form>

    <div>
        <?php if (!empty($student['foto'])): ?>
            <h3>Current Photo:</h3>
            <img src="<?= htmlspecialchars($student['foto']) ?>" alt="Uploaded image" style="width: 100px; height: auto;">
        <?php else: ?>
            <p>No photo available.</p>
        <?php endif; ?>
    </div>

    <a href="list.php">Back to List</a>
</body>
</html>