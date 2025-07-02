<?php
// fetch_bill_amount.php

// Include the database connection file
include('db_connection.php');

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (isset($_POST['studentId']) && isset($_POST['billMonth'])) {
    $studentId = $_POST['studentId'];
    $billMonth = $_POST['billMonth'];

    // Log the input for debugging
    error_log("Student ID: $studentId, Bill Month: $billMonth");

    // Query to sum up all readings for the student and bill month
    $query = "SELECT SUM(total_units * unit_price) AS billAmount FROM student_readings 
              WHERE student_id = ? AND MONTH(reading_date) = MONTH(?) AND YEAR(reading_date) = YEAR(?)";

    // Prepare and bind the query
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("iss", $studentId, $billMonth, $billMonth);

        // Execute the query and check for errors
        $stmt->execute();
        $stmt->bind_result($billAmount);
        
        if ($stmt->fetch()) {
            echo json_encode(['billAmount' => $billAmount]);
        } else {
            echo json_encode(['billAmount' => 0]);
        }
        $stmt->close();
    } else {
        echo json_encode(['error' => 'Database query preparation failed']);
    }
} else {
    echo json_encode(['error' => 'Missing studentId or billMonth']);
}

$conn->close();
?>
