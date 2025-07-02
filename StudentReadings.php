<?php
// Database connection setup
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function getStudentStatus($conn, $student_id) {
    // Check if the student has left
    $leave_sql = "SELECT date_of_leaving FROM student_leaving_records WHERE student_id = '$student_id'";
    $leave_result = $conn->query($leave_sql);
    
    if ($leave_result->num_rows > 0) {
        $leave_row = $leave_result->fetch_assoc();
        return "Left the Hostel on " . $leave_row['date_of_leaving'];
    }

    // Check if the student has changed rooms
    $change_sql = "SELECT new_room FROM room_changes WHERE student_id = '$student_id' ORDER BY change_date DESC LIMIT 1";
    $change_result = $conn->query($change_sql);

    if ($change_result->num_rows > 0) {
        $change_row = $change_result->fetch_assoc();
        return "Shifted to Room " . $change_row['new_room'];
    }

    return "Live"; // Default status
}

function getLastReading($conn, $room) {
    $sql = "SELECT present_reading FROM meter_readings 
            WHERE room_no = ? 
            ORDER BY present_reading_date DESC 
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $room);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['present_reading'];
    }
    return 0;
}

// Handle date filtering
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');

// Fetch students and their room histories
$students = [];
$rooms = [];
$sql = "SELECT * FROM students";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $students[$row['id']] = $row;
        if (!in_array($row['allotted_room'], $rooms)) {
            $rooms[] = $row['allotted_room'];
        }
    }
}

// Fetch student readings with date filtering
$sql = "SELECT * FROM student_readings WHERE reading_date BETWEEN '$start_date' AND '$end_date' ORDER BY room, reading_date DESC";
$result = $conn->query($sql);

$readings_by_room = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $readings_by_room[$row['room']][] = $row;
    }
}

// Add this new endpoint to handle AJAX request
if (isset($_POST['action']) && $_POST['action'] === 'get_last_reading') {
    $room = $_POST['room'];
    $last_reading = getLastReading($conn, $room);
    echo json_encode(['last_reading' => $last_reading]);
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is a filter request
    if (isset($_POST['start_date']) || isset($_POST['end_date'])) {
        // This is a filter request, skip the reading submission logic
        $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d', strtotime('-30 days'));
        $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');
    } else {
        // This is a reading submission
        $room = $_POST['room'];
        $readingDate = $_POST['readingDate'];
        $previousReading = $_POST['previousReading'];
        $recentReading = $_POST['recentReading'];
        $totalUnits = $recentReading - $previousReading;
        $unitPrice = 30; // Assuming 30 per unit
        $bill = $totalUnits * $unitPrice;

        // Start transaction
        $conn->begin_transaction();

        try {
            // Insert meter reading
            $meter_sql = "INSERT INTO meter_readings (room_no, present_reading_date, previous_reading_date, 
                        previous_reading, present_reading, unit_consumed) 
                        VALUES (?, ?, ?, ?, ?, ?)";
            $meter_stmt = $conn->prepare($meter_sql);
            $meter_stmt->bind_param("sssddd", $room, $readingDate, $readingDate, 
                                  $previousReading, $recentReading, $totalUnits);
            $meter_stmt->execute();

            // Insert student readings for selected students
            foreach ($_POST['students'] as $studentId) {
                $student_reading_sql = "INSERT INTO student_readings 
                                      (student_id, room, previous_reading, recent_reading,  total_units, unit_price)
                                      VALUES (?, ?, ?, ?, ?, ?)";
                $student_reading_stmt = $conn->prepare($student_reading_sql);
                $student_reading_stmt->bind_param("isssddi", $studentId, $room, 
                                                $previousReading, $recentReading, 
                                                $totalUnits, $unitPrice);
                $student_reading_stmt->execute();
            }

            // Commit transaction
            $conn->commit();
            $success = "Readings added successfully!";
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = "Error adding readings: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Readings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        /* Table styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .table {
            margin-bottom: 0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn i {
            font-size: 0.875rem;
        }

        /* Status message styles */
        .text-muted {
            font-size: 0.9rem;
            font-style: italic;
            color: #6c757d;
            display: block;
            padding: 0.25rem 0;
        }
        
        td.text-end .text-muted {
            text-align: center;
            background-color: #f8f9fa;
            border-radius: 4px;
            padding: 0.5rem;
            margin: 0.25rem 0;
        }

        /* Filter section styles */
        .filter-section {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        /* Form styles */
        .form-control {
            border-radius: 4px;
        }
        .input-group {
            margin-bottom: 1rem;
        }

        /* Student checkboxes styles */
        .student-checkboxes {
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .student-row {
            padding: 5px 0;
        }
        .student-row:hover {
            background-color: #f8f9fa;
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
        <div class="row mb-3">
            <div class="col">
                <h2>Student Readings</h2>
            </div>
            <div class="col text-end">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReadingModal">
                    <i class="fas fa-plus"></i> Add New Reading
                </button>
            </div>
        </div>

        <!-- Add Reading Modal -->
        <div class="modal fade" id="addReadingModal" tabindex="-1" aria-labelledby="addReadingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addReadingModalLabel">Add New Reading</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="" id="addReadingForm" onsubmit="return validateForm();">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="room" class="form-label">Select Room</label>
                                        <select class="form-select" id="room" name="room" required onchange="filterStudents();">
                                            <option value="">Select a room</option>
                                            <?php foreach ($rooms as $room): ?>
                                                <option value="<?= htmlspecialchars($room) ?>"><?= htmlspecialchars($room) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="previousReading" class="form-label">Previous Reading</label>
                                        <input type="number" class="form-control" id="previousReading" name="previousReading" step="0.01" required oninput="calculateTotalUnits();">
                                    </div>
                                    <div class="mb-3">
                                        <label for="recentReading" class="form-label">Recent Reading</label>
                                        <input type="number" class="form-control" id="recentReading" name="recentReading" step="0.01" required oninput="calculateTotalUnits();">
                                    </div>
                                    <div class="mb-3">
                                        <label for="readingDate" class="form-label">Reading Date</label>
                                        <input type="date" class="form-control" id="readingDate" name="readingDate" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Select Students in Room</label>
                                        <div class="student-checkboxes" id="student-checkboxes">
                                            <?php
                                            // Fetch students from students table
                                            $sstudents = [];
                                            $sql = "SELECT * FROM students WHERE status='live'";
                                            $result = $conn->query($sql);

                                            if ($result->num_rows > 0) {
                                                while ($row = $result->fetch_assoc()) {
                                                    $sstudents[] = $row;
                                                }
                                            }

                                            foreach ($sstudents as $student): ?>
                                                <div class="student-row" data-room="<?= htmlspecialchars($student['allotted_room']) ?>">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="students[]" value="<?= htmlspecialchars($student['id']) ?>">
                                                        <label class="form-check-label">
                                                            <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['allotted_room']) ?>)
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="alert alert-info" id="totalUnitsText"></div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save Reading</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <h2>Filter Readings by Date</h2>
        <div class="filter-section">
            <form method="POST" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                    <a href="StudentReadings.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset to Last 30 Days
                    </a>
                </div>
            </form>
            <div class="mt-2">
                <small class="text-muted">
                    Showing readings from <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?>
                </small>
            </div>
        </div>

        <h2>Existing Readings</h2>
        <div class="table-responsive">
            <?php foreach ($readings_by_room as $room => $readings): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h4>Room <?php echo htmlspecialchars($room); ?></h4>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped table-bordered readingsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Previous Reading</th>
                                    <th>Recent Reading</th>
                                    <th>Total Room Units</th>
                                    <?php
                                    // Get unique student names for this room's readings
                                    $room_students = [];
                                    foreach ($readings as $reading) {
                                        if (isset($students[$reading['student_id']])) {
                                            $student_name = $students[$reading['student_id']]['name'];
                                            if (!in_array($student_name, $room_students)) {
                                                $room_students[] = $student_name;
                                            }
                                        }
                                    }
                                    foreach ($room_students as $student): ?>
                                        <th><?php echo htmlspecialchars($student); ?></th>
                                    <?php endforeach; ?>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $grouped_readings = [];
                                foreach ($readings as $reading) {
                                    $date = $reading['reading_date'];
                                    if (!isset($grouped_readings[$date])) {
                                        $grouped_readings[$date] = [
                                            'previous_reading' => $reading['previous_reading'],
                                            'recent_reading' => $reading['recent_reading'],
                                            'students' => []
                                        ];
                                    }
                                    if (isset($students[$reading['student_id']])) {
                                        $student_name = $students[$reading['student_id']]['name'];
                                        $units = $reading['total_units'];
                                        $cost = $units * $reading['unit_price'];
                                        $grouped_readings[$date]['students'][$student_name] = [
                                            'student_id' => $reading['student_id'],
                                            'units' => $units,
                                            'cost' => $cost
                                        ];
                                    }
                                }

                                foreach ($grouped_readings as $date => $data): 
                                    $total_room_units = $data['recent_reading'] - $data['previous_reading'];
                                ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d', strtotime($date)); ?></td>
                                        <td class="text-end"><?php echo number_format($data['previous_reading'], 2); ?></td>
                                        <td class="text-end"><?php echo number_format($data['recent_reading'], 2); ?></td>
                                        <td class="text-end"><?php echo number_format($total_room_units, 2); ?></td>
                                        <?php foreach ($room_students as $student): ?>
                                            <td class="text-end">
                                                <?php
                                                if (isset($data['students'][$student])) {
                                                    echo "Units: " . number_format($data['students'][$student]['units'], 2);
                                                    echo "<br>Cost: " . number_format($data['students'][$student]['cost'], 2);
                                                } else {
                                                    // Get student ID for status check
                                                    $student_id = null;
                                                    foreach ($students as $s) {
                                                        if ($s['name'] === $student) {
                                                            $student_id = $s['id'];
                                                            break;
                                                        }
                                                    }
                                                    if ($student_id) {
                                                        $status = getStudentStatus($conn, $student_id);
                                                        echo '<span class="text-muted">' . htmlspecialchars($status) . '</span>';
                                                    } else {
                                                        echo "N/A";
                                                    }
                                                }
                                                ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <button class="btn btn-sm btn-danger delete-reading" 
                                                    data-date="<?php echo $date; ?>" 
                                                    data-room="<?php echo $room; ?>">Delete</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th class="text-end">
                                        <?php
                                        $total_units = 0;
                                        foreach ($grouped_readings as $data) {
                                            $total_units += ($data['recent_reading'] - $data['previous_reading']);
                                        }
                                        echo number_format($total_units, 2);
                                        ?>
                                    </th>
                                    <?php foreach ($room_students as $student): ?>
                                        <th class="text-end">
                                            <?php
                                            $student_total_units = 0;
                                            $student_total_cost = 0;
                                            foreach ($grouped_readings as $data) {
                                                if (isset($data['students'][$student])) {
                                                    $student_total_units += $data['students'][$student]['units'];
                                                    $student_total_cost += $data['students'][$student]['cost'];
                                                }
                                            }
                                            echo "Units: " . number_format($student_total_units, 2);
                                            echo "<br>Cost: " . number_format($student_total_cost, 2);
                                            ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function filterStudents() {
            const selectedRoom = document.getElementById('room').value;
            const studentRows = document.querySelectorAll('.student-row');
            
            // First hide/show relevant students
            studentRows.forEach(row => {
                if (selectedRoom === '' || row.dataset.room === selectedRoom) {
                    row.style.display = 'block';
                    // Auto-select checkboxes for matching room
                    const checkbox = row.querySelector('input[type="checkbox"]');
                    if (row.dataset.room === selectedRoom) {
                        checkbox.checked = true;
                    } else {
                        checkbox.checked = false;
                    }
                } else {
                    row.style.display = 'none';
                    // Uncheck hidden students
                    row.querySelector('input[type="checkbox"]').checked = false;
                }
            });

            // Get last reading for selected room
            if (selectedRoom) {
                $.post('StudentReadings.php', {
                    action: 'get_last_reading',
                    room: selectedRoom
                }, function(response) {
                    const data = JSON.parse(response);
                    document.getElementById('previousReading').value = data.last_reading;
                    calculateTotalUnits();
                });
            } else {
                document.getElementById('previousReading').value = '';
            }
            
            calculateTotalUnits();
        }

        function calculateTotalUnits() {
            const previousReading = parseFloat(document.getElementById('previousReading').value) || 0;
            const recentReading = parseFloat(document.getElementById('recentReading').value) || 0;
            const totalUnits = recentReading - previousReading;
            
            const checkedStudents = document.querySelectorAll('input[name="students[]"]:checked').length;
            const unitsPerStudent = checkedStudents > 0 ? totalUnits / checkedStudents : 0;
            
            document.getElementById('totalUnitsText').innerHTML = `
                <strong>Summary:</strong><br>
                Total Units: ${totalUnits.toFixed(2)}<br>
                Selected Students: ${checkedStudents}<br>
                Units per Student: ${unitsPerStudent.toFixed(2)}
            `;
        }

        function validateForm() {
            const checkedStudents = document.querySelectorAll('input[name="students[]"]:checked').length;
            if (checkedStudents === 0) {
                alert('Please select at least one student.');
                return false;
            }
            return true;
        }

        $(document).ready(function() {
            // Set default date to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('readingDate').value = today;

            // Update calculations when checkboxes change
            $('input[name="students[]"]').on('change', calculateTotalUnits);

            $('.readingsTable').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ],
                pageLength: 25,
                order: [[0, 'desc']],
                orderFixed: [[0, 'desc']]
            });

            // Handle delete button click
            $('.delete-reading').click(function() {
                const date = $(this).data('date');
                const room = $(this).data('room');
                
                if (confirm('Are you sure you want to delete all readings for Room ' + room + ' on ' + date + '? This action cannot be undone.')) {
                    $.post('delete_reading.php', { 
                        date: date,
                        room: room
                    }, function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error deleting readings: ' + response.error);
                        }
                    }).fail(function() {
                        alert('Error deleting readings');
                    });
                }
            });
        });
    </script>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

    <script>
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>
