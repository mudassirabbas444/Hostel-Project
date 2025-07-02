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

// Fetch message from URL
$message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : '';
// Fetch room data
$sql = "SELECT * FROM rooms";
$result = $conn->query($sql);

$rooms = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
}

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Status</title>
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
        .btn-primary {
            background: linear-gradient(135deg, #bea4ab, #5550f7);
            border: none;
            transition: all 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background: linear-gradient(-135deg, #bea4ab, #5550f7);
            transform: translateY(-2px);
        }

        /* Table styles */
        .table {
            margin-bottom: 0;
        }
        .table th {
            background: linear-gradient(135deg, #bea4ab43, #5650f751);
            border-bottom: none;
            font-weight: 600;
            color: #333;
        }
        .table td {
            vertical-align: middle;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(189, 163, 170, 0.1);
        }
        .badge {
            font-size: 0.875rem;
            padding: 0.5em 0.75em;
        }
        .badge-available {
            background-color: #28a745;
        }
        .badge-booked {
            background-color: #dc3545;
        }
        .badge-leaving {
            background-color: #ffc107;
            color: #000;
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
            <!-- Room Status Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">
                        <i class="fas fa-door-open me-2"></i>Room Status
                    </h4>
                    <div class="btn-group">
                        <button type="button" class="btn btn-success" onclick="exportToExcel()">
                            <i class="fas fa-file-excel me-2"></i>Export Excel
                        </button>
                        <button type="button" class="btn btn-danger" onclick="exportToPDF()">
                            <i class="fas fa-file-pdf me-2"></i>Export PDF
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Room No</th>
                                    <th>Seats</th>
                                    <th>Living</th>
                                    <th>Booked</th>
                                    <th>Available</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rooms as $room): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($room['room_no']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($room['seats']); ?></td>
                                        <td>
                                            <span class="badge badge-leaving">
                                                <?php echo htmlspecialchars($room['leaving']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-booked">
                                                <?php echo htmlspecialchars($room['booked']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-available">
                                                <?php echo htmlspecialchars($room['available']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary edit-room" 
                                                    data-room-no="<?php echo htmlspecialchars($room['room_no']); ?>"
                                                    data-seats="<?php echo htmlspecialchars($room['seats']); ?>"
                                                    data-leaving="<?php echo htmlspecialchars($room['leaving']); ?>"
                                                    data-booked="<?php echo htmlspecialchars($room['booked']); ?>"
                                                    data-available="<?php echo htmlspecialchars($room['available']); ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger delete-room"
                                                    data-room-no="<?php echo htmlspecialchars($room['room_no']); ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add/Update Room Form -->
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-plus-circle me-2"></i>Add/Update Room
                    </h4>
                </div>
                <div class="card-body">
                    <form action="rooms.php" method="post" class="row g-3" id="roomForm">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <div class="col-md-4">
                            <label for="roomNo" class="form-label">Room No</label>
                            <input type="text" class="form-control" id="roomNo" name="roomNo" required>
                        </div>
                        <div class="col-md-4">
                            <label for="seats" class="form-label">Total Seats</label>
                            <input type="number" class="form-control" id="seats" name="seats" required>
                        </div>
                        <div class="col-md-4">
                            <label for="leaving" class="form-label">Leaving</label>
                            <input type="number" class="form-control" id="leaving" name="leaving" required>
                        </div>
                        <div class="col-md-4">
                            <label for="booked" class="form-label">Booked</label>
                            <input type="number" class="form-control" id="booked" name="booked" required>
                        </div>
                        <div class="col-md-4">
                            <label for="available" class="form-label">Available</label>
                            <input type="number" class="form-control" id="available" name="available" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Room
                            </button>
                            <button type="button" class="btn btn-secondary" id="cancelEdit" style="display: none;">
                                <i class="fas fa-times me-2"></i>Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }

        function exportToExcel() {
            // Create a temporary table for export
            const table = document.createElement('table');
            const thead = document.createElement('thead');
            const tbody = document.createElement('tbody');
            
            // Add headers
            const headers = ['Room No', 'Seats', 'Living', 'Booked', 'Available'];
            const headerRow = document.createElement('tr');
            headers.forEach(header => {
                const th = document.createElement('th');
                th.textContent = header;
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            table.appendChild(thead);
            
            // Add data rows
            const rows = document.querySelectorAll('.table tbody tr');
            rows.forEach(row => {
                const newRow = document.createElement('tr');
                const cells = row.querySelectorAll('td');
                cells.forEach(cell => {
                    const newCell = document.createElement('td');
                    newCell.textContent = cell.textContent.trim();
                    newRow.appendChild(newCell);
                });
                tbody.appendChild(newRow);
            });
            table.appendChild(tbody);
            
            // Convert table to CSV
            let csv = [];
            const rows2 = table.querySelectorAll('tr');
            rows2.forEach(row => {
                const rowData = [];
                row.querySelectorAll('th, td').forEach(cell => {
                    rowData.push(cell.textContent.trim());
                });
                csv.push(rowData.join(','));
            });
            
            // Create and download CSV file
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'room_status.csv';
            link.click();
        }

        function exportToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Add title
            doc.setFontSize(16);
            doc.text('Room Status Report', 14, 15);
            doc.setFontSize(10);
            
            // Get table data
            const tableData = [];
            const headers = ['Room No', 'Seats', 'Living', 'Booked', 'Available'];
            tableData.push(headers);
            
            const rows = document.querySelectorAll('.table tbody tr');
            rows.forEach(row => {
                const rowData = [];
                row.querySelectorAll('td').forEach(cell => {
                    rowData.push(cell.textContent.trim());
                });
                tableData.push(rowData);
            });
            
            // Generate PDF table
            doc.autoTable({
                head: [headers],
                body: tableData.slice(1),
                startY: 20,
                theme: 'grid',
                headStyles: { fillColor: [190, 164, 171] },
                styles: { fontSize: 8 },
                columnStyles: {
                    0: { cellWidth: 30 },
                    1: { cellWidth: 30 },
                    2: { cellWidth: 30 },
                    3: { cellWidth: 30 },
                    4: { cellWidth: 30 }
                }
            });
            
            // Save PDF
            doc.save('room_status.pdf');
        }

        $(document).ready(function() {
            // Handle edit button click
            $('.edit-room').click(function() {
                const roomNo = $(this).data('room-no');
                const seats = $(this).data('seats');
                const leaving = $(this).data('leaving');
                const booked = $(this).data('booked');
                const available = $(this).data('available');
                
                $('#roomNo').val(roomNo);
                $('#seats').val(seats);
                $('#leaving').val(leaving);
                $('#booked').val(booked);
                $('#available').val(available);
                $('#formAction').val('update');
                $('#cancelEdit').show();
                
                // Scroll to form
                $('html, body').animate({
                    scrollTop: $('#roomForm').offset().top - 100
                }, 500);
            });

            // Handle cancel button click
            $('#cancelEdit').click(function() {
                $('#roomForm')[0].reset();
                $('#formAction').val('add');
                $('#cancelEdit').hide();
                // Reset leaving and booked to 0 for new room
                $('#leaving').val(0);
                $('#booked').val(0);
                $('#available').val($('#seats').val() || 0);
            });

            // Handle seats input change
            $('#seats').on('input', function() {
                const totalSeats = parseInt($(this).val()) || 0;
                const action = $('#formAction').val();
                
                if (action === 'add') {
                    // For new rooms, set leaving and booked to 0
                    $('#leaving').val(0);
                    $('#booked').val(0);
                    $('#available').val(totalSeats);
                } else {
                    // For updating rooms, keep existing values and update available
                    const leaving = parseInt($('#leaving').val()) || 0;
                    const booked = parseInt($('#booked').val()) || 0;
                    const available = totalSeats - (leaving + booked);
                    $('#available').val(Math.max(0, available));
                }
            });

            // Handle leaving and booked input changes
            $('#leaving, #booked').on('input', function() {
                const totalSeats = parseInt($('#seats').val()) || 0;
                const leaving = parseInt($('#leaving').val()) || 0;
                const booked = parseInt($('#booked').val()) || 0;
                const available = totalSeats - (leaving + booked);
                $('#available').val(Math.max(0, available));
            });

            // Handle delete button click
            $('.delete-room').click(function() {
                const roomNo = $(this).data('room-no');
                if (confirm('Are you sure you want to delete this room?')) {
                    $.post('rooms.php', {
                        action: 'delete',
                        roomNo: roomNo
                    }, function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error deleting room: ' + response.message);
                        }
                    });
                }
            });

            // Initialize form for new room
            if ($('#formAction').val() === 'add') {
                $('#leaving').val(0);
                $('#booked').val(0);
                $('#available').val($('#seats').val() || 0);
            }
        });
    </script>
</body>
</html>
