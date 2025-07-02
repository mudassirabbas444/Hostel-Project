<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Include database connection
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

    // Validate record ID
    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    if (!$id) {
        throw new Exception('Invalid record ID');
    }

    // Extract and validate basic fields
    $date = $_POST['date'] ?? null;
    $transaction = $_POST['transaction'] ?? null;
    $type = $_POST['type'] ?? null;

    if (!$date || !$transaction || !$type) {
        throw new Exception('Missing required fields');
    }

    // Initialize variables with default values
    $data = [
        'id' => $id,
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
        $data['name'] = $_POST['studentName'] ?? '';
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
        
    } else { // Handle General Transaction
        // For general transactions, use description as name
        $data['description'] = $_POST['description'] ?? '';
        $data['name'] = $data['description']; // Use description as name for general transactions
        $data['income'] = filter_var($_POST['income'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['expense'] = filter_var($_POST['expense'], FILTER_VALIDATE_FLOAT) ?: 0;
        $data['balance'] = $data['income'] - $data['expense'];
    }

    // Log data before query
    error_log("Data to be updated: " . print_r($data, true));

    // Prepare SQL statement
$sql = "UPDATE financialrecords SET
        student_id = ?, 
        date = ?, 
        room = ?, 
        transaction = ?, 
        type = ?, 
        name = ?,
        rent_rcvd = ?, 
        rent = ?, 
        income = ?, 
        expense = ?, 
        bill = ?, 
        bill_rcvd = ?,
        prev = ?, 
        prev_rcvd = ?, 
        pending = ?, 
        balance = ?, 
        rentmonth = ?, 
        billmonth = ?,
        description = ?
        WHERE id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    // Log the number of parameters and their values
    error_log("Number of parameters in SQL: " . substr_count($sql, '?'));
    error_log("Parameter values: " . print_r([
        $data['student_id'], $data['date'], $data['room'], $data['transaction'], 
        $data['type'], $data['name'], $data['rent_rcvd'], $data['rent'], 
        $data['income'], $data['expense'], $data['bill'], $data['bill_rcvd'],
        $data['prev'], $data['prev_rcvd'], $data['pending'], $data['balance'],
        $data['rentmonth'], $data['billmonth'], $data['description'], $data['id']
    ], true));

    // Bind parameters with explicit types
    $stmt->bind_param(
        "isssssddddddddddsssi",  // 20 parameters
        $data['student_id'],     // i (integer)
        $data['date'],          // s (string)
        $data['room'],          // s
        $data['transaction'],    // s
        $data['type'],          // s
        $data['name'],          // s
        $data['rent_rcvd'],     // d (double)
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
        $data['id']            // i
    );

    // Execute the statement
    if (!$stmt->execute()) {
        throw new Exception("Failed to update record: " . $stmt->error);
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Record updated successfully',
        'data' => $data
    ]);

} catch (Exception $e) {
    error_log('Error in update_financial_record.php: ' . $e->getMessage());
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
