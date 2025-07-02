<?php
// add_student_reading.php

header('Content-Type: application/json');
require 'db_connection.php';

// Retrieve POST data
$data = json_decode(file_get_contents("php://input"), true);

$room = $conn->real_escape_string($data['room']);
$reading_date = $data['reading_date'];
$new_reading = floatval($data['new_reading']);

// Fetch the latest previous reading for the room
$prev_reading_sql = "SELECT new_reading FROM student_readings WHERE room = '$room' ORDER BY reading_date DESC LIMIT 1";
$prev_reading_result = $conn->query($prev_reading_sql);

$previous_reading = 0;
if ($prev_reading_result->num_rows > 0) {
    $prev_row = $prev_reading_result->fetch_assoc();
    $previous_reading = floatval($prev_row['new_reading']);
}

// Calculate units consumed
$units_consumed = $new_reading - $previous_reading;

// Fetch current students in the room
$students_sql = "SELECT id FROM students WHERE allotted_room = '$room' AND status = 'Staying'";
$students_result = $conn->query($students_sql);

$student_ids = [];
if ($students_result->num_rows > 0) {
    while ($student_row = $students_result->fetch_assoc()) {
        $student_ids[] = $student_row['id'];
    }
}

$total_students = count($student_ids);
if ($total_students == 0) {
    echo json_encode(['status' => 'error', 'message' => 'No students in this room.']);
    exit();
}

// Divide units among students
$divided_units = $units_consumed / $total_students;

// Begin transaction
$conn->begin_transaction();

try {
    // Insert a new reading entry for each student
    $stmt = $conn->prepare("INSERT INTO student_readings (student_id, room, reading_date, previous_reading, new_reading, units_consumed, divided_units) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($student_ids as $student_id) {
        $stmt->bind_param("issdddi", $student_id, $room, $reading_date, $previous_reading, $new_reading, $units_consumed, $divided_units);
        $stmt->execute();
    }
    
    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Readings added successfully.']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Failed to add readings: ' . $e->getMessage()]);
}

$stmt->close();
$conn->close();
?>
