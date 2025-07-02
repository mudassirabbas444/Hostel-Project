<?php
// check_rent_month.php

// Include the database connection file
include('db_connection.php');

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (isset($_POST['rentMonth']) && isset($_POST['studentId'])) {
    $rentMonth = $_POST['rentMonth'];
    $studentId = $_POST['studentId'];

    // Log the input for debugging
    error_log("Student ID: $studentId, Rent Month: $rentMonth");

    // Query to check if there is an existing financial record
    $query = "SELECT * FROM financialrecords WHERE student_id = ? AND rentmonth = ?";

    // Prepare and bind the query
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("is", $studentId, $rentMonth);

        // Execute the query and check for errors
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $financialRecord = $result->fetch_assoc();
            echo json_encode([
                'exists' => true,
                'rent_rcvd' => $financialRecord['rent_rcvd'],
                'security_rcvd' => $financialRecord['security_rcvd'],
                'prev_rcvd' => $financialRecord['prev_rcvd'],
                'expense' => $financialRecord['expense'],
                'income' => $financialRecord['income'],
                'balance' => $financialRecord['balance'],
                'pending' => $financialRecord['pending']
            ]);
        } else {
            echo json_encode(['exists' => false]);
        }
        $stmt->close();
    } else {
        echo json_encode(['error' => 'Database query preparation failed']);
    }
} else {
    echo json_encode(['error' => 'Missing rentMonth or studentId']);
}

$conn->close();
?>
