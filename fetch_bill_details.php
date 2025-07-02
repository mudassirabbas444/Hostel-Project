<?php
header('Content-Type: application/json');
include('db_connection.php');

try {
    if (!isset($_GET['student_id']) || !isset($_GET['bill_month'])) {
        throw new Exception('Student ID and bill month are required');
    }

    $studentId = intval($_GET['student_id']);
    $billMonth = $_GET['bill_month'];
    
    // Get the student's bill details for the specified month
    $query = "SELECT 
                sr.total_units,
                sr.unit_price,
                (sr.total_units * sr.unit_price) as total_bill
              FROM student_readings sr
              WHERE sr.student_id = ? 
              AND DATE_FORMAT(sr.reading_date, '%Y-%m') = ?
              ORDER BY sr.reading_date DESC
              LIMIT 1";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $studentId, $billMonth);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'total_bill' => $row['total_bill'],
            'units' => $row['total_units'],
            'unit_price' => $row['unit_price']
        ]);
    } else {
        // If no reading found, return 0
        echo json_encode([
            'success' => true,
            'total_bill' => 0,
            'units' => 0,
            'unit_price' => 0
        ]);
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?> 