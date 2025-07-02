-- Drop the database if it exists
DROP DATABASE IF EXISTS `zumar`;

-- Create the database
CREATE DATABASE `zumar` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- Use the database
USE `zumar`;


CREATE TABLE `financialrecords` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `room` varchar(10) DEFAULT NULL,
  `transaction` varchar(255) NOT NULL,
  `type` text NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `rent_rcvd` decimal(10,2) DEFAULT NULL,
  `rent` int(11) NOT NULL,
  `income` decimal(10,2) DEFAULT 0.00,
  `expense` decimal(10,2) DEFAULT 0.00,
  `bill` int(11) NOT NULL,
  `bill_rcvd` decimal(10,2) DEFAULT 0.00,
  `prev` decimal(10,2) DEFAULT 0.00,
  `prev_rcvd` decimal(10,2) DEFAULT 0.00,
  `security_rcvd` int(11) NOT NULL,
  `pending` decimal(10,2) DEFAULT 0.00,
  `balance` decimal(10,2) DEFAULT NULL,
  `rentmonth` date NOT NULL,
  `billmonth` date NOT NULL,
  `description` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `meter_readings`
--

CREATE TABLE `meter_readings` (
  `id` int(11) NOT NULL,
  `room_no` varchar(10) DEFAULT NULL,
  `present_reading_date` date NOT NULL DEFAULT current_timestamp(),
  `previous_reading_date` date DEFAULT NULL,
  `previous_reading` decimal(10,2) DEFAULT NULL,
  `present_reading` decimal(10,2) DEFAULT NULL,
  `unit_consumed` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `room_no` varchar(10) NOT NULL,
  `seats` int(11) NOT NULL,
  `leaving` int(11) DEFAULT NULL,
  `booked` int(11) DEFAULT 0,
  `available` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `room_changes`
--

CREATE TABLE `room_changes` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `previous_room` varchar(100) NOT NULL,
  `new_room` varchar(100) NOT NULL,
  `change_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `father_name` varchar(100) NOT NULL,
  `cnic` varchar(15) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `guardian_phone` varchar(15) DEFAULT NULL,
  `rent` decimal(10,2) NOT NULL,
  `security` int(11) NOT NULL,
  `permanent_address` text NOT NULL,
  `institution_name` varchar(255) DEFAULT NULL,
  `date_of_joining` date NOT NULL,
  `date_of_leaving` date DEFAULT NULL,
  `allotted_room` varchar(10) NOT NULL,
  `sub_meter_reading` decimal(10,2) DEFAULT NULL,
  `verified_by` varchar(100) NOT NULL,
  `status` varchar(30) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `agreement` decimal(10,2) DEFAULT NULL,
  `leaving` date DEFAULT NULL,
  `security_rcvd` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `name`, `father_name`, `cnic`, `phone`, `guardian_phone`, `rent`, `security`, `permanent_address`, `institution_name`, `date_of_joining`, `date_of_leaving`, `allotted_room`, `sub_meter_reading`, `verified_by`, `status`, `profile_picture`, `agreement`, `leaving`, `security_rcvd`) VALUES
(23, 'ali', 'raza', '36102-8285677-3', '03136012879', '', 6000.00, 2000, 'multan', '', '2025-03-21', '2025-03-20', '06', 15000.00, 'ahsan', 'leaved', '', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `student_leaving_records`
--

CREATE TABLE `student_leaving_records` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `date_of_leaving` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `student_readings`
--

CREATE TABLE `student_readings` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `room` varchar(100) NOT NULL,
  `previous_reading` decimal(10,2) NOT NULL,
  `recent_reading` decimal(10,2) NOT NULL,
  `reading_date` date NOT NULL DEFAULT current_timestamp(),
  `total_units` decimal(10,2) NOT NULL,
  `unit_price` decimal(10,2) DEFAULT 30.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `role`, `created_at`, `last_login`, `status`) VALUES
(1, 'zumar', 'zumar', 'admin@gmail.com', 'admin', '2025-03-16 11:38:48', '2025-03-16 11:45:06', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `financialrecords`
--
ALTER TABLE `financialrecords`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `meter_readings`
--
ALTER TABLE `meter_readings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_no` (`room_no`);

--
-- Indexes for table `room_changes`
--
ALTER TABLE `room_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_leaving_records`
--
ALTER TABLE `student_leaving_records`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_readings`
--
ALTER TABLE `student_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `financialrecords`
--
ALTER TABLE `financialrecords`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `meter_readings`
--
ALTER TABLE `meter_readings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `room_changes`
--
ALTER TABLE `room_changes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `student_leaving_records`
--
ALTER TABLE `student_leaving_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `student_readings`
--
ALTER TABLE `student_readings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `room_changes`
--
ALTER TABLE `room_changes`
  ADD CONSTRAINT `room_changes_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `student_readings`
--
ALTER TABLE `student_readings`
  ADD CONSTRAINT `student_readings_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);
COMMIT;
