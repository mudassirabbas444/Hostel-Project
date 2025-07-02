<?php
require_once('db_connection.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['date']) || !isset($_POST['room'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$date = $_POST['date'];
$room = $_POST['room'];

// Start transaction
$conn->begin_transaction();

try {
    // Get the meter reading details for this date and room
    $stmt = $conn->prepare("SELECT id, previous_reading FROM meter_readings WHERE room_no = ? AND present_reading_date = ?");
    $stmt->bind_param("ss", $room, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    $meter_reading = $result->fetch_assoc();

    if (!$meter_reading) {
        throw new Exception("Meter reading not found");
    }

    // Delete all student readings for this date and room
    $stmt = $conn->prepare("DELETE FROM student_readings WHERE room = ? AND reading_date = ?");
    $stmt->bind_param("ss", $room, $date);
    $stmt->execute();

    // Delete the meter reading
    $stmt = $conn->prepare("DELETE FROM meter_readings WHERE id = ?");
    $stmt->bind_param("i", $meter_reading['id']);
    $stmt->execute();

    // Commit transaction
    $conn->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$stmt->close();
$conn->close();
?> 