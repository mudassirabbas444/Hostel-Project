<?php
require_once('db_connection.php');

// Get record ID from URL
$id = $_GET['id'] ?? 0;

// Fetch record details
$sql = "SELECT * FROM financialrecords WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();

if (!$record) {
    header('Location: FinancialRecords.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Financial Record</title>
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

        /* Form styles */
        .form-label.required::after {
            content: " *";
            color: red;
        }
        .form-control:focus, .form-select:focus {
            border-color: #bda3aa;
            box-shadow: 0 0 0 0.25rem rgba(189, 163, 170, 0.25);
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
        .btn-secondary {
            background: #6c757d;
            border: none;
            transition: all 0.3s ease-in-out;
        }
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        .readonly-field {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
        .readonly-field:focus {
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
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">
                                <i class="fas fa-edit me-2"></i>Edit Financial Record
                            </h4>
                        </div>
                        <div class="card-body">
                            <form id="financialRecordForm" class="needs-validation" novalidate>
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($record['id']); ?>">
                                
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Transaction Type</label>
                                        <select class="form-control" name="transaction" id="transactionType" required>
                                            <option value="">Select Transaction Type</option>
                                            <option value="Cash" <?php echo $record['transaction'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                            <option value="Bank" <?php echo $record['transaction'] === 'Bank' ? 'selected' : ''; ?>>Bank</option>
                                            <option value="Online" <?php echo $record['transaction'] === 'Online' ? 'selected' : ''; ?>>Online</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Type</label>
                                        <select class="form-select" name="type" id="expenseType" required>
                                            <option value="">Select Type</option>
                                            <option value="General" <?php echo $record['type'] === 'General' ? 'selected' : ''; ?>>General</option>
                                            <option value="Student" <?php echo $record['type'] === 'Student' ? 'selected' : ''; ?>>Student</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Date</label>
                                        <input type="date" class="form-control" name="date" required value="<?php echo htmlspecialchars($record['date']); ?>">
                                    </div>
                                </div>

                                <!-- Student Details Section -->
                                <div id="studentSection" <?php echo $record['type'] !== 'Student' ? 'style="display: none;"' : ''; ?>>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Student ID</label>
                                            <input type="number" class="form-control" name="student_id" id="studentId" value="<?php echo htmlspecialchars($record['student_id']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Student Name</label>
                                            <input type="text" class="form-control" name="studentName" id="studentName" value="<?php echo htmlspecialchars($record['name']); ?>">
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Room</label>
                                            <input type="text" class="form-control" name="room" id="room" value="<?php echo htmlspecialchars($record['room']); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Rent Month</label>
                                            <input type="month" class="form-control" name="rentmonth" value="<?php echo date('Y-m', strtotime($record['rentmonth'])); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Bill Month</label>
                                            <input type="month" class="form-control" name="billmonth" value="<?php echo date('Y-m', strtotime($record['billmonth'])); ?>">
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Rent</label>
                                            <input type="number" class="form-control" name="rent" id="rent" step="0.01" value="<?php echo htmlspecialchars($record['rent']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Rent Received</label>
                                            <input type="number" class="form-control" name="rent_rcvd" step="0.01" value="<?php echo htmlspecialchars($record['rent_rcvd']); ?>">
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Bill</label>
                                            <input type="number" class="form-control" name="bill" id="bill" step="0.01" value="<?php echo htmlspecialchars($record['bill']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Bill Received</label>
                                            <input type="number" class="form-control" name="bill_rcvd" step="0.01" value="<?php echo htmlspecialchars($record['bill_rcvd']); ?>">
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Previous</label>
                                            <input type="number" class="form-control" name="prev" id="prev" step="0.01" value="<?php echo htmlspecialchars($record['prev']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Previous Received</label>
                                            <input type="number" class="form-control" name="prev_rcvd" step="0.01" value="<?php echo htmlspecialchars($record['prev_rcvd']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- General Transaction Section -->
                                <div id="generalSection" <?php echo $record['type'] === 'Student' ? 'style="display: none;"' : ''; ?>>
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Description</label>
                                            <input type="text" class="form-control" name="description" id="generalDescription" value="<?php echo htmlspecialchars($record['description']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- Common Fields -->
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Income</label>
                                        <input type="number" class="form-control" name="income" id="income" step="0.01" value="<?php echo htmlspecialchars($record['income']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Expense</label>
                                        <input type="number" class="form-control" name="expense" id="expense" step="0.01" value="<?php echo htmlspecialchars($record['expense']); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Pending</label>
                                        <input type="number" class="form-control" name="pending" id="pending" step="0.01" readonly value="<?php echo htmlspecialchars($record['pending']); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Balance</label>
                                        <input type="number" class="form-control" name="balance" id="balance" step="0.01" readonly value="<?php echo htmlspecialchars($record['balance']); ?>">
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">Update Record</button>
                                    <a href="FinancialRecords.php" class="btn btn-secondary">Cancel</a>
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

        $(document).ready(function() {
            // Handle transaction type change
            $('#expenseType').on('change', function() {
                const expenseType = $(this).val();
                
                if (expenseType === 'General') {
                    $('#studentSection').hide();
                    $('#generalSection').show();
                    resetStudentFields();
                } else {
                    $('#studentSection').show();
                    $('#generalSection').hide();
                }
            });

            // Calculate pending and balance
            $('input[name="rent_rcvd"], input[name="bill_rcvd"], input[name="prev_rcvd"], #income, #expense').on('input', function() {
                calculateTotals();
            });

            function calculateTotals() {
                const expenseType = $('#expenseType').val();

                if (expenseType === 'General') {
                    // For general transactions
                    const income = parseFloat($('#income').val()) || 0;
                    const expense = parseFloat($('#expense').val()) || 0;
                    $('#balance').val(income - expense);
                    $('#pending').val(0);
                } else {
                    // For student transactions
                    const rent = parseFloat($('#rent').val()) || 0;
                    const rentRcvd = parseFloat($('input[name="rent_rcvd"]').val()) || 0;
                    const bill = parseFloat($('#bill').val()) || 0;
                    const billRcvd = parseFloat($('input[name="bill_rcvd"]').val()) || 0;
                    const prev = parseFloat($('#prev').val()) || 0;
                    const prevRcvd = parseFloat($('input[name="prev_rcvd"]').val()) || 0;

                    // Calculate total received
                    const totalReceived = rentRcvd + billRcvd + prevRcvd;
                    
                    // Calculate total amount
                    const total = rent + bill + prev;
                    
                    // Set income as total received
                    $('#income').val(totalReceived);
                    
                    // Calculate pending as total minus total received
                    const pending = total - totalReceived;
                    $('#pending').val(pending);
                    
                    // Set balance to 0 for student transactions
                    $('#balance').val(0);
                }
            }

            function resetStudentFields() {
                $('#studentId').val('');
                $('#studentName').val('');
                $('#room').val('');
                $('#rent').val(0);
                $('#bill').val(0);
                $('#prev').val(0);
                $('input[name="rent_rcvd"]').val(0);
                $('input[name="bill_rcvd"]').val(0);
                $('input[name="prev_rcvd"]').val(0);
                $('input[name="rentmonth"]').val('');
                $('input[name="billmonth"]').val('');
                calculateTotals();
            }

            // Form submission
            $('#financialRecordForm').on('submit', function(e) {
                e.preventDefault();
                
                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Updating...');
                
                // Clear any existing error messages
                $('.alert').remove();
                
                const formData = new FormData(this);
                
                $.ajax({
                    url: 'update_financial_record.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            // Show success message
                            const successAlert = $('<div class="alert alert-success alert-dismissible fade show" role="alert">')
                                .text(response.message)
                                .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
                            
                            $('.card-body').prepend(successAlert);
                            
                            // Redirect after 2 seconds
                            setTimeout(function() {
                                window.location.href = 'FinancialRecords.php';
                            }, 2000);
                        } else {
                            showError(response.error);
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'An error occurred while updating the record.';
                        
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.error) {
                                errorMessage = response.error;
                            }
                            if (response.debug) {
                                console.error('Debug Information:', response.debug);
                            }
                        } catch (e) {
                            console.error('Error parsing response:', xhr.responseText);
                        }
                        
                        showError(errorMessage);
                    },
                    complete: function() {
                        // Re-enable submit button
                        submitBtn.prop('disabled', false).text('Update Record');
                    }
                });
            });

            // Function to show error message
            function showError(message) {
                const errorAlert = $('<div class="alert alert-danger alert-dismissible fade show" role="alert">')
                    .text(message)
                    .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
                
                $('.card-body').prepend(errorAlert);
                
                $('html, body').animate({
                    scrollTop: errorAlert.offset().top - 100
                }, 500);
            }
        });
    </script>
</body>
</html> 