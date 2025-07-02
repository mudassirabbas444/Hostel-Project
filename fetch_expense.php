<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = $_GET['id'];

$sql = "
    SELECT 
        financialrecords.*, 
        students.security, 
        students.security_rcvd
    FROM financialrecords
    LEFT JOIN students ON financialrecords.student_id = students.id
    WHERE financialrecords.id = ?";
    
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$data = array();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
}

header('Content-Type: application/json');
echo json_encode($data);

$stmt->close();
$conn->close();
?>
