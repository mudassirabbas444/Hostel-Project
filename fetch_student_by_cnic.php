<?php
// Include database connection
include('db_connection.php');

// Get CNIC from request
$cnic = isset($_POST['cnic']) ? $_POST['cnic'] : '';

if ($cnic) {
    // Prepare query to fetch student details by CNIC
    $query = "SELECT * FROM students WHERE cnic = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $cnic);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $studentData = $result->fetch_assoc();
        // Return student data as JSON
        echo json_encode([
            'success' => true,
            'data' => [
                'name' => $studentData['name'],
                'father_name' => $studentData['father_name'],
                'phone' => $studentData['phone'],
                'guardian_phone' => $studentData['guardian_phone'],
                'permanent_address' => $studentData['permanent_address'],
                'institution_name' => $studentData['institution_name']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No student found with this CNIC'
        ]);
    }
    
    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'CNIC is required'
    ]);
}

$conn->close();
?> 