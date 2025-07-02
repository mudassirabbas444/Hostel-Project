<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle different actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $roomNo = $_POST['roomNo'];
            $seats = $_POST['seats'];
            $leaving = $_POST['leaving'];
            $booked = $_POST['booked'];
            $available = $_POST['available'];
            
            // Validate that the numbers add up correctly
            if ($seats != ($leaving + $booked + $available)) {
                header("Location: RoomStatus.php?message=Error: Total seats must equal the sum of leaving, booked, and available seats");
                exit();
            }
            
            // Check if room already exists
            $checkSql = "SELECT * FROM rooms WHERE room_no = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $roomNo);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows > 0) {
                header("Location: RoomStatus.php?message=Room already exists");
                exit();
            }
            
            // Insert new room with all fields
            $sql = "INSERT INTO rooms (room_no, seats, leaving, booked, available) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("siiii", $roomNo, $seats, $leaving, $booked, $available);
            
            if ($stmt->execute()) {
                header("Location: RoomStatus.php?message=Room added successfully");
            } else {
                header("Location: RoomStatus.php?message=Error adding room");
            }
            break;
            
        case 'update':
            $roomNo = $_POST['roomNo'];
            $seats = $_POST['seats'];
            $leaving = $_POST['leaving'];
            $booked = $_POST['booked'];
            $available = $_POST['available'];
            
            // Validate that the numbers add up correctly
            if ($seats != ($leaving + $booked + $available)) {
                header("Location: RoomStatus.php?message=Error: Total seats must equal the sum of leaving, booked, and available seats");
                exit();
            }
            
            // Update room
            $sql = "UPDATE rooms SET seats = ?, leaving = ?, booked = ?, available = ? WHERE room_no = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiss", $seats, $leaving, $booked, $available, $roomNo);
            
            if ($stmt->execute()) {
                header("Location: RoomStatus.php?message=Room updated successfully");
            } else {
                header("Location: RoomStatus.php?message=Error updating room");
            }
            break;
            
        case 'delete':
            $roomNo = $_POST['roomNo'];
            
            // Check if room has any students
            $checkSql = "SELECT booked FROM rooms WHERE room_no = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $roomNo);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $room = $result->fetch_assoc();
            
            if ($room['booked'] > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete room with students']);
                exit();
            }
            
            // Delete room
            $sql = "DELETE FROM rooms WHERE room_no = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $roomNo);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error deleting room']);
            }
            break;
    }
}

$conn->close();
?>
