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

// Fetch student details
$sql = "SELECT * FROM students WHERE id = $student_id";
$result = $conn->query($sql);

if ($result->num_rows === 0) {
    die("Student not found");
}

$student = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .voucher-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .voucher-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }
        .voucher-title {
            font-size: 24px;
            font-weight: bold;
            color: #000;
            margin-bottom: 10px;
        }
        .voucher-subtitle {
            color: #000;
            font-size: 16px;
        }
        .voucher-body {
            margin-bottom: 30px;
        }
        .voucher-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .voucher-label {
            font-weight: bold;
            color: #000;
        }
        .voucher-value {
            color: #000;
        }
        .voucher-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
        .signature-line {
            width: 200px;
            border-top: 1px solid #000;
            margin: 50px auto 10px;
        }
        .signature-text {
            text-align: center;
            color: #000;
        }
        .btn-export {
            margin: 20px auto;
            display: block;
        }
        @media print {
            .btn-export {
                display: none;
            }
            .voucher-container {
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
        <div class="voucher-container" id="voucherContent">
            <div class="voucher-header">
                <div class="voucher-title">Registration Voucher</div>
                <div class="voucher-subtitle">Student Hostel Registration</div>
            </div>
            
            <div class="voucher-body">
                <div class="voucher-row">
                    <span class="voucher-label">Registration No:</span>
                    <span class="voucher-value"><?php echo str_pad($student['id'], 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Date of Joining:</span>
                    <span class="voucher-value"><?php echo date('d/m/Y', strtotime($student['date_of_joining'])); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Student Name:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['name']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Father Name:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['father_name']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">CNIC:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['cnic']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Phone:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['phone']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Room No:</span>
                    <span class="voucher-value"><?php echo htmlspecialchars($student['allotted_room']); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Rent:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($student['rent'], 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Security:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($student['security'], 2); ?></span>
                </div>
                <div class="voucher-row">
                    <span class="voucher-label">Total Amount:</span>
                    <span class="voucher-value">Rs. <?php echo number_format($student['rent'] + $student['security'], 2); ?></span>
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
                margin: 10,
                filename: 'registration_voucher_<?php echo $student['id']; ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html> 