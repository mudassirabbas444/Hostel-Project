<?php
require_once('db_connection.php');

// Get filter values
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Build the query with filters
$sql = "SELECT 
            fr.*,
            s.id as student_id,
            s.name as student_name,
            s.father_name,
            s.cnic,
            s.phone,
            s.guardian_phone,
            s.rent as monthly_rent,
            s.security,
            s.permanent_address,
            s.institution_name,
            s.date_of_joining,
            s.date_of_leaving,
            s.allotted_room,
            s.sub_meter_reading,
            s.verified_by,
            s.status,
            s.profile_picture,
            s.agreement,
            s.leaving,
            s.security_rcvd
        FROM financialrecords fr
        INNER JOIN students s ON fr.student_id = s.id
        WHERE fr.type = 'Student'";

$params = [];
$types = "";

if ($startDate) {
    $sql .= " AND fr.date >= ?";
    $params[] = $startDate;
    $types .= "s";
}
if ($endDate) {
    $sql .= " AND fr.date <= ?";
    $params[] = $endDate;
    $types .= "s";
}

$sql .= " ORDER BY fr.date DESC, fr.id DESC";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Calculate summary totals
$totalRent = 0.00;
$totalRentReceived = 0.00;
$totalBill = 0.00;
$totalBillReceived = 0.00;
$totalPrevious = 0.00;
$totalPreviousReceived = 0.00;
$totalPending = 0.00;
$totalIncome = 0.00;
$totalExpense = 0.00;
$totalBalance = 0.00;

// Calculate totals from the result set
while ($row = $result->fetch_assoc()) {
    $totalRent += floatval($row['rent']);
    $totalRentReceived += floatval($row['rent_rcvd']);
    $totalBill += floatval($row['bill']);
    $totalBillReceived += floatval($row['bill_rcvd']);
    $totalPrevious += floatval($row['prev']);
    $totalPreviousReceived += floatval($row['prev_rcvd']);
    $totalPending += floatval($row['pending']);
    $totalIncome += floatval($row['income']);
    $totalExpense += floatval($row['expense']);
    $totalBalance += floatval($row['balance']);
}

// Reset the result pointer
$result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Account Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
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

        .amount-column {
            text-align: right;
        }
        
        .negative-amount {
            color: #dc3545;
        }
        .positive-amount {
            color: #198754;
        }
        .profile-picture {
            max-width: 50px;
            height: auto;
            border-radius: 50%;
        }
        .details-row {
            background-color: #f8f9fa;
        }
        .filter-section {
            background-color: #f8f9fa;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .filter-section .form-label {
            font-weight: 500;
        }
        .card {
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #eee;
            padding: 15px 20px;
        }
        .card-body {
            padding: 20px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn i {
            font-size: 0.875rem;
        }
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .table td {
            vertical-align: middle;
        }
        .details-row td {
            padding: 15px 20px;
        }
        
        .details-row p {
            margin-bottom: 8px;
        }
        .details-row strong {
            color: #666;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar" id="sidebar">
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
                <h2>Hostel Account Summary</h2>
            </div>
            <div class="col text-end">
                    <button onclick="exportSummaryToPDF()" class="btn btn-danger me-2">
                        <i class="fas fa-file-pdf"></i> Export Summary as PDF
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Income</h5>
                            <h3 class="card-text">Rs. <?php echo number_format($totalIncome, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Expense</h5>
                            <h3 class="card-text">Rs. <?php echo number_format($totalExpense, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <h5 class="card-title">Total Pending</h5>
                            <h3 class="card-text">Rs. <?php echo number_format($totalPending, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Balance</h5>
                            <h3 class="card-text">Rs. <?php echo number_format($totalBalance, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Detailed Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="summary-item">
                                <span class="summary-label">Total Rent:</span>
                                <span class="summary-value">Rs. <?php echo number_format($totalRent, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Rent Received:</span>
                                <span class="summary-value text-success">Rs. <?php echo number_format($totalRentReceived, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Bill:</span>
                                <span class="summary-value">Rs. <?php echo number_format($totalBill, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Bill Received:</span>
                                <span class="summary-value text-success">Rs. <?php echo number_format($totalBillReceived, 2); ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="summary-item">
                                <span class="summary-label">Total Previous:</span>
                                <span class="summary-value">Rs. <?php echo number_format($totalPrevious, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Previous Received:</span>
                                <span class="summary-value text-success">Rs. <?php echo number_format($totalPreviousReceived, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Pending:</span>
                                <span class="summary-value text-danger">Rs. <?php echo number_format($totalPending, 2); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Balance:</span>
                                <span class="summary-value text-primary">Rs. <?php echo number_format($totalBalance, 2); ?></span>
                            </div>
                        </div>
                    </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form id="filterForm" class="row g-3" method="get">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="HostelAccountSummery.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Records Table -->
        <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                    <tr>
                        <th>Date</th>
                            <th>Reg NO</th>
                        <th>Room</th>
                            <th>Name</th>
                            <th>Security</th>
                            <th>Security Receive</th>
                        <th>Rent</th>
                            <th>Rent Received</th>
                        <th>Bill</th>
                            <th>Bill Received</th>
                        <th>Previous</th>
                            <th>Previous Received</th>
                            <th>Total</th>
                            <th>Received</th>
                        <th>Pending</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $sql = "SELECT 
                                fr.date,
                                s.id,
                                s.allotted_room as room,
                                s.date_of_joining,
                                s.date_of_leaving,
                                s.name,
                                s.security,
                                s.security_rcvd,
                                fr.rent,
                                fr.rent_rcvd,
                                fr.bill,
                                fr.bill_rcvd,
                                fr.prev,
                                fr.prev_rcvd,
                                (fr.rent + fr.bill + fr.prev) as total,
                                (fr.rent_rcvd + fr.bill_rcvd + fr.prev_rcvd) as received,
                                (fr.rent + fr.bill + fr.prev - fr.rent_rcvd - fr.bill_rcvd - fr.prev_rcvd) as pending
                            FROM students s
                            LEFT JOIN financialrecords fr ON s.id = fr.student_id
                            WHERE fr.type = 'Student'
                            ORDER BY fr.date DESC";

                        $result = $conn->query($sql);

                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . date('d-m-y', strtotime($row['date'])) . "</td>";
                                echo "<td>" . $row['id'] . "</td>";
                                echo "<td>R: " . $row['room'] . "</td>";
                                         echo "<td>" . $row['name'] . "</td>";
                                echo "<td>" . number_format($row['security'], 0) . "</td>";
                                echo "<td>" . number_format($row['security_rcvd'], 0) . "</td>";
                                echo "<td>" . ($row['rent'] > 0 ? number_format($row['rent'], 0) : '-') . "</td>";
                                echo "<td>" . ($row['rent_rcvd'] > 0 ? number_format($row['rent_rcvd'], 0) : '-') . "</td>";
                                echo "<td>" . ($row['bill'] > 0 ? number_format($row['bill'], 0) : '-') . "</td>";
                                echo "<td>" . ($row['bill_rcvd'] > 0 ? number_format($row['bill_rcvd'], 0) : '-') . "</td>";
                                echo "<td>" . ($row['prev'] > 0 ? number_format($row['prev'], 0) : '-') . "</td>";
                                echo "<td>" . ($row['prev_rcvd'] > 0 ? number_format($row['prev_rcvd'], 0) : '-') . "</td>";
                                echo "<td>" . number_format($row['total'], 0) . "</td>";
                                echo "<td>" . number_format($row['received'], 0) . "</td>";
                                echo "<td>" . number_format($row['pending'], 0) . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='17' class='text-center'>No records found</td></tr>";
                        }
                        ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.2.9/js/responsive.bootstrap5.min.js"></script>
    <script>
        function exportSummaryToPDF() {
            // Get the current date for the report
            const currentDate = new Date().toLocaleDateString();
            
            // Get the date range from the filter inputs
            const startDate = document.querySelector('input[name="start_date"]').value;
            const endDate = document.querySelector('input[name="end_date"]').value;
            
            // Get values from summary cards
            const totalIncome = document.querySelector('.bg-primary .card-text').textContent.trim();
            const totalExpense = document.querySelector('.bg-danger .card-text').textContent.trim();
            const totalPending = document.querySelector('.bg-warning .card-text').textContent.trim();
            const totalBalance = document.querySelector('.bg-success .card-text').textContent.trim();
            
            // Get values from detailed summary
            const summaryValues = {};
            document.querySelectorAll('.summary-item').forEach(item => {
                const label = item.querySelector('.summary-label').textContent.trim();
                const value = item.querySelector('.summary-value').textContent.trim();
                summaryValues[label] = value;
            });

            // Define the document definition
            const docDefinition = {
                content: [
                    {
                        text: 'Hostel Account Summary Report',
                        style: 'header',
                        alignment: 'center',
                        margin: [0, 0, 0, 20]
                    },
                    {
                        text: `Generated on: ${currentDate}`,
                        alignment: 'right',
                        margin: [0, 0, 0, 10]
                    },
                    {
                        text: `Date Range: ${startDate || 'Start'} to ${endDate || 'End'}`,
                        alignment: 'right',
                        margin: [0, 0, 0, 20]
                    },
                    {
                        text: 'Summary Overview',
                        style: 'subheader',
                        margin: [0, 0, 0, 10]
                    },
                    {
                        table: {
                            headerRows: 1,
                            widths: ['*', '*'],
                            body: [
                                [{ text: 'Item', style: 'tableHeader' }, { text: 'Amount', style: 'tableHeader' }],
                                [{ text: 'Total Income', style: 'income' }, { text: totalIncome, style: 'income' }],
                                [{ text: 'Total Expense', style: 'expense' }, { text: totalExpense, style: 'expense' }],
                                [{ text: 'Total Pending', style: 'pending' }, { text: totalPending, style: 'pending' }],
                                [{ text: 'Total Balance', style: 'balance' }, { text: totalBalance, style: 'balance' }]
                            ]
                        }
                    },
                    {
                        text: 'Detailed Summary',
                        style: 'subheader',
                        margin: [0, 20, 0, 10]
                    },
                    {
                        table: {
                            headerRows: 1,
                            widths: ['*', '*'],
                            body: [
                                [{ text: 'Item', style: 'tableHeader' }, { text: 'Amount', style: 'tableHeader' }],
                                ['Total Rent:', summaryValues['Total Rent:']],
                                ['Total Rent Received:', summaryValues['Total Rent Received:']],
                                ['Total Bill:', summaryValues['Total Bill:']],
                                ['Total Bill Received:', summaryValues['Total Bill Received:']],
                                ['Total Previous:', summaryValues['Total Previous:']],
                                ['Total Previous Received:', summaryValues['Total Previous Received:']],
                                ['Total Pending:', summaryValues['Total Pending:']],
                                ['Total Balance:', summaryValues['Total Balance:']]
                            ]
                        }
                    }
                ],
                styles: {
                    header: {
                        fontSize: 22,
                        bold: true,
                        margin: [0, 0, 0, 10]
                    },
                    subheader: {
                        fontSize: 16,
                        bold: true,
                        margin: [0, 0, 0, 10]
                    },
                    tableHeader: {
                        bold: true,
                        fontSize: 13,
                        color: 'black'
                    },
                    income: {
                        bold: true,
                        fontSize: 13,
                        color: '#198754'
                    },
                    expense: {
                        bold: true,
                        fontSize: 13,
                        color: '#dc3545'
                    },
                    pending: {
                        bold: true,
                        fontSize: 13,
                        color: '#ffc107'
                    },
                    balance: {
                        bold: true,
                        fontSize: 13,
                        color: '#0d6efd'
                    }
                },
                defaultStyle: {
                    fontSize: 12
                },
                pageMargins: [40, 40, 40, 40]
            };

            // Generate and download the PDF
            pdfMake.createPdf(docDefinition).download('Hostel_Account_Summary.pdf');
        }

        $(document).ready(function() {
            var table = $('#summaryTable').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'collection',
                        text: '<i class="fas fa-download"></i> Export',
                        className: 'btn btn-primary',
                        buttons: [
                            {
                                extend: 'excel',
                                text: '<i class="fas fa-file-excel"></i> Excel',
                                className: 'btn btn-success',
                                exportOptions: {
                                    columns: ':not(:first-child)'
                                }
                            },
                            {
                                extend: 'pdf',
                                text: '<i class="fas fa-file-pdf"></i> PDF',
                                className: 'btn btn-danger',
                                exportOptions: {
                                    columns: ':not(:first-child)'
                                }
                            },
                            {
                                extend: 'csv',
                                text: '<i class="fas fa-file-csv"></i> CSV',
                                className: 'btn btn-info',
                                exportOptions: {
                                    columns: ':not(:first-child)'
                                }
                            }
                        ]
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print"></i> Print',
                        className: 'btn btn-secondary',
                        exportOptions: {
                            columns: ':not(:first-child)'
                        }
                    }
                ],
                pageLength: 25,
                order: [[1, 'desc']],
                columnDefs: [
                    {
                        targets: [5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
                        render: function(data, type, row) {
                            if (type === 'display') {
                                return parseFloat(data).toLocaleString('en-US', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                });
                            }
                            return data;
                        }
                    }
                ]
            });
        });

        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("active");
        }

        function toggleDetails(id) {
            $('#details_' + id).toggle();
        }
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?> 