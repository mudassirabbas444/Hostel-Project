<?php
// db_connection.php

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optionally, set the character set for UTF-8 encoding
$conn->set_charset("utf8");

// Return the connection for use in other scripts
return $conn;
?>
