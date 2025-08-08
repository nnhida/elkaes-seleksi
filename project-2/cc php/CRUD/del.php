<?php

include 'config.php';
require 'vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = $conn->prepare("SELECT foto FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();

    $s3Client = new S3Client([
        'version' => 'latest',
        'region'  => 'us-east-1',
    ]);

    $photo_url = $student['foto'];
    $bucket = 'hida-bucket';
    $key = basename($photo_url);

    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        /*
        try {
            $result = $s3Client->deleteObject([
                'Bucket' => $bucket,
                'Key'    => $key,
            ]);
            echo "Photo deleted from S3!";
        } catch (AwsException $e) {
            echo "Error deleting photo from S3: " . $e->getMessage();
        }
        */
        
        echo "Student deleted successfully!";
        header("Location: list.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
