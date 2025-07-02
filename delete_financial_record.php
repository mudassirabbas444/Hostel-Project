<?php
header('Content-Type: application/json');
include('db_connection.php');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Get and validate the record ID
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) {
        throw new Exception('Invalid record ID');
    }

    // First, check if the record exists
    $query = "SELECT id FROM financialrecords WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result->fetch_assoc()) {
        throw new Exception('Record not found');
    }

    // Delete the record
    $deleteQuery = "DELETE FROM financialrecords WHERE id = ?";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        throw new Exception('Failed to delete record: ' . $stmt->error);
    }

    if ($stmt->affected_rows === 0) {
        throw new Exception('No record was deleted');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Record deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>