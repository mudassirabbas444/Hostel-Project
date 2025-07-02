<?php
header('Content-Type: application/json');
include('db_connection.php');

// DataTables server-side parameters
$draw = $_POST['draw'];
$start = $_POST['start'];
$length = $_POST['length'];
$search = $_POST['search']['value'];
$order = $_POST['order'][0];
$columns = $_POST['columns'];

// Get date range parameters
$startDate = isset($_POST['startDate']) ? $_POST['startDate'] : null;
$endDate = isset($_POST['endDate']) ? $_POST['endDate'] : null;

// Base query
$query = "SELECT * FROM financialrecords";
$countQuery = "SELECT COUNT(*) as total FROM financialrecords";

// Build WHERE clause
$whereConditions = array();
$params = array();
$types = "";

// Date range filter
if ($startDate && $endDate) {
    $whereConditions[] = "date BETWEEN ? AND ?";
    $params[] = $startDate;
    $params[] = $endDate;
    $types .= "ss";
}

// Search condition
if (!empty($search)) {
    $whereConditions[] = "(name LIKE ? OR room LIKE ? OR date LIKE ? OR rentmonth LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

// Combine WHERE conditions
if (!empty($whereConditions)) {
    $whereClause = " WHERE " . implode(" AND ", $whereConditions);
    $query .= $whereClause;
    $countQuery .= $whereClause;
}

// Prepare and execute count query
$stmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalRecords = $stmt->get_result()->fetch_assoc()['total'];

// Ordering
$orderColumn = $columns[$order['column']]['data'];
$orderDir = $order['dir'];
$query .= " ORDER BY $orderColumn $orderDir";

// Pagination
$query .= " LIMIT ?, ?";
$params[] = $start;
$params[] = $length;
$types .= "ii";

// Prepare and execute main query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$records = array();

while ($row = $result->fetch_assoc()) {
    // Format dates
    $row['date'] = date('Y-m-d', strtotime($row['date']));
    $row['rentmonth'] = date('Y-m', strtotime($row['rentmonth']));
    
    // Format numbers
    $row['rent'] = number_format($row['rent'], 2);
    $row['rent_rcvd'] = number_format($row['rent_rcvd'], 2);
    $row['bill'] = number_format($row['bill'], 2);
    $row['bill_rcvd'] = number_format($row['bill_rcvd'], 2);
    $row['prev'] = number_format($row['prev'], 2);
    $row['prev_rcvd'] = number_format($row['prev_rcvd'], 2);
    $row['income'] = number_format($row['income'], 2);
    $row['pending'] = number_format($row['pending'], 2);
    
    $records[] = $row;
}

// Prepare response
$response = array(
    "draw" => intval($draw),
    "recordsTotal" => intval($totalRecords),
    "recordsFiltered" => intval($totalRecords),
    "data" => $records
);

echo json_encode($response);
$conn->close();
?>
