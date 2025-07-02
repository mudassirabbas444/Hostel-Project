<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar"; // Replace with your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Excel export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="students_data.xls"');
    header('Cache-Control: max-age=0');

    // Create Excel content
    echo "Name\tFather Name\tCNIC\tPhone\tPermanent Address\tInstitution Name\n";
    
    // Fetch and output data
    $exportSql = "SELECT name, father_name, cnic, phone, guardian_phone, permanent_address, institution_name FROM students";
    $exportResult = $conn->query($exportSql);
    
    if ($exportResult->num_rows > 0) {
        while ($row = $exportResult->fetch_assoc()) {
            echo $row['name'] . "\t";
            echo $row['father_name'] . "\t";
            echo $row['cnic'] . "\t";
            echo $row['phone'] . "\t";
            echo $row['permanent_address'] . "\t";
            echo $row['institution_name'] . "\n";
        }
    }
    exit();
}

// Handle student removal
if (isset($_GET['remove'])) {
    $id = intval($_GET['remove']);

    // Get the student's data before deleting
    $sqlGetStudent = "SELECT id, name, date_of_leaving FROM students WHERE id = $id";
    $studentResult = $conn->query($sqlGetStudent);

    if ($studentResult->num_rows > 0) {
        $studentData = $studentResult->fetch_assoc();

        // Insert the leaving data into the student_leaving_records table
        $name = $studentData['name'];
        $date_of_leaving = date('Y-m-d'); 
        $sqlInsertLeavingRecord = "INSERT INTO student_leaving_records (student_id, name, date_of_leaving)
                                   VALUES ($id, '$name', '$date_of_leaving')";
        
        if ($conn->query($sqlInsertLeavingRecord) === TRUE) {
            // Now delete the student from the students table
            $sqlDeleteStudent = "DELETE FROM students WHERE id = $id";
            if ($conn->query($sqlDeleteStudent) === TRUE) {
                $message = "Student deleted successfully!";
            } else {
                $message = "Error deleting student: " . $conn->error;
            }
        } else {
            $message = "Error inserting leaving record: " . $conn->error;
        }
    } else {
        $message = "Student not found.";
    }

    header("Location: studentsData.php"); // Redirect to avoid form resubmission
    exit();
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First delete related room change records
        $delete_room_changes_sql = "DELETE FROM room_changes WHERE student_id = ?";
        $delete_room_changes_stmt = $conn->prepare($delete_room_changes_sql);
        $delete_room_changes_stmt->bind_param("i", $delete_id);
        $delete_room_changes_stmt->execute();
        
        // Then delete the student
        $delete_sql = "DELETE FROM students WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $delete_id);
        $delete_stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to refresh the page
        header("Location: StudentsData.php");
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = "Error deleting student: " . $e->getMessage();
    }
}

// Handle search functionality
$search = '';
$whereConditions = [];

if (isset($_POST['search'])) {
    $search = $conn->real_escape_string($_POST['search']);
    $whereConditions[] = "name LIKE '%$search%'";
    $whereConditions[] = "allotted_room LIKE '%$search%'";
    $whereConditions[] = "id LIKE '%$search%'";
    $whereConditions[] = "status LIKE '%$search%'";
}

// Build the SQL query
$sql = "SELECT * FROM students";
if (!empty($whereConditions)) {
    $sql .= " WHERE " . implode(' OR ', $whereConditions);
}

$result = $conn->query($sql);

// Fetch students data
$students = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <!-- Add required libraries for PDF and Excel export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    
    <!-- Add DataTables Buttons and PDF export libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.70/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.70/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    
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
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-live {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        .status-leaved {
            background-color: #f8d7da;
            color: #842029;
        }
        
        /* Export button styles */
        .export-buttons {
            margin-bottom: 1rem;
        }
        
        .export-btn {
            padding: 0.375rem 0.75rem;
            margin-right: 0.5rem;
            border-radius: 0.25rem;
            transition: all 0.3s ease;
        }
        
        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        /* Student details modal styles */
        .student-detail-modal .modal-header {
            background: linear-gradient(135deg, #bea4ab43, #5650f751);
            border-bottom: none;
        }
        
        .student-detail-modal .student-image-lg {
            max-width: 200px;
            max-height: 200px;
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 1.5rem;
            border: 5px solid #fff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .student-detail-modal .detail-label {
            font-weight: 600;
            color: #666;
        }
        
        .student-detail-modal .detail-value {
            color: #333;
        }
        
        .print-section {
            display: none;
        }
        
        @media print {
            .print-section {
                display: block;
            }
            .no-print {
                display: none;
            }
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
                    <h2>Students Data</h2>
                </div>
                <div class="col text-end">
                    <a href="?export=excel" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="studentsTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Reg No</th>
                                    <th>Room</th>
                                    <th>Name</th>
                                    <th>Father Name</th>
                                    <th>Phone</th>
                                    <th>Father Phone</th>
                                    <th>CNIC</th>
                                    <th>Address</th>
                                    <th>Institute</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['id']); ?></td>
                                        <td><?php echo htmlspecialchars($student['allotted_room']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['father_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($student['guardian_phone']); ?></td>
                                        <td><?php echo htmlspecialchars($student['cnic']); ?></td>
                                        <td><?php echo htmlspecialchars($student['permanent_address']); ?></td>
                                        <td><?php echo htmlspecialchars($student['institution_name']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $student['status'] === 'live' ? 'status-live' : 'status-leaved'; ?>">
                                                <?php echo ucfirst(htmlspecialchars($student['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a data-student-id="<?php echo $student['id']; ?>" class="btn btn-info btn-sm view-details">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <a href="updateStudent.php?id=<?php echo $student['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Update
                                                </a>
                                                <a href="registration_voucher.php?id=<?php echo $student['id']; ?>" class="btn btn-success btn-sm" target="_blank">
                                                    <i class="fas fa-file-invoice"></i> Voucher
                                                </a>
                                                <a href="fee_voucher.php?id=<?php echo $student['id']; ?>" class="btn btn-warning btn-sm" target="_blank">
                                                    <i class="fas fa-money-bill-wave"></i> Fee Voucher
                                                </a>
                                                <?php if ($student['status'] !== 'live'): ?>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeStudent(<?php echo $student['id']; ?>)">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Details Modal -->
    <div class="modal fade student-detail-modal" id="studentDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-graduate me-2"></i>Student Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="studentDetailContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <div class="export-buttons">
                        <button type="button" class="btn btn-primary export-btn" onclick="printStudentDetails()">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                        <button type="button" class="btn btn-success export-btn" onclick="exportToPDF()">
                            <i class="fas fa-file-pdf me-2"></i>Save as PDF
                        </button>
                        <button type="button" class="btn btn-info export-btn" onclick="exportToExcel()">
                            <i class="fas fa-file-excel me-2"></i>Export to Excel
                        </button>
                    </div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            var table = $('#studentsTable').DataTable({
                responsive: true,
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
            });

            // View Details Button Click
            $('.view-details').click(function() {
                var studentId = $(this).data('student-id');
                loadStudentDetails(studentId);
            });

            // Export Details Button Click
            $('.export-details').click(function() {
                var studentId = $(this).data('student-id');
                loadStudentDetails(studentId, true);
            });
        });

        function loadStudentDetails(studentId, showExport = false) {
            $.ajax({
                url: 'get_student_details.php',
                type: 'GET',
                data: { id: studentId },
                success: function(response) {
                    $('#studentDetailContent').html(response);
                    $('#studentDetailModal').modal('show');
                    if (showExport) {
                        $('.export-buttons').show();
                    }
                }
            });
        }

        function printStudentDetails() {
            var printContent = document.getElementById('studentDetailContent').innerHTML;
            var originalContent = document.body.innerHTML;

            document.body.innerHTML = `
                <div class="print-section">
                    <div class="container">
                        ${printContent}
                    </div>
                </div>`;

            window.print();
            document.body.innerHTML = originalContent;
            location.reload();
        }

        function exportToPDF() {
            var element = document.getElementById('studentDetailContent');
            var opt = {
                margin: [10, 10],
                filename: 'student_details.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2,
                    useCORS: true,
                    logging: true
                },
                jsPDF: { 
                    unit: 'mm', 
                    format: 'a4', 
                    orientation: 'portrait' 
                }
            };

            // Generate PDF
            html2pdf().from(element).set(opt).save().catch(err => {
                console.error('PDF generation failed:', err);
                alert('Failed to generate PDF. Please try again.');
            });
        }

        function exportToExcel() {
            // Prepare data array
            var data = [['Field', 'Value']]; // Header row
            
            // Get all detail rows
            var rows = document.querySelectorAll('#studentDetailContent .row');
            rows.forEach(function(row) {
                var label = row.querySelector('.detail-label');
                var value = row.querySelector('.detail-value');
                
                if (label && value) {
                    // Clean the text content
                    var labelText = label.textContent.trim();
                    var valueText = value.textContent.trim();
                    
                    // Skip empty rows
                    if (labelText && valueText) {
                        data.push([labelText, valueText]);
                    }
                }
            });

            try {
                // Create workbook and worksheet
                var wb = XLSX.utils.book_new();
                var ws = XLSX.utils.aoa_to_sheet(data);

                // Set column widths
                ws['!cols'] = [
                    { wch: 20 }, // Field column
                    { wch: 40 }  // Value column
                ];

                // Add worksheet to workbook
                XLSX.utils.book_append_sheet(wb, ws, "Student Details");

                // Generate Excel file
                XLSX.writeFile(wb, "student_details.xlsx");
            } catch (err) {
                console.error('Excel generation failed:', err);
                alert('Failed to generate Excel file. Please try again.');
            }
        }

        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }
    </script>
</body>
</html>
