<?php
// Database connection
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

if (isset($_GET['id'])) {
    $student_id = intval($_GET['id']);
    
    // Prepare SQL statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $student = $result->fetch_assoc();
        ?>
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <?php if (!empty($student['profile_picture'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($student['profile_picture']); ?>" 
                             alt="Student Photo" 
                             class="student-image-lg shadow-sm">
                    <?php else: ?>
                        <img src="uploads/default-profile.png" 
                             alt="Default Profile" 
                             class="student-image-lg shadow-sm">
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Registration Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['id']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="badge <?php echo $student['status'] === 'live' ? 'status-live' : 'status-leaved'; ?>">
                            <?php echo ucfirst(htmlspecialchars($student['status'])); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Name</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['name']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Father Name</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['father_name']); ?></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">CNIC</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['cnic']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Contact Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['phone']); ?></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Guardian Phone</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['guardian_phone']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Room Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['allotted_room']); ?></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Institution</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['institution_name']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Sub Meter Reading</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['sub_meter_reading']); ?></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Joining Date</div>
                    <div class="detail-value">
                        <?php echo date('d-m-Y', strtotime($student['date_of_joining'])); ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Leaving Date</div>
                    <div class="detail-value">
                        <?php 
                            $leaving_date = $student['date_of_leaving'];
                            if ($leaving_date && $leaving_date !== '0000-00-00' && $leaving_date !== '01-01-0001') {
                                echo date('d-m-Y', strtotime($leaving_date));
                            } else {
                                echo 'N/A';
                            }
                        ?>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Rent</div>
                    <div class="detail-value">Rs. <?php echo number_format($student['rent'], 2); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Security</div>
                    <div class="detail-value">Rs. <?php echo number_format($student['security'], 2); ?></div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="detail-label">Permanent Address</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($student['permanent_address'])); ?></div>
                </div>
            </div>

            <?php if (!empty($student['agreement'])): ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="detail-label">Agreement</div>
                    <div class="detail-value">
                        <a href="<?php echo htmlspecialchars($student['agreement']); ?>" target="_blank" class="btn btn-sm btn-primary">
                            <i class="fas fa-file-contract"></i> View Agreement
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="detail-label">Verified By</div>
                    <div class="detail-value"><?php echo htmlspecialchars($student['verified_by']); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="detail-label">Security Received</div>
                    <div class="detail-value"><?php echo $student['security_rcvd'] ? 'Yes' : 'No'; ?></div>
                </div>
            </div>
        </div>
        <?php
    } else {
        echo '<div class="alert alert-danger">Student not found.</div>';
    }
    
    $stmt->close();
} else {
    echo '<div class="alert alert-danger">Invalid request.</div>';
}

$conn->close();
?> 