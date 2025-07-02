<?php
header('Content-Type: application/json');
include('db_connection.php');

try {
    if (!isset($_GET['student_id'])) {
        throw new Exception('Student ID is required');
    }

    $studentId = intval($_GET['student_id']);
    
    // Get the last pending amount for the student
    $query = "SELECT pending FROM financialrecords 
              WHERE student_id = ? 
              ORDER BY date DESC, id DESC 
              LIMIT 1";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'pending' => $row['pending']
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'pending' => 0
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