<?php
// changeRoom.php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
mysqli_set_charset($conn, 'utf8'); // Set character set to UTF-8

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get student ID from GET parameter
if (isset($_GET['id'])) {
    $student_id = intval($_GET['id']);

    // Fetch student's current data
    $sql = "SELECT * FROM students WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();

    if ($student_result->num_rows > 0) {
        $student = $student_result->fetch_assoc();
    } else {
        die("Student not found.");
    }
} else {
    die("Invalid request.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_room = $_POST['new_room'];
    $previous_room = $student['allotted_room'];
    $change_date = date('Y-m-d H:i:s');
    $prev_reading = floatval($_POST['prev_room_reading']);
    $new_reading = floatval($_POST['new_room_reading']);
    $unit_price = 30; // Store unit price in a variable
    $today = date('Y-m-d'); // Format: 2024-03-21
    $zero_units = 0;

    // Validate new room and readings
    if (empty($new_room)) {
        $error = "Please select a new room.";
    } elseif ($prev_reading < 0 || $new_reading < 0) {
        $error = "Readings cannot be negative.";
    } else {
        // Start transaction
        $conn->begin_transaction();

        try {
            // Update room availability for previous room (increase available, decrease leaving)
            $update_prev_room_sql = "UPDATE rooms SET available = available + 1, leaving = leaving - 1 WHERE room_no = ?";
            $update_prev_room_stmt = $conn->prepare($update_prev_room_sql);
            $update_prev_room_stmt->bind_param("s", $previous_room);
            $update_prev_room_stmt->execute();

            // Update room availability for new room (decrease available, increase leaving)
            $update_new_room_sql = "UPDATE rooms SET available = available - 1, leaving = leaving + 1 WHERE room_no = ?";
            $update_new_room_stmt = $conn->prepare($update_new_room_sql);
            $update_new_room_stmt->bind_param("s", $new_room);
            $update_new_room_stmt->execute();

            // Get previous reading for previous room
            $prev_reading_sql = "SELECT present_reading, present_reading_date FROM meter_readings 
                               WHERE room_no = ? 
                               ORDER BY present_reading_date DESC 
                               LIMIT 1";
            $prev_reading_stmt = $conn->prepare($prev_reading_sql);
            $prev_reading_stmt->bind_param("s", $previous_room);
            $prev_reading_stmt->execute();
            $prev_reading_result = $prev_reading_stmt->get_result();
            $prev_previous_reading = 0;
            $prev_previous_date = $today;
            if ($row = $prev_reading_result->fetch_assoc()) {
                $prev_previous_reading = $row['present_reading'];
                $prev_previous_date = $row['present_reading_date'];
            }

            // Get previous reading for new room
            $new_reading_sql = "SELECT present_reading, present_reading_date FROM meter_readings 
                              WHERE room_no = ? 
                              ORDER BY present_reading_date DESC 
                              LIMIT 1";
            $new_reading_stmt = $conn->prepare($new_reading_sql);
            $new_reading_stmt->bind_param("s", $new_room);
            $new_reading_stmt->execute();
            $new_reading_result = $new_reading_stmt->get_result();
            $new_previous_reading = 0;
            $new_previous_date = $today;
            if ($row = $new_reading_result->fetch_assoc()) {
                $new_previous_reading = $row['present_reading'];
                $new_previous_date = $row['present_reading_date'];
            }

            // Get all students in previous room with 'live' status
            $prev_students_sql = "SELECT id FROM students WHERE allotted_room = ? AND status = 'live'";
            $prev_students_stmt = $conn->prepare($prev_students_sql);
            $prev_students_stmt->bind_param("s", $previous_room);
            $prev_students_stmt->execute();
            $prev_students_result = $prev_students_stmt->get_result();
            $prev_students_count = $prev_students_result->num_rows;

            // Get all students in new room with 'live' status
            $new_students_sql = "SELECT id FROM students WHERE allotted_room = ? AND status = 'live'";
            $new_students_stmt = $conn->prepare($new_students_sql);
            $new_students_stmt->bind_param("s", $new_room);
            $new_students_stmt->execute();
            $new_students_result = $new_students_stmt->get_result();
            $new_students_count = $new_students_result->num_rows;

            // Calculate total units for previous room
            $prev_total_units = $prev_reading - $prev_previous_reading;
            $prev_units_per_student = $prev_students_count > 0 ? $prev_total_units / $prev_students_count : 0;

            // Calculate total units for new room
            $new_total_units = $new_reading - $new_previous_reading;
            $new_units_per_student = $new_students_count > 0 ? $new_total_units / $new_students_count : 0;

            // Insert new meter reading for previous room
            $prev_new_meter_sql = "INSERT INTO meter_readings (room_no, previous_reading_date, 
                                 previous_reading, present_reading, unit_consumed) 
                                 VALUES (?, ?, ?, ?, ?)";
            $prev_new_meter_stmt = $conn->prepare($prev_new_meter_sql);
            $prev_new_meter_stmt->bind_param("ssddd", $previous_room, $prev_previous_date, 
                                           $prev_previous_reading, $prev_reading, $prev_total_units);
            $prev_new_meter_stmt->execute();

            // Insert new meter reading for new room
            $new_new_meter_sql = "INSERT INTO meter_readings (room_no, previous_reading_date, 
                                previous_reading, present_reading, unit_consumed) 
                                VALUES (?, ?, ?, ?, ?)";
            $new_new_meter_stmt = $conn->prepare($new_new_meter_sql);
            $new_new_meter_stmt->bind_param("ssddd", $new_room, $new_previous_date, 
                                          $new_previous_reading, $new_reading, $new_total_units);
            $new_new_meter_stmt->execute();

            // Insert student readings for all students in previous room
            while ($prev_student = $prev_students_result->fetch_assoc()) {
                $prev_reading_sql = "INSERT INTO student_readings 
                                   (student_id, room, previous_reading, recent_reading, total_units, unit_price)
                                   VALUES (?, ?, ?, ?, ?, ?)";
                $prev_reading_stmt = $conn->prepare($prev_reading_sql);
                $prev_reading_stmt->bind_param("isssdi", $prev_student['id'], $previous_room, 
                                             $prev_previous_reading, $prev_reading, 
                                             $prev_units_per_student, $unit_price);
                $prev_reading_stmt->execute();
            }

            // Insert student readings for all students in new room
            while ($new_student = $new_students_result->fetch_assoc()) {
                $new_reading_sql = "INSERT INTO student_readings 
                                  (student_id, room, previous_reading, recent_reading, total_units, unit_price)
                                  VALUES (?, ?, ?, ?, ?, ?)";
                $new_reading_stmt = $conn->prepare($new_reading_sql);
                $new_reading_stmt->bind_param("isssdi", $new_student['id'], $new_room, 
                                            $new_previous_reading, $new_reading, 
                                            $new_units_per_student, $unit_price);
                $new_reading_stmt->execute();
            }

            // Update student's room
            $update_sql = "UPDATE students SET allotted_room = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $new_room, $student_id);
            $update_stmt->execute();

            // Insert room change record
            $insert_sql = "INSERT INTO room_changes (student_id, previous_room, new_room, change_date)
                          VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("isss", $student_id, $previous_room, $new_room, $change_date);
            $insert_stmt->execute();

            // Commit transaction
            $conn->commit();

            // Redirect back to studentsData.php
            header("Location: studentsData.php");
            exit();
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = "Error changing room: " . $e->getMessage();
        }
    }
}

// Fetch available rooms for dropdown
$available_rooms_sql = "SELECT room_no, available FROM rooms WHERE available > 0 OR room_no = ?";
$available_rooms_stmt = $conn->prepare($available_rooms_sql);
$available_rooms_stmt->bind_param("s", $student['allotted_room']);
$available_rooms_stmt->execute();
$available_rooms_result = $available_rooms_stmt->get_result();

$conn->close();
?>

<!-- HTML Form to change the room -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Room</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Layout styles */
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
            width: calc(100% - 250px);
            transition: margin-left 0.3s;
            background-color: #fff;
        }

        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, #bea4ab, #5550f7);
            padding-top: 20px;
            transition: 0.3s;
            z-index: 1000;
            overflow-y: auto;
        }

        @media screen and (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .sidebar.active + .main-content {
                margin-left: 250px;
            }
        }

        /* Sidebar styles */
        .sidebar a {
            padding: 15px 25px;
            text-decoration: none;
            font-size: 16px;
            color: #fff;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar .logout {
            position: absolute;
            bottom: 20px;
            width: 100%;
        }
        .menu-toggle {
            background: none;
            border: none;
            color: #fff;
            font-size: 24px;
            cursor: pointer;
            padding: 10px 20px;
            display: none;
        }

        @media screen and (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            .sidebar {
                width: 0;
                padding-top: 60px;
            }
            .sidebar.active {
                width: 250px;
            }
        }

        /* Card and Form styles */
        .card {
            border: none;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(135deg, #bea4ab43, #5650f751);
            border-bottom: none;
            padding: 1.5rem;
        }
        .card-title {
            margin-bottom: 0;
            color: #333;
            font-weight: 600;
        }
        .form-control:focus {
            border-color: #bda3aa;
            box-shadow: 0 0 0 0.25rem rgba(189, 163, 170, 0.25);
        }
        .form-control[disabled] {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
        .btn-primary {
            background: linear-gradient(135deg, #bea4ab, #5550f7);
            border: none;
            transition: all 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background: linear-gradient(-135deg, #bea4ab, #5550f7);
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6c757d;
            border: none;
            transition: all 0.3s ease-in-out;
        }
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar" id="sidebar">
        <h2>
            <button class="menu-toggle" onclick="toggleSidebar()">&#9776;</button>
        </h2>
        <a href="FinancialRecords.php">Financial Records</a>
        <a href="HostelAccountSummery.php">Hostel Account Summary</a>
        <a href="MeterReadings.php">Meter Readings</a>
        <a href="RoomStatus.php">Room Status</a>
        <a href="SRegistration.php">Student Registration</a>
        <a href="StudentReadings.php">Student Readings</a>
        <a href="StudentsData.php">Students Data</a>
        <a href="StudentsInRoom.php">Students In Room</a>
        <a href="Logout.php" class="logout">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">
                        <i class="fas fa-exchange-alt me-2"></i>Change Room
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="" class="row g-3">
                        <div class="col-md-12">
                            <h5 class="mb-3">
                                <i class="fas fa-user me-2"></i>Student: <?php echo htmlspecialchars($student['name']); ?>
                            </h5>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="current_room" class="form-label">Current Room</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-door-open"></i></span>
                                <input type="text" class="form-control" id="current_room" name="current_room" 
                                    value="<?php echo htmlspecialchars($student['allotted_room']); ?>" disabled>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="new_room" class="form-label">New Room</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-door-closed"></i></span>
                                <select class="form-select" id="new_room" name="new_room" required>
                                    <option value="">Select a room</option>
                                    <?php while($room = $available_rooms_result->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($room['room_no']); ?>">
                                            Room <?php echo htmlspecialchars($room['room_no']); ?> 
                                            (<?php echo $room['available']; ?> available)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="prev_room_reading" class="form-label">Current Room Meter Reading</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-tachometer-alt"></i></span>
                                <input type="number" step="0.01" class="form-control" id="prev_room_reading" 
                                       name="prev_room_reading" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="new_room_reading" class="form-label">New Room Meter Reading</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-tachometer-alt"></i></span>
                                <input type="number" step="0.01" class="form-control" id="new_room_reading" 
                                       name="new_room_reading" required>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-save me-2"></i>Update Room
                            </button>
                            <a href="StudentsData.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }
    </script>
</body>
</html>
