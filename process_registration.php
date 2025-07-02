<?php
// Connect to the database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar"; 

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get form data
$name = $_POST['name'];
$fatherName = $_POST['fatherName'];
$cnic = $_POST['cnic'];
$phone = $_POST['phone'];
$guardianPhone = $_POST['guardianPhone'];
$rent = $_POST['rent'];
$security = $_POST['security'];
$permanentAddress = $_POST['permanentAddress'];
$institutionName = $_POST['institutionName'];
$dateOfJoining = $_POST['dateOfJoining'];
$dateOfLeaving = $_POST['dateOfLeaving'];
$allottedRoom = $_POST['allottedRoom'];
$status = $_POST['status'];
$subMeterReading = $_POST['subMeterReading'];
$verifiedBy = $_POST['verifiedBy'];
$profilePicture = $_FILES['profilePicture']['name'];

// Start transaction
$conn->begin_transaction();

try {
    // If student status is 'live', first update readings for existing students
    if ($status === 'live') {
        // Get current meter reading for the room
        $meter_sql = "SELECT present_reading, present_reading_date FROM meter_readings 
                     WHERE room_no = ? 
                     ORDER BY present_reading_date DESC 
                     LIMIT 1";
        $meter_stmt = $conn->prepare($meter_sql);
        $meter_stmt->bind_param("s", $allottedRoom);
        $meter_stmt->execute();
        $meter_result = $meter_stmt->get_result();
        $previous_reading = 0;
        $previous_date = date('Y-m-d');
        if ($row = $meter_result->fetch_assoc()) {
            $previous_reading = $row['present_reading'];
            $previous_date = $row['present_reading_date'];
        }

        // Use subMeterReading as current reading
        $current_reading = floatval($subMeterReading);

        // Calculate unit consumed
        $unit_consumed = $current_reading - $previous_reading;

        // Add new meter reading record
        $meter_insert_sql = "INSERT INTO meter_readings (room_no, previous_reading_date, 
                                    previous_reading, present_reading, unit_consumed) 
                                    VALUES (?, ?, ?, ?, ?)";
        $meter_insert_stmt = $conn->prepare($meter_insert_sql);
        $meter_insert_stmt->bind_param("ssddd", $allottedRoom, $previous_date, 
                                     $previous_reading, $current_reading, $unit_consumed);
        $meter_insert_stmt->execute();

        // Get all students in the room with 'live' status
        $students_sql = "SELECT id FROM students WHERE allotted_room = ? AND status = 'live'";
        $students_stmt = $conn->prepare($students_sql);
        $students_stmt->bind_param("s", $allottedRoom);
        $students_stmt->execute();
        $students_result = $students_stmt->get_result();
        $students_count = $students_result->num_rows;

        // Calculate units per student
        $units_per_student = $students_count > 0 ? $unit_consumed / $students_count : 0;

        // Insert student readings for all students in the room
        $unit_price = 30; // Assuming 30 per unit
        while ($student = $students_result->fetch_assoc()) {
            $student_reading_sql = "INSERT INTO student_readings 
                                  (student_id, room, previous_reading, recent_reading, total_units, unit_price)
                                  VALUES (?, ?, ?, ?, ?, ?)";
            $student_reading_stmt = $conn->prepare($student_reading_sql);
            $student_reading_stmt->bind_param("isssdi", 
                $student['id'], 
                $allottedRoom, 
                $previous_reading, 
                $current_reading, 
                $units_per_student, 
                $unit_price
            );
            $student_reading_stmt->execute();
        }
    }

    // Upload profile picture (if provided)
    $uploadDirectory = 'uploads/';
    if ($profilePicture) {
        $targetFile = $uploadDirectory . basename($_FILES['profilePicture']['name']);
        move_uploaded_file($_FILES['profilePicture']['tmp_name'], $targetFile);
    }

    // Insert new student data
    $sql = "INSERT INTO students (name, father_name, cnic, phone, guardian_phone, rent, security, permanent_address, institution_name, date_of_joining, date_of_leaving, allotted_room, sub_meter_reading, verified_by, status, profile_picture)
            VALUES ('$name', '$fatherName', '$cnic', '$phone', '$guardianPhone', '$rent', '$security', '$permanentAddress', '$institutionName', '$dateOfJoining', '$dateOfLeaving', '$allottedRoom', '$subMeterReading', '$verifiedBy', '$status', '$profilePicture')";

    if ($conn->query($sql) === TRUE) {
        $student_id = $conn->insert_id;

        // If student status is 'live', add reading for the new student
        if ($status === 'live') {
            // Update room availability
            $updateRoomSQL = "UPDATE rooms SET available = available - 1, leaving = leaving + 1 WHERE room_no = '$allottedRoom'";
            $conn->query($updateRoomSQL);
        }

        // Commit transaction
        $conn->commit();

        // Redirect to registration voucher page
        header("Location: registration_voucher.php?id=" . $student_id);
        exit();
    } else {
        throw new Exception("Error inserting student data: " . $conn->error);
    }
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo "Error: " . $e->getMessage();
}

$conn->close();
?>
