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
    <link rel="stylesheet" href="style.css">
    <style>
        /* Provided CSS styles */
        .container .title {
            font-size: 25px;
            font-weight: 500;
            text-align: center;
            margin-top: 20px;
            color: #333;
            position: relative;
        }
        .container .title::before {
            content: '';
            position: absolute;
            bottom: -5px;
            height: 4px;
            width: 50px;
            border-radius: 5px;
            background: linear-gradient(135deg, #bea4ab, #5550f7);
        }
        /* Additional styling for tables */
        .table-container {
            width: 100%;
            overflow: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        input {
            background: linear-gradient(135deg, #bea4ab43, #5650f751);
            color: #000000;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
       
        .save-button {
            display: block;
            margin: 20px auto;
        }
    </style>
</head>
<body>
<div class="sidebar" id="sidebar">
        <h2>
            
            <button class="menu-toggle" onclick="toggleSidebar()">&#9776;</button>
        </h2>
        
            
        <a href="FinancialRecords.php">Financial Records</a>
        <a href="HostelAccountSummary.php">Hostel Account Summary</a>
        <a href="MeterReadings.php">Meter Readings</a>
        <a href="RoomStatus.php">Room Status</a>
        <a href="SRegistration.php">Student Registration</a>
        <a href="StudentReadings.php">Student Readings</a>
        <a href="StudentsData.php">Students Data</a>
        <a href="StudentsInRoom.php">Students In Room</a>
        <a href="Logout.php" class="logout">Logout</a>
            
        

    </div>
    <div class="container">
        <h2 class="title">Room Status</h2>
        <?php if ($message): ?>
            <p><?php echo $message; ?></p>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th>ROOM No</th>
                    <th>SEATS</th>
                    <th>LEAVING</th>
                    <th>BOOKED</th>
                    <th>AVAILABLE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                        <td><?php echo htmlspecialchars($room['seats']); ?></td>
                        <td><?php echo htmlspecialchars($room['leaving']); ?></td>
                        <td><?php echo htmlspecialchars($room['booked']); ?></td>
                        <td><?php echo htmlspecialchars($room['available']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Add Room Form -->
        <h3>Add/Update Room</h3>
        <form action="rooms.php" method="post">
            <label for="roomNo">Room No:</label>
            <input type="text" id="roomNo" name="roomNo" required>
            <label for="seats">Seats:</label>
            <input type="number" id="seats" name="seats" required>
             <button type="submit" name="addRoom">Save Room</button>
        </form>
    </div>
</body>
</html>
