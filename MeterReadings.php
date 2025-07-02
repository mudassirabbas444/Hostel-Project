<?php
// Database connection
$conn = new mysqli('localhost', 'root', '', 'zumar');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set default to current month and year
$month = isset($_POST['month']) ? $_POST['month'] : date('m');
$year = isset($_POST['year']) ? $_POST['year'] : date('Y');

// Fetch meter readings for the given month and year
$query = "SELECT * FROM meter_readings WHERE MONTH(present_reading_date) = '$month' AND YEAR(present_reading_date) = '$year'";
$result = $conn->query($query);

// Handle add new reading form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['saveReading'])) {
    $room_no = $_POST['roomNo'];
    $present_reading_date = $_POST['presentReadingDate'];
    $previous_reading_date = $_POST['previousReadingDate'];
    $previous_reading = $_POST['previousReading'];
    $present_reading = $_POST['presentReading'];
    $unit_consumed = $present_reading - $previous_reading;  // Calculate unit consumed

    $insert_query = "INSERT INTO meter_readings (room_no, present_reading_date,previous_reading_date, previous_reading, present_reading, unit_consumed)
                    VALUES ('$room_no', '$present_reading_date','$previous_reading_date','$previous_reading', '$present_reading', '$unit_consumed')";
    $conn->query($insert_query);

    // Reload the page to update the table
    header("Location: MeterReadings.php");
    exit();
}

// Handle update form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['updateReading'])) {
    $id = $_POST['id'];
    $previous_reading = $_POST['previousReading'];
    $present_reading = $_POST['presentReading'];
    $unit_consumed = $present_reading - $previous_reading;  // Calculate unit consumed

    $update_query = "UPDATE meter_readings SET previous_reading='$present_reading', present_reading='$present_reading', unit_consumed='$unit_consumed' WHERE id='$id'";
    $conn->query($update_query);

    // Reload the page to update the table
    header("Location: MeterReadings.php");
    exit();
}

// Handle delete form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['deleteReading'])) {
    $id = $_POST['id'];
    $delete_query = "DELETE FROM meter_readings WHERE id='$id'";
    $conn->query($delete_query);

    // Reload the page to update the table
    header("Location: MeterReadings.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meter Readings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css" rel="stylesheet">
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
                <h2>Meter Readings</h2>
            </div>
            <div class="col text-end">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReadingModal">
                    <i class="fas fa-plus"></i> Add New Reading
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form action="MeterReadings.php" method="post" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Month</label>
                    <select name="month" class="form-select">
                        <?php
                        for ($i = 1; $i <= 12; $i++) {
                            $selected = ($i == $month) ? 'selected' : '';
                            echo "<option value='$i' $selected>" . date('F', mktime(0, 0, 0, $i, 1)) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        <?php
                        $currentYear = date('Y');
                        for ($i = $currentYear - 5; $i <= $currentYear + 5; $i++) {
                            $selected = ($i == $year) ? 'selected' : '';
                            echo "<option value='$i' $selected>$i</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                    <a href="MeterReadings.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Table Section -->
        <div class="table-responsive">
            <table class="table table-striped table-bordered" id="readingsTable">
                <thead>
                    <tr>
                        <th>Room No</th>
                        <th>Present Reading Date</th>
                        <th>Previous Reading Date</th>
                        <th>Previous Reading</th>
                        <th>Present Reading</th>
                        <th>Units Consumed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['room_no']); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['present_reading_date'])); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['previous_reading_date'])); ?></td>
                        <td><?php echo htmlspecialchars($row['previous_reading']); ?></td>
                        <td><?php echo htmlspecialchars($row['present_reading']); ?></td>
                        <td><?php echo htmlspecialchars($row['unit_consumed']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary edit-reading" data-id="<?php echo $row['id']; ?>">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-reading" data-id="<?php echo $row['id']; ?>">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Reading Modal -->
    <div class="modal fade" id="addReadingModal" tabindex="-1" aria-labelledby="addReadingModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addReadingModalLabel">Add New Reading</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="MeterReadings.php" method="post" id="addReadingForm">
                        <div class="mb-3">
                            <label for="roomNo" class="form-label">Room No</label>
                            <input type="text" class="form-control" id="roomNo" name="roomNo" required>
                        </div>
                        <div class="mb-3">
                            <label for="previousReadingDate" class="form-label">Previous Reading Date</label>
                            <input type="date" class="form-control" id="previousReadingDate" name="previousReadingDate" required>
                        </div>
                        <div class="mb-3">
                            <label for="presentReadingDate" class="form-label">Present Reading Date</label>
                            <input type="date" class="form-control" id="presentReadingDate" name="presentReadingDate" required>
                        </div>
                        <div class="mb-3">
                            <label for="previousReading" class="form-label">Previous Reading</label>
                            <input type="number" class="form-control" id="previousReading" name="previousReading" required>
                        </div>
                        <div class="mb-3">
                            <label for="presentReading" class="form-label">Present Reading</label>
                            <input type="number" class="form-control" id="presentReading" name="presentReading" required>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" name="saveReading">Save Reading</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Reading Modal -->
    <div class="modal fade" id="editReadingModal" tabindex="-1" aria-labelledby="editReadingModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editReadingModalLabel">Edit Reading</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="MeterReadings.php" method="post" id="editReadingForm">
                        <input type="hidden" name="id" id="editId">
                        <div class="mb-3">
                            <label for="editPreviousReading" class="form-label">Previous Reading</label>
                            <input type="number" class="form-control" id="editPreviousReading" name="previousReading" required>
                        </div>
                        <div class="mb-3">
                            <label for="editPresentReading" class="form-label">Present Reading</label>
                            <input type="number" class="form-control" id="editPresentReading" name="presentReading" required>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" name="updateReading">Update Reading</button>
                        </div>
            </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        $(document).ready(function() {
            $('#readingsTable').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ],
                pageLength: 25,
                order: [[1, 'desc']], // Sort by present reading date desc
                responsive: true
            });

            // Delete reading
            $('.delete-reading').click(function() {
                if (confirm('Are you sure you want to delete this reading?')) {
                    const id = $(this).data('id');
                    const form = $('<form method="post"></form>');
                    form.append('<input type="hidden" name="id" value="' + id + '">');
                    form.append('<input type="hidden" name="deleteReading" value="1">');
                    $('body').append(form);
                    form.submit();
                }
            });

            // Edit reading
            $('.edit-reading').click(function() {
                const row = $(this).closest('tr');
                const id = $(this).data('id');
                const previousReading = row.find('td:eq(3)').text(); // Previous reading is at index 3
                const presentReading = row.find('td:eq(4)').text(); // Present reading is at index 4

                $('#editId').val(id);
                $('#editPreviousReading').val(previousReading);
                $('#editPresentReading').val(presentReading);
                $('#editReadingModal').modal('show');
            });

            // Calculate units consumed on add form
            $('#addReadingForm input[type="number"]').on('input', function() {
                const previousReading = parseFloat($('#previousReading').val()) || 0;
                const presentReading = parseFloat($('#presentReading').val()) || 0;
                const unitsConsumed = presentReading - previousReading;
                // You could display this somewhere in the form if needed
            });

            // Calculate units consumed on edit form
            $('#editReadingForm input[type="number"]').on('input', function() {
                const previousReading = parseFloat($('#editPreviousReading').val()) || 0;
                const presentReading = parseFloat($('#editPresentReading').val()) || 0;
                const unitsConsumed = presentReading - previousReading;
                // You could display this somewhere in the form if needed
            });

            // Set default dates in add form
            const today = new Date().toISOString().split('T')[0];
            $('#presentReadingDate').val(today);
            // Set previous reading date to first day of current month
            const firstDay = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];
            $('#previousReadingDate').val(firstDay);
        });
    </script>
</body>
</html>