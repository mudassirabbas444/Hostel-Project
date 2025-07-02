<?php
// No HTML or echo statements above this line!

// Include the database connection
include('db_connection.php');

// Get the studentId from the request (POST)
$studentId = isset($_POST['studentId']) ? $_POST['studentId'] : null;

if ($studentId) {
    // Prepare the query to fetch student info based on studentId
    $query = "SELECT * FROM students WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $studentId); // "i" means integer
    $stmt->execute();

    // Fetch the student data
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        // Fetch the student data as an associative array
        $studentData = $result->fetch_assoc();
        // Return the data as a JSON response
        echo json_encode($studentData);
    } else {
        // If no data is found, return an error message
        echo json_encode(['error' => 'Student not found']);
    }

    // Close the statement and connection
    $stmt->close();
} else {
    // If studentId is missing, return an error message
    echo json_encode(['error' => 'Student ID is required']);
}

$conn->close();
?>
