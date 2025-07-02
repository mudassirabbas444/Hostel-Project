<?php
header('Content-Type: application/json');
include('db_connection.php');

try {
    if (!isset($_GET['student_id'])) {
        throw new Exception('Student ID is required');
    }

    $studentId = intval($_GET['student_id']);
    
    // Get student details including room, rent, and security
    $query = "SELECT 
                s.id,
                s.name,
                s.father_name,
                s.phone,
                s.guardian_phone,
                s.rent,
                s.security,
                s.security_rcvd,
                s.allotted_room as room,
                s.institution_name,
                s.permanent_address,
                s.date_of_joining,
                s.status,
                s.agreement
              FROM students s
              WHERE s.id = ?";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Format dates
        $row['date_of_joining'] = date('Y-m-d', strtotime($row['date_of_joining']));
        
        echo json_encode([
            'success' => true,
            'id' => $row['id'],
            'name' => $row['name'],
            'father_name' => $row['father_name'],
            'phone' => $row['phone'],
            'guardian_phone' => $row['guardian_phone'],
            'rent' => $row['rent'],
            'security' => $row['security'],
            'security_rcvd' => $row['security_rcvd'],
            'room' => $row['room'],
            'institution' => $row['institution_name'],
            'address' => $row['permanent_address'],
            'joining_date' => $row['date_of_joining'],
            'status' => $row['status'],
            'agreement' => $row['agreement']
        ]);
    } else {
        throw new Exception('Student not found');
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