<?php
// Database configuration settings
$servername = "localhost";
$username = "hidaphp";  // Use the username you created in MySQL
$password = "terserahlah";  // Use the password you created in MySQL
$dbname = "student_db";  // Use the database name you created

// Create a new MySQLi connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}