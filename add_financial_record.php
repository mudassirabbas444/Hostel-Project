<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Financial Record</title>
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
        .student-additional-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .student-additional-info p {
            margin-bottom: 0.5rem;
            color: #495057;
        }
        .student-additional-info strong {
            color: #333;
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
                                <i class="fas fa-plus-circle me-2"></i>Add Financial Record
                            </h4>
                        </div>
                        <div class="card-body">
                            <form id="financialRecordForm" class="needs-validation" novalidate>
            <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Transaction Type</label>
                                        <select class="form-control" name="transaction" id="transactionType" required>
                                            <option value="">Select Transaction Type</option>
                                            <option value="Cash">Cash</option>
                                            <option value="Bank">Bank</option>
                                            <option value="Online">Online</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Type</label>
                                        <select class="form-select" name="type" id="expenseType" required>
                                            <option value="">Select Type</option>
                                            <option value="General">General</option>
                                            <option value="Student">Student</option>
                                        </select>
                </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Date</label>
                                        <input type="date" class="form-control" name="date" required>
                </div>
            </div>

                                <!-- Student Details Section -->
                                <div id="studentSection">
            <div class="row mb-3">
                <div class="col-md-6">
                                            <label class="form-label">Student ID</label>
                                            <input type="number" class="form-control" name="student_id" id="studentId">
                </div>
                <div class="col-md-6">
                                            <label class="form-label">Student Name</label>
                                            <input type="text" class="form-control" name="studentName" id="studentName">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                                            <label class="form-label">Room</label>
                                            <input type="text" class="form-control" name="room" id="room">
                </div>
                <div class="col-md-4">
                                            <label class="form-label">Bill Month</label>
                                            <input type="month" class="form-control" name="billmonth">
                                        </div>
                <div class="col-md-4">
                                            <label class="form-label">Rent Month</label>
                                            <input type="month" class="form-control" name="rentmonth">
                </div>
               
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Rent</label>
                                            <input type="number" class="form-control" name="rent" id="rent">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Rent Received</label>
                                            <input type="number" class="form-control" name="rent_rcvd">
                </div>
            </div>

            <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Bill</label>
                                            <input type="number" class="form-control" name="bill" id="bill">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Bill Received</label>
                                            <input type="number" class="form-control" name="bill_rcvd">
                                        </div>
                </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Previous</label>
                                            <input type="number" class="form-control" name="prev" id="prev">
                </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Previous Received</label>
                                            <input type="number" class="form-control" name="prev_rcvd">
                </div>
            </div>

            <div class="row mb-3" id="securityFields" style="display: none;">
                <div class="col-md-6">
                    <label class="form-label">Security</label>
                    <input type="number" class="form-control" name="security" id="security">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Security Received</label>
                    <input type="number" class="form-control" name="security_rcvd" id="security_rcvd">
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Pending</label>
                <input type="number" class="form-control" name="pending" id="pending" readonly>
            </div>
                                </div>

                                <!-- General Transaction Section -->
                                <div id="generalSection" style="display: none;">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Description</label>
                                            <input type="text" class="form-control" name="description" id="generalDescription">
                                        </div>
                                    </div>
                                </div>

                                <!-- Common Fields -->
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Income</label>
                                        <input type="number" class="form-control" name="income" id="income">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Expense</label>
                                        <input type="number" class="form-control" name="expense" id="expense">
                                    </div>

                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Balance</label>
                                        <input type="number" class="form-control" name="balance" id="balance" readonly>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">Save Record</button>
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
                
                const expenseType = $('#expenseType').val();
                
                if (expenseType === 'General') {
                    $('#studentSection').hide();
                    $('#generalSection').show();
                    // Reset student-related fields
                    resetStudentFields();
                } else {
                    $('#studentSection').show();
                    $('#generalSection').hide();
                }
            });

            // Fetch student details and last pending amount when student ID is entered
            $('#studentId').on('change', function() {
                const studentId = $(this).val();
                if (studentId) {
                    fetchStudentDetails(studentId);
                    fetchLastPending(studentId);
                    const rentMonth = $('input[name="rentmonth"]').val();
                    if (rentMonth) {
                        fetchExistingRecords(studentId, rentMonth);
                    }
                }
            });

            // Update bill details when bill month changes
            $('input[name="billmonth"]').on('change', function() {
                const studentId = $('#studentId').val();
                const billMonth = $(this).val();
                if (studentId && billMonth) {
                    fetchBillDetails(studentId, billMonth);
                }
            });

            // Calculate pending and balance
            $('input[name="rent_rcvd"], input[name="bill_rcvd"], input[name="prev_rcvd"], input[name="security_rcvd"], #income, #expense').on('input', function() {
                calculateTotals();
        });

        function fetchStudentDetails(studentId) {
            $.ajax({
                url: 'fetch_student_details.php',
                    type: 'GET',
                    data: { student_id: studentId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                            // Update student information fields
                            $('#studentName').val(response.name);
                            $('#room').val(response.room);
                            $('#rent').val(Math.round(response.rent));
                            
                            // Handle security fields visibility
                            const security = Math.round(parseFloat(response.security)) || 0;
                            const securityRcvd = Math.round(parseFloat(response.security_rcvd)) || 0;
                            
                            if (securityRcvd < security) {
                                $('#security').val(security);
                                $('#security_rcvd').val(securityRcvd);
                                $('#securityFields').show();
                            } else {
                                $('#securityFields').hide();
                                $('#security').val(0);
                                $('#security_rcvd').val(0);
                            }
                            
                            // Store additional student information as data attributes
                            $('#studentName')
                                .data('father-name', response.father_name)
                                .data('phone', response.phone)
                                .data('guardian-phone', response.guardian_phone)
                                .data('security', response.security)
                                .data('security-rcvd', response.security_rcvd)
                                .data('institution', response.institution)
                                .data('address', response.address)
                                .data('joining-date', response.joining_date)
                                .data('status', response.status)
                                .data('agreement', response.agreement);

                            // Add student information to the form
                            let studentInfo = `
                                <div class="row mb-3 student-additional-info">
                                    <div class="col-md-6">
                                        <p><strong>Father's Name:</strong> ${response.father_name}</p>
                                        <p><strong>Phone:</strong> ${response.phone}</p>
                                        <p><strong>Guardian Phone:</strong> ${response.guardian_phone || 'N/A'}</p>
                                        <p><strong>Security:</strong> ${response.security}</p>
                                        <p><strong>Security Received:</strong> ${response.security_rcvd}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Institution:</strong> ${response.institution || 'N/A'}</p>
                                        <p><strong>Address:</strong> ${response.address}</p>
                                        <p><strong>Joining Date:</strong> ${response.joining_date}</p>
                                        <p><strong>Status:</strong> ${response.status}</p>
                                        <p><strong>Agreement:</strong> ${response.agreement || 'N/A'}</p>
                                    </div>
                                </div>`;

                            // Remove any existing additional info and add new info
                            $('.student-additional-info').remove();
                            $('#studentSection').prepend(studentInfo);

                            calculateTotals();
                    } else {
                            alert('Error: ' + response.error);
                            resetStudentFields();
                    }
                },
                error: function() {
                    alert('Error fetching student details');
                        resetStudentFields();
                    }
                });
            }

            function fetchLastPending(studentId) {
                $.get('fetch_last_pending.php', { student_id: studentId }, function(response) {
                    if (response.success) {
                        // Set the fetched pending amount as previous
                        $('#prev').val(Math.round(response.pending));
                        calculateTotals();
                }
            });
        }

        function fetchBillDetails(studentId, billMonth) {
            $.ajax({
                url: 'fetch_bill_details.php',
                    type: 'GET',
                data: { 
                        student_id: studentId,
                        bill_month: billMonth
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                            $('#bill').val(Math.round(response.total_bill));
                            calculateTotals();
                        } else {
                            alert('Error: ' + response.error);
                    }
                },
                error: function() {
                    alert('Error fetching bill details');
                }
            });
        }

            function calculateTotals() {
                const transactionType = $('#transactionType').val();
                const expenseType = $('#expenseType').val();

                if (expenseType === 'General') {
                    // For general transactions
                    const income = Math.round(parseFloat($('#income').val()) || 0);
                    const expense = Math.round(parseFloat($('#expense').val()) || 0);
                    $('#balance').val(Math.round(income - expense));
                    $('#pending').val(0);
                } else {
                    // For student transactions
                    const rent = Math.round(parseFloat($('#rent').val()) || 0);
                    const rentRcvd = Math.round(parseFloat($('input[name="rent_rcvd"]').val()) || 0);
                    const bill = Math.round(parseFloat($('#bill').val()) || 0);
                    const billRcvd = Math.round(parseFloat($('input[name="bill_rcvd"]').val()) || 0);
                    const prev = Math.round(parseFloat($('#prev').val()) || 0);
                    const prevRcvd = Math.round(parseFloat($('input[name="prev_rcvd"]').val()) || 0);
                    const security = Math.round(parseFloat($('#security').val()) || 0);
                    const securityRcvd = Math.round(parseFloat($('#security_rcvd').val()) || 0);

                    // Calculate total received
                    const totalReceived = rentRcvd + billRcvd + prevRcvd + securityRcvd;
                    
                    // Calculate total amount
                    const total = rent + bill + prev + security;
                    
                    // Set income as total received
                    $('#income').val(Math.round(totalReceived));
                    
                    // For student transactions, always set expense to 0
                    $('#expense').val(0);
                    
                    // Calculate pending as total minus total received
                    const pending = total - totalReceived;
                    $('#pending').val(Math.round(pending));
                    
                    // For student transactions, balance is just the income since expense is 0
                    $('#balance').val(Math.round(totalReceived));
                }
            }

            function resetStudentFields() {
                $('#studentId').val('');
                $('#studentName').val('');
                $('#room').val('');
                $('#rent').val(0);
                $('#bill').val(0);
                $('#prev').val(0);
                $('#security').val(0);
                $('#security_rcvd').val(0);
                $('input[name="rent_rcvd"]').val(0);
                $('input[name="bill_rcvd"]').val(0);
                $('input[name="prev_rcvd"]').val(0);
                $('input[name="rentmonth"]').val('');
                $('input[name="billmonth"]').val('');
                $('.student-additional-info').remove();
                calculateTotals();
            }

            // Form submission
            $('#financialRecordForm').on('submit', function(e) {
                e.preventDefault();
                
                // Debug: Log form data
                const formData = new FormData(this);
                console.log('Form Data:');
                for (let pair of formData.entries()) {
                    console.log(pair[0] + ': ' + pair[1]);
                }
                
                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');
                
                // Clear any existing error messages
                $('.alert').remove();
            
            $.ajax({
                url: 'save_expense.php',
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
                        let errorMessage = 'An error occurred while saving the record.';
                        
                    try {
                        const response = JSON.parse(xhr.responseText);
                            if (response.error) {
                                errorMessage = response.error;
                            }
                            // Log debug information if available
                            if (response.debug) {
                                console.error('Debug Information:', response.debug);
                            }
                            if (response.post_data) {
                                console.log('Submitted Data:', response.post_data);
                            }
                    } catch (e) {
                            console.error('Error parsing response:', xhr.responseText);
                        }
                        
                        showError(errorMessage);
                    },
                    complete: function() {
                        // Re-enable submit button
                        submitBtn.prop('disabled', false).text('Save Record');
                    }
                });
            });

            // Function to show error message
            function showError(message) {
                // Create error alert
                const errorAlert = $('<div class="alert alert-danger alert-dismissible fade show" role="alert">')
                    .text(message)
                    .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
                
                // Add error alert at the top of the form
                $('.card-body').prepend(errorAlert);
                
                // Scroll to error message
                $('html, body').animate({
                    scrollTop: errorAlert.offset().top - 100
                }, 500);
            }

            // Add this function after fetchStudentDetails
            function fetchExistingRecords(studentId, rentMonth) {
                if (!studentId || !rentMonth) return;

                $.ajax({
                    url: 'fetch_existing_records.php',
                    type: 'GET',
                    data: { 
                        student_id: studentId,
                        rent_month: rentMonth
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success && response.records) {
                            // Get original values
                            const originalRent = Math.round(parseFloat($('#rent').val()) || 0);
                            const originalBill = Math.round(parseFloat($('#bill').val()) || 0);
                            const originalPrev = Math.round(parseFloat($('#prev').val()) || 0);

                            // Sum up all received amounts for the month
                            let totalRentRcvd = 0;
                            let totalBillRcvd = 0;
                            let totalPrevRcvd = 0;

                            response.records.forEach(record => {
                                totalRentRcvd += Math.round(parseFloat(record.rent_rcvd) || 0);
                                totalBillRcvd += Math.round(parseFloat(record.bill_rcvd) || 0);
                                totalPrevRcvd += Math.round(parseFloat(record.prev_rcvd) || 0);
                            });

                            // Update form fields with remaining amounts
                            $('#rent').val(Math.max(0, originalRent - totalRentRcvd));
                            $('#bill').val(Math.max(0, originalBill - totalBillRcvd));
                            $('#prev').val(Math.max(0, originalPrev - totalPrevRcvd));

                            // Show summary of received amounts
                            const summaryHtml = `
                                <div class="alert alert-info">
                                    <h6>Existing Payments This Month:</h6>
                                    <p class="mb-1">Total Rent Received: Rs. ${Math.round(totalRentRcvd)}</p>
                                    <p class="mb-1">Total Bill Received: Rs. ${Math.round(totalBillRcvd)}</p>
                                    <p class="mb-1">Total Previous Received: Rs. ${Math.round(totalPrevRcvd)}</p>
                                </div>
                            `;
                            $('.student-additional-info').after(summaryHtml);
                        }
                        calculateTotals();
                    },
                    error: function() {
                        alert('Error fetching existing records');
                    }
                });
            }

            // Update the event handlers
            $('input[name="rentmonth"]').on('change', function() {
                const studentId = $('#studentId').val();
                const rentMonth = $(this).val();
                if (studentId && rentMonth) {
                    fetchExistingRecords(studentId, rentMonth);
                }
            });
        });
    </script>
</body>
</html> 