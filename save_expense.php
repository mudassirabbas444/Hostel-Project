<?php
// save_expense.php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Include your database connection file
require_once('db_connection.php');

try {
    // Log incoming request data
    $requestData = [
        'method' => $_SERVER['REQUEST_METHOD'],
        'post_data' => $_POST,
    ];
    error_log('Request data: ' . print_r($requestData, true));

    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Extract and validate basic fields
    $date = $_POST['date'] ?? null;
    $transaction = $_POST['transaction'] ?? null;
    $type = $_POST['type'] ?? null;

    // Debug: Log the type field specifically
    error_log('Type field value: ' . var_export($type, true));
    error_log('POST data: ' . var_export($_POST, true));

    if (!$date || !$transaction || !$type) {
        throw new Exception('Missing required fields: ' . 
            (!$date ? 'date ' : '') . 
            (!$transaction ? 'transaction ' : '') . 
            (!$type ? 'type' : ''));
    }

    // Initialize variables with default values
    $data = [
        'student_id' => 0,
        'date' => $date,
        'room' => '',
        'transaction' => $transaction,
        'type' => $type,
        'name' => '',
        'rent_rcvd' => 0,
        'rent' => 0,
        'income' => 0,
        'expense' => 0,
        'bill' => 0,
        'bill_rcvd' => 0,
        'prev' => 0,
        'prev_rcvd' => 0,
        'pending' => 0,
        'balance' => 0,
        'rentmonth' => $date,
        'billmonth' => $date,
        'description' => ''
    ];

    // Handle Student Transaction
    if ($type === 'Student') {
        // Validate student ID
        $studentId = filter_var($_POST['student_id'], FILTER_VALIDATE_INT);
        if (!$studentId) {
            throw new Exception('Invalid student ID');
        }
        
        // Update data array with student transaction values
        $data['student_id'] = $studentId;
        $data['room'] = $_POST['room'] ?? '';
        $data['name'] = $_POST['studentName'] ?? ''; // Use studentName for student transactions
        $data['description'] = $_POST['description'] ?? '';
        $data['rent'] = filter_var($_POST['rent'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['rent_rcvd'] = filter_var($_POST['rent_rcvd'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['bill'] = filter_var($_POST['bill'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['bill_rcvd'] = filter_var($_POST['bill_rcvd'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['prev'] = filter_var($_POST['prev'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['prev_rcvd'] = filter_var($_POST['prev_rcvd'], FILTER_VALIDATE_FLOAT) ?: 0;
        
        // Handle dates
        if (!empty($_POST['rentmonth'])) {
            $data['rentmonth'] = date('Y-m-d', strtotime($_POST['rentmonth'] . '-01'));
        }
        if (!empty($_POST['billmonth'])) {
            $data['billmonth'] = date('Y-m-d', strtotime($_POST['billmonth'] . '-01'));
        }

        // Calculate totals for student transaction
        $data['income'] = $data['rent_rcvd'] + $data['bill_rcvd'] + $data['prev_rcvd'];
        $total = $data['rent'] + $data['bill'] + $data['prev'];
        $data['pending'] = $total - $data['income'];
        $data['balance'] = 0;
        $securityReceived = filter_var($_POST['security_rcvd'], FILTER_VALIDATE_FLOAT);
        if ($securityReceived > 0) {
            // Get current security received amount
            $getCurrentSecuritySQL = "SELECT security_rcvd FROM students WHERE id = ?";
            $stmt = $conn->prepare($getCurrentSecuritySQL);
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $result = $stmt->get_result();
            $currentSecurity = $result->fetch_assoc();
            
            // Calculate the difference between new and current security received
            $securityDiff = $securityReceived - ($currentSecurity['security_rcvd'] ?? 0);
            
            // Update the student's security in the students table
            $updateStudentSQL = "UPDATE students SET security_rcvd = ? WHERE id = ?";
            $stmt = $conn->prepare($updateStudentSQL);
            if ($stmt) {
                $stmt->bind_param("di", $securityReceived, $studentId);
                if (!$stmt->execute()) {
                    throw new Exception("Error updating student's security: " . $stmt->error);
                }
                $stmt->close();
            } else {
                throw new Exception("Error preparing the update query: " . $conn->error);
            }
            
            // Add the security difference to the income
            $data['income'] += $securityDiff;
        }

    } else { // Handle General Transaction
        // For general transactions, use description as name
        $data['description'] = $_POST['description'] ?? '';
        $data['income'] = filter_var($_POST['income'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['expense'] = filter_var($_POST['expense'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['balance'] = $data['income'] - $data['expense'];
    }

    // Log data before query
    error_log("Data to be inserted: " . print_r($data, true));

    // Prepare SQL statement
    $sql = "INSERT INTO financialrecords (
        student_id, date, room, transaction, type, name,
        rent_rcvd, rent, income, expense, bill, bill_rcvd,
        prev, prev_rcvd, pending, balance, rentmonth, billmonth,
        description, security_rcvd
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    // Add security fields to data array
    $data['security'] = 0;
    $data['security_rcvd'] = 0;
    if ($securityReceived > 0) {
       
        $data['security_rcvd'] = $securityDiff; // Store only the difference
    }

    // Bind parameters with explicit types
    $stmt->bind_param(
        "isssssddddddddddsssi",  // 21 parameters: i=integer, s=string, d=double
        $data['student_id'],     // i
        $data['date'],          // s
        $data['room'],          // s
        $data['transaction'],    // s
        $data['type'],          // s
        $data['name'],          // s
        $data['rent_rcvd'],     // d
        $data['rent'],          // d
        $data['income'],        // d
        $data['expense'],       // d
        $data['bill'],          // d
        $data['bill_rcvd'],     // d
        $data['prev'],          // d
        $data['prev_rcvd'],     // d
        $data['pending'],       // d
        $data['balance'],       // d
        $data['rentmonth'],     // s
        $data['billmonth'],     // s
        $data['description'],   // s
        $data['security_rcvd']  // d
    );

    // Execute the statement
    if (!$stmt->execute()) {
        throw new Exception("Failed to save record: " . $stmt->error);
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Record saved successfully',
        'id' => $stmt->insert_id,
        'data' => $data
    ]);

} catch (Exception $e) {
    error_log('Error in save_expense.php: ' . $e->getMessage());
    error_log('POST data: ' . print_r($_POST, true));
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'post_data' => $_POST,
        'debug' => [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}

// Close connection
if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>
