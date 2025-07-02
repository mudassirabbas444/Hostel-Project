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

// Fetch available rooms
$sql = "SELECT room_no, available FROM rooms";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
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
        .form-control:focus {
            border-color: #bda3aa;
            box-shadow: 0 0 0 0.25rem rgba(189, 163, 170, 0.25);
        }
        .profile-picture-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 1rem;
            border: 3px solid #bda3aa;
        }
        .profile-picture-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
                            <h4 class="card-title">Student Registration Form</h4>
                        </div>
                        <div class="card-body">
                            <form action="process_registration.php" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <div class="row g-3">
                                    <!-- Profile Picture Section -->
                                    <div class="col-12 text-center mb-4">
                                        <div class="profile-picture-preview">
                                            <img src="placeholder.jpg" alt="Profile Preview" id="profilePreview">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label required">Profile Picture</label>
                                            <input type="file" class="form-control" name="profilePicture" accept="image/*" onchange="previewImage(this)">
                                        </div>
                                    </div>

                                    <!-- Personal Information -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Name</label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Father Name</label>
                                        <input type="text" class="form-control" name="fatherName" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">CNIC</label>
                                        <input type="text" class="form-control" name="cnic" id="cnic" placeholder="0000000000000" onchange="fetchStudentDetails(this.value)">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Phone</label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Guardian Phone</label>
                                        <input type="tel" class="form-control" name="guardianPhone">
                                    </div>

                                    <!-- Financial Information -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Rent</label>
                                        <input type="number" class="form-control" name="rent" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Security</label>
                                        <input type="number" class="form-control" name="security" required>
                                    </div>

                                    <!-- Address and Institution -->
                                    <div class="col-12">
                                        <label class="form-label required">Permanent Address</label>
                                        <input type="text" class="form-control" name="permanentAddress" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Institution Name</label>
                                        <input type="text" class="form-control" name="institutionName">
                                    </div>

                                    <!-- Dates -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Date of Joining</label>
                                        <input type="date" class="form-control" name="dateOfJoining" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Leaving</label>
                                        <input type="date" class="form-control" name="dateOfLeaving">
                                    </div>

                                    <!-- Room and Status -->
                                    <div class="col-md-6">
                                        <label class="form-label required">Allotted Room</label>
                                        <select class="form-select" name="allottedRoom" required>
                                            <option value="">Select Room</option>
                                            <?php
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    echo "<option value='" . $row['room_no'] . "'>Room " . $row['room_no'] . " (Available: " . $row['available'] . ")</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Sub Meter Reading</label>
                                        <input type="number" class="form-control" name="subMeterReading" step="0.01">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="live">Live</option>
                                            <option value="book">Book</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Verified By</label>
                                        <input type="text" class="form-control" name="verifiedBy" required>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="col-12 text-center mt-4">
                                        <button type="submit" class="btn btn-primary btn-lg px-5">
                                            <i class="fas fa-user-plus me-2"></i>Register Student
                                        </button>
                                    </div>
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

        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Set default date
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('input[name="dateOfJoining"]').valueAsDate = new Date();
        });

        // Function to fetch student details by CNIC
        function fetchStudentDetails(cnic) {
            if (!cnic) return;

            // Create FormData object
            const formData = new FormData();
            formData.append('cnic', cnic);

            // Make AJAX request
            fetch('fetch_student_by_cnic.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Auto-fill the form fields
                    document.querySelector('input[name="name"]').value = data.data.name;
                    document.querySelector('input[name="fatherName"]').value = data.data.father_name;
                    document.querySelector('input[name="phone"]').value = data.data.phone;
                    document.querySelector('input[name="guardianPhone"]').value = data.data.guardian_phone;
                    document.querySelector('input[name="permanentAddress"]').value = data.data.permanent_address;
                    document.querySelector('input[name="institutionName"]').value = data.data.institution_name;
                    
                    // Show success message
                    alert('Student details found and auto-filled!');
                } else {
                    // Show message if no student found
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error fetching student details. Please try again.');
            });
        }
    </script>
</body>
</html>
