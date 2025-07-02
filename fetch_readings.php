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

$billMonth = $_GET['billMonth'];
$rentMonth = $_GET['rentMonth'];

// Convert month inputs to proper date format for comparison
$startDate = date('Y-m-01', strtotime($rentMonth));
$endDate = date('Y-m-t', strtotime($billMonth));

$sql = "SELECT * FROM student_readings WHERE reading_date BETWEEN ? AND ? ORDER BY reading_date ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

$readings = array();

while ($row = $result->fetch_assoc()) {
    $readings[] = $row;
}

header('Content-Type: application/json');
echo json_encode($readings);

$stmt->close();
$conn->close();
?>
