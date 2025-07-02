<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle search functionality for student data
$search = '';
if (isset($_POST['search'])) {
    $search = $conn->real_escape_string($_POST['search']);
}

// Fetch students grouped by room
$sql = "SELECT * FROM students where status='live' ORDER BY CAST(SUBSTRING_INDEX(allotted_room, ' ', -1) AS UNSIGNED)";
if ($search) {
    $sql .= " WHERE name LIKE '%$search%' OR allotted_room LIKE '%$search%' OR id LIKE '%$search%'";
}

$result = $conn->query($sql);
$students_by_room = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Group students by allotted_room
        $students_by_room[$row['allotted_room']][] = $row;
    }
}

// Sort the rooms array by room number
ksort($students_by_room, SORT_NATURAL);

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students In Room</title>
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
        .student-image {
            max-width: 50px;
            max-height: 50px;
            border-radius: 50%;
        }
        .room-header {
            background: linear-gradient(135deg, #bea4ab43, #5650f751);
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 1.2rem;
            font-weight: 500;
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
            <div class="row mb-3">
                <div class="col">
                    <h2>Students In Room</h2>
                </div>
            </div>

            <?php if (!empty($students_by_room)): ?>
                <?php foreach ($students_by_room as $room => $students): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="room-header">
                                <i class="fas fa-door-open me-2"></i>Room: <?php echo htmlspecialchars($room); ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered roomTable">
                                    <thead>
                                        <tr>
                                            <th>Reg. No</th>
                                            <th>Name</th>
                                            <th>Joining Date</th>
                                            <th>Leaving Date</th>
                                           
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['id']); ?></td>
                                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                                <td><?php echo date('d-m-Y', strtotime($student['date_of_joining'])); ?></td>
                                                <td><?php 
                                                    $leaving_date = $student['date_of_leaving'];
                                                    if ($leaving_date && $leaving_date !== '0000-00-00' && $leaving_date !== '01-01-0001') {
                                                        echo date('d-m-Y', strtotime($leaving_date));
                                                    } else {
                                                        echo '';
                                                    }
                                                ?></td>
                             
                                                <td>
                                                    <a href="changeRoom.php?id=<?php echo htmlspecialchars($student['id']); ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-exchange-alt"></i> Change Room
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>No students found for the search criteria.
                </div>
            <?php endif; ?>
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
            $('.roomTable').each(function() {
                $(this).DataTable({
                    dom: 'Bfrtip',
                    buttons: [
                        'copy', 'csv', 'excel', 'pdf', 'print'
                    ],
                    pageLength: 5,
                    lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                    order: [[0, 'asc']], // Sort by Reg. No ascending
                    responsive: true
                });
            });
        });
    </script>
</body>
</html>
