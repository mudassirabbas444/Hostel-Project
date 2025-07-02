<?php
// Connect to the database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "zumar";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get student ID from URL
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($student_id <= 0) {
    die("Invalid student ID");
}

// Get selected bill month from URL or default to current month
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Fetch student details
$sql = "SELECT * FROM students WHERE id = $student_id";
$result = $conn->query($sql);

if ($result->num_rows === 0) {
    die("Student not found");
}

$student = $result->fetch_assoc();

// Get financial records for the selected month
$sql = "SELECT 
        SUM(COALESCE(rent_rcvd, 0)) as total_rent_rcvd,
        SUM(COALESCE(bill_rcvd, 0)) as total_bill_rcvd,
        SUM(COALESCE(prev_rcvd, 0)) as total_prev_rcvd,
        SUM(COALESCE(rent, 0)) as total_rent,
        SUM(COALESCE(bill, 0)) as total_bill,
        SUM(COALESCE(prev, 0)) as total_prev,
        SUM(COALESCE(pending, 0)) as total_pending
    FROM financialrecords 
    WHERE student_id = ? 
    AND type = 'Student' 
    AND DATE_FORMAT(billmonth, '%Y-%m') = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $student_id, $selectedMonth);
$stmt->execute();
$result = $stmt->get_result();
$currentRecord = $result->fetch_assoc();

// Get previous month's record for pending amount
$prevMonth = date('Y-m', strtotime($selectedMonth . '-01 -1 month'));
$sql = "SELECT 
        SUM(COALESCE(pending, 0)) as total_pending,
        SUM(COALESCE(prev_rcvd, 0)) as total_prev_rcvd
    FROM financialrecords 
    WHERE student_id = ? 
    AND type = 'Student' 
    AND DATE_FORMAT(billmonth, '%Y-%m') <= ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $student_id, $prevMonth);
$stmt->execute();
$result = $stmt->get_result();
$lastRecord = $result->fetch_assoc();

// Generate all months for the current year
$currentYear = date('Y');
$availableMonths = [];
for ($month = 1; $month <= 12; $month++) {
    $availableMonths[] = sprintf('%s-%02d', $currentYear, $month);
}

// If selected month is not in available months, set it to current month
if (!in_array($selectedMonth, $availableMonths)) {
    $selectedMonth = date('Y-m');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
        }
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 0;
            width: 70%;
            height: 70%;
        }
        .voucher-container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            padding: 15px 20px;
            border: 1px solid #ddd;
            background: #fff;
            box-shadow: none;
            border-radius: 0;
        }
        .voucher-header {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }
        .voucher-title {
            font-size: 16px;
            font-weight: bold;
            color: #000;
            margin-bottom: 2px;
        }
        .voucher-subtitle {
            color: #000;
            font-size: 12px;
        }
        .voucher-body {
            margin-bottom: 10px;
        }
        .voucher-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            padding: 3px 0;
            border-bottom: 1px solid #eee;
            font-size: 12px;
            line-height: 1.2;
        }
        .voucher-label {
            font-weight: bold;
            color: #000;
            flex: 1;
        }
        .voucher-value {
            color: #000;
            text-align: right;
            padding-left: 10px;
        }
        .voucher-footer {
            text-align: center;
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px solid #ddd;
        }
        .signature-line {
            width: 100px;
            border-top: 1px solid #000;
            margin: 15px auto 2px;
        }
        .signature-text {
            text-align: center;
            color: #000;
            font-size: 11px;
        }
        .btn-export {
            margin: 20px auto;
            display: block;
        }
        .month-selector {
            margin: 10px auto;
            text-align: center;
        }
        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            html, body {
                width: 210mm;
                height: 297mm;
                margin: 0;
                padding: 0;
            }
            .btn-export, .month-selector, .mb-3 {
                display: none;
            }
            .container {
                margin: 0;
                padding: 0;
                width: 70%;
            }
            .voucher-container {
                margin: 0 auto;
                padding: 10px 15px;
                border: none;
                box-shadow: none;
           
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="mb-3">
            <a href="StudentsData.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Students Data
            </a>
        </div>

        <div class="month-selector">
            <form method="GET" class="d-inline">
                <input type="hidden" name="id" value="<?php echo $student_id; ?>">
                <label for="month" class="me-2">Select Month:</label>
                <select name="month" id="month" class="form-select d-inline-block w-auto" onchange="this.form.submit()">
                    <?php foreach ($availableMonths as $month): ?>
                        <option value="<?php echo $month; ?>" <?php echo $month === $selectedMonth ? 'selected' : ''; ?>>
                            <?php echo date('F Y', strtotime($month . '-01')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="voucher-container" id="voucherContent">
            <div class="voucher-header">
                <div class="voucher-title">Fee Voucher</div>
                <div class="voucher-subtitle">Student Hostel Fee Details</div>
            </div>
            
            <div class="voucher-body">
                <div class="voucher-row">
                    <span class="voucher-label">Registration No:</span>
                    <span class="voucher-value"><?php echo str_pad($student['id'], 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Student Name:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['name']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Room No:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['allotted_room']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Month:</span>
                    <span class="voucher-value"><?php echo date('F Y', strtotime($selectedMonth . '-01')); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Monthly Rent:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($student['rent'], 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Rent Received:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($currentRecord ? $currentRecord['total_rent_rcvd'] : 0, 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Bill Amount:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($currentRecord ? $currentRecord['total_bill'] : 0, 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Bill Received:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($currentRecord ? $currentRecord['total_bill_rcvd'] : 0, 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Previous Balance:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($lastRecord ? $lastRecord['total_pending'] : 0, 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Previous Received:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($currentRecord ? $currentRecord['total_prev_rcvd'] : 0, 2); ?></span>
                </div>
                <?php if ($student['security'] > 0): ?>
                    <div class="voucher-row">
                        <span class="voucher-label">Security Amount:</span>
                        <span class="voucher-value">Rs. <?php echo number_format($student['security'], 2); ?></span>
                    </div>
                    <div class="voucher-row">
                        <span class="voucher-label">Security Received:</span>
                        <span class="voucher-value"><?php echo $student['security_rcvd'] ? 'Yes' : 'No'; ?></span>
                    </div>
                <?php endif; ?>
                <div class="voucher-row">
                    <span class="voucher-label">Total Amount:</span>
                    <span class="voucher-value">Rs. <?php echo number_format(
                        ($currentRecord ? $currentRecord['total_rent'] : 0) + 
                        ($currentRecord ? $currentRecord['total_bill'] : 0) + 
                        ($lastRecord ? $lastRecord['total_pending'] : 0), 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Total Received:</span>
                    <span class="voucher-value">Rs. <?php echo number_format(
                        ($currentRecord ? $currentRecord['total_rent_rcvd'] : 0) + 
                        ($currentRecord ? $currentRecord['total_bill_rcvd'] : 0) + 
                        ($currentRecord ? $currentRecord['total_prev_rcvd'] : 0), 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Pending Amount:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($currentRecord ? $currentRecord['total_pending'] : 0, 2); ?></span>
                </div>
            </div>

            <div class="voucher-footer">
                <div class="signature-line"></div>
                <div class="signature-text">Verified By: <?php echo htmlspecialchars($student['verified_by']); ?></div>
            </div>
        </div>

        <button onclick="exportToPDF()" class="btn btn-primary btn-export">
            <i class="fas fa-file-pdf me-2"></i>Export as PDF
        </button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function exportToPDF() {
            const element = document.getElementById('voucherContent');
            const opt = {
                margin: 0,
                filename: 'fee_voucher_<?php echo $student['id']; ?>_<?php echo $selectedMonth; ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    letterRendering: true,
                    windowHeight: 1000
                },
                jsPDF: { 
                    unit: 'mm', 
                    format: 'a4', 
                    orientation: 'portrait',
                    compress: true,
                    precision: 2,
                    putOnlyUsedFonts: true
                },
                pagebreak: { mode: 'avoid-all' }
            };

            // Add loading indicator
            const button = document.querySelector('.btn-export');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating PDF...';
            button.disabled = true;

            html2pdf().set(opt).from(element).save().then(() => {
                // Restore button state
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }

        // Center the voucher vertically on load
        window.onload = function() {
            const container = document.querySelector('.container');
            const voucher = document.querySelector('.voucher-container');
            const availableHeight = container.clientHeight;
            const voucherHeight = voucher.clientHeight;
            const topMargin = Math.max(0, (availableHeight - voucherHeight) / 3);
            voucher.style.marginTop = topMargin + 'px';
        };
    </script>
</body>
</html> 