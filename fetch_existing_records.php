<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set the content type to JSON
header('Content-Type: application/json');

// Include database connection
require_once('db_connection.php');

try {
    // Get student ID and rent month from request
    $student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
    $rent_month = isset($_GET['rent_month']) ? $_GET['rent_month'] : '';

    if (!$student_id || !$rent_month) {
        throw new Exception('Missing required parameters');
    }

    // Convert rent_month to proper format (YYYY-MM-01)
    $rent_month_start = date('Y-m-01', strtotime($rent_month));
    $rent_month_end = date('Y-m-t', strtotime($rent_month));

    // Fetch all financial records for this student in the specified month
    $sql = "SELECT 
                id,
                rent_rcvd,
                bill_rcvd,
                prev_rcvd,
                rentmonth
            FROM financialrecords 
            WHERE student_id = ? 
            AND type = 'Student'
            AND rentmonth BETWEEN ? AND ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("iss", $student_id, $rent_month_start, $rent_month_end);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $records = [];

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }

    // Return success response with records
    echo json_encode([
        'success' => true,
        'records' => $records
    ]);

} catch (Exception $e) {
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

// Close connections
if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?> 