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

$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($student_id <= 0) {
    echo "Invalid student ID.";
    exit();
}

// Fetch current student data
$sql = "SELECT * FROM students WHERE id = $student_id";
$result = $conn->query($sql);

if ($result->num_rows === 1) {
    $student = $result->fetch_assoc();
    $previous_status = $student['status'];  // Store the previous status
} else {
    echo "Student not found.";
    exit();
}

// Handle form submission to update student data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve form data
    $name = $conn->real_escape_string($_POST['name']);
    $fatherName = $conn->real_escape_string($_POST['fatherName']);
    $cnic = $conn->real_escape_string($_POST['cnic']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $guardianPhone = $conn->real_escape_string($_POST['guardianPhone']);
    $rent = $conn->real_escape_string($_POST['rent']);
    $security = $conn->real_escape_string($_POST['security']);
    $permanentAddress = $conn->real_escape_string($_POST['permanentAddress']);
    $institutionName = $conn->real_escape_string($_POST['institutionName']);
    $dateOfJoining = $conn->real_escape_string($_POST['dateOfJoining']);
    $dateOfLeaving = $conn->real_escape_string($_POST['dateOfLeaving']);
    $subMeterReading = $conn->real_escape_string($_POST['subMeterReading']);
    $verifiedBy = $conn->real_escape_string($_POST['verifiedBy']);
    $status = $conn->real_escape_string($_POST['status']);
    $profilePicture = $_FILES['profilePicture']['name'];
    $allottedRoom = $conn->real_escape_string($_POST['allottedRoom']);
    $today = date('Y-m-d');
    $zero_units = 0;
    $unit_price = 30;

    // Handle profile picture upload if provided
    if (!empty($profilePicture)) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["profilePicture"]["name"]);
        move_uploaded_file($_FILES["profilePicture"]["tmp_name"], $target_file);
        $profilePicture = $conn->real_escape_string($target_file);
        $profilePictureQuery = ", profile_picture = '$profilePicture'";
    } else {
        $profilePictureQuery = "";
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Check if the status has changed and update room availability accordingly
        if ($previous_status !== $status) {
            if ($previous_status === 'book' && $status === 'live') {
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

                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET leaving = leaving + 1, booked = booked - 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);
            } 
            elseif ($previous_status === 'live' && $status === 'leaved') {
                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET available = available + 1, leaving = leaving - 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);

                // Insert into student_leaving_records
                $leaving_record_sql = "INSERT INTO student_leaving_records (student_id, name, date_of_leaving) VALUES (?, ?, ?)";
                $leaving_record_stmt = $conn->prepare($leaving_record_sql);
                $leaving_record_stmt->bind_param("iss", $student_id, $name, $dateOfLeaving);
                $leaving_record_stmt->execute();
            }
            elseif ($status === 'book' && $previous_status === 'live') {
                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET leaving = leaving - 1, booked = booked + 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);
            }
            elseif ($status === 'leaved' && $previous_status === 'book') {  
                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET available = available + 1, booked = booked - 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);
            }
            elseif ($status === 'book' && $previous_status === 'leaved') {  
                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET available = available - 1, booked = booked + 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);
            }
            elseif ($status === 'live' && $previous_status === 'leaved') {  
                // Update room counts
                $updateRoomSQL = "UPDATE rooms SET available = available - 1, leaving = leaving + 1 WHERE room_no = '$allottedRoom'";
                $conn->query($updateRoomSQL);
            }
        }

        // Update student data
        $update_sql = "UPDATE students SET
            name = '$name',
            father_name = '$fatherName',
            cnic = '$cnic',
            phone = '$phone',
            guardian_phone = '$guardianPhone',
            rent = '$rent',
            security = '$security',
            permanent_address = '$permanentAddress',
            institution_name = '$institutionName',
            date_of_joining = '$dateOfJoining',
            date_of_leaving = '$dateOfLeaving',
            sub_meter_reading = '$subMeterReading',
            verified_by = '$verifiedBy',
            status = '$status'
            $profilePictureQuery
            WHERE id = $student_id";

        if ($conn->query($update_sql) === TRUE) {
            // Commit transaction
            $conn->commit();
            header("Location: studentsData.php");
            exit();
        } else {
            throw new Exception("Error updating record: " . $conn->error);
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
// Fetch student data to pre-fill the form
$sql = "SELECT * FROM students WHERE id = $student_id";
$result = $conn->query($sql);

if ($result->num_rows === 1) {
    $student = $result->fetch_assoc();
} else {
    echo "Student not found.";
    exit();
}

// Fetch available rooms
$room_sql = "SELECT room_no, available FROM rooms WHERE available > 0 OR room_no = '" . $student['allotted_room'] . "'";
$room_result = $conn->query($room_sql);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Student Information</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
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

        /* Form styles */
        .form-label.required::after {
            content: " *";
            color: red;
        }
        .form-control:focus {
            border-color: #bda3aa;
            box-shadow: 0 0 0 0.25rem rgba(189, 163, 170, 0.25);
        }
        .profile-picture-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 1rem;
            border: 3px solid #bda3aa;
        }
        .profile-picture-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .card {
            border: none;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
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
        .btn-primary {
            background: linear-gradient(135deg, #bea4ab, #5550f7);
            border: none;
            transition: all 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background: linear-gradient(-135deg, #bea4ab, #5550f7);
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
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Update Student Information</h4>
                        </div>
                        <div class="card-body">
                            <form action="updateStudent.php?id=<?php echo $student_id; ?>" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <div class="row g-3">
                                    <!-- Profile Picture Section -->
                                    <div class="col-12 text-center mb-4">
                                        <div class="profile-picture-preview">
                                            <img src="<?php echo !empty($student['profile_picture']) ? htmlspecialchars($student['profile_picture']) : 'placeholder.jpg'; ?>" 
                                                 alt="Profile Preview" 
                                                 id="profilePreview">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Update Profile Picture</label>
                                            <input type="file" class="form-control" name="profilePicture" accept="image/*" onchange="previewImage(this)">
                                        </div>
                                    </div>

                                    <!-- Personal Information -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Name</label>
                                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Father Name</label>
                                        <input type="text" class="form-control" name="fatherName" value="<?php echo htmlspecialchars($student['father_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">CNIC</label>
                                        <input type="text" class="form-control" name="cnic" value="<?php echo htmlspecialchars($student['cnic']); ?>"  placeholder="00000-0000000-0">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Phone</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Guardian Phone</label>
                                        <input type="tel" class="form-control" name="guardianPhone" value="<?php echo htmlspecialchars($student['guardian_phone']); ?>">
                                    </div>

                                    <!-- Financial Information -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Rent</label>
                                        <input type="number" class="form-control" name="rent" value="<?php echo htmlspecialchars($student['rent']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Security</label>
                                        <input type="number" class="form-control" name="security" value="<?php echo htmlspecialchars($student['security']); ?>" required>
                                    </div>

                                    <!-- Address and Institution -->
                                    <div class="col-12">
                                        <label class="form-label required">Permanent Address</label>
                                        <input type="text" class="form-control" name="permanentAddress" value="<?php echo htmlspecialchars($student['permanent_address']); ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Institution Name</label>
                                        <input type="text" class="form-control" name="institutionName" value="<?php echo htmlspecialchars($student['institution_name']); ?>">
                                    </div>

                                    <!-- Dates -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Date of Joining</label>
                                        <input type="date" class="form-control" name="dateOfJoining" value="<?php echo htmlspecialchars($student['date_of_joining']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Leaving</label>
                                        <input type="date" class="form-control" name="dateOfLeaving" value="<?php echo htmlspecialchars($student['date_of_leaving']); ?>">
                                    </div>

                                 
                                    <div class="col-md-6">
                                        <label class="form-label">Sub Meter Reading</label>
                                        <input type="number" class="form-control" name="subMeterReading" value="<?php echo htmlspecialchars($student['sub_meter_reading']); ?>" step="0.01">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Verified By</label>
                                        <input type="text" class="form-control" name="verifiedBy" value="<?php echo htmlspecialchars($student['verified_by']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="live" <?php echo $student['status'] === 'live' ? 'selected' : ''; ?>>Live</option>
                                            <option value="leaved" <?php echo $student['status'] === 'leaved' ? 'selected' : ''; ?>>Leaved</option>
                                            <option value="book" <?php echo $student['status'] === 'book' ? 'selected' : ''; ?>>Booked</option>
                                        </select>
                                    </div>

                                    <!-- Room Selection -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Allotted Room</label>
                                        <select class="form-select" name="allottedRoom" required>
                                            <?php while($room = $room_result->fetch_assoc()): ?>
                                                <option value="<?php echo htmlspecialchars($room['room_no']); ?>" 
                                                        <?php echo $room['room_no'] === $student['allotted_room'] ? 'selected' : ''; ?>>
                                                    Room <?php echo htmlspecialchars($room['room_no']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="col-12 text-center mt-4">
                                        <a href="studentsData.php" class="btn btn-secondary btn-lg me-2">
                                            <i class="fas fa-arrow-left me-2"></i>Back
                                        </a>
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save me-2"></i>Update Student
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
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

        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Handle status change
        $(document).ready(function() {
            $('select[name="status"]').change(function() {
                var status = $(this).val();
                var dateOfLeavingInput = $('input[name="dateOfLeaving"]');
                
                if (status === 'leaved') {
                    // If status is changed to leaved, set today's date
                    if (!dateOfLeavingInput.val()) {
                        var today = new Date().toISOString().split('T')[0];
                        dateOfLeavingInput.val(today);
                    }
                    dateOfLeavingInput.prop('required', true);
                } else {
                    // If status is live, clear the date of leaving
                    dateOfLeavingInput.val('');
                    dateOfLeavingInput.prop('required', false);
                }
            });

            // Trigger on page load to set initial state
            $('select[name="status"]').trigger('change');
        });
    </script>
</body>
</html>
