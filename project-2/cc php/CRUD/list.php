<?php

include 'config.php';

$sql = "SELECT * FROM students";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student List</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
        }
        h1 {
            color: #333;
        }
        table {
            width: 80%;
            margin: 20px auto;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 12px;
            text-align: center;
        }
        th {
            background-color: #f8f9fa;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        img {
            width: 100px;
            height: auto;
        }
        a {
            color: #007bff;
            text-decoration: none;
            margin: 0 10px;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>Student List</h1>
    <?php
    if (mysqli_num_rows($result) > 0) {
        echo "<table>";
        echo "<tr><th>Name</th><th>Class</th><th>Photo</th><th>Actions</th></tr>";

        while ($row = mysqli_fetch_assoc($result)) {
            $image_path = htmlspecialchars($row['foto']);

            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
            echo "<td>" . htmlspecialchars($row['kelas']) . "</td>";

            if (!empty($image_path)) {
                echo "<td><img src='$image_path' alt='Uploaded image'></td>";
            } else {
                echo "<td>Image not found</td>";
            }

            echo "<td>";
            echo "<a href='del.php?id=" . htmlspecialchars($row['id']) . "' onclick=\"return confirm('Are you sure you want to delete this student?');\">Delete</a> | ";
            echo "<a href='edit.php?id=" . htmlspecialchars($row['id']) . "'>Edit</a>";
            echo "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>No students found.</p>";
    }
    mysqli_close($conn);
    ?>
    <a href="index.html">Back to home</a>
</body>
</html>