<?php
include('db_connection.php');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $query = "SELECT * FROM financialrecords WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($record = $result->fetch_assoc()) {
        ?>
        <form id="editFinancialRecordForm">
            <input type="hidden" name="id" value="<?php echo $record['id']; ?>">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Student Name</label>
                    <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($record['name']); ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Room</label>
                    <input type="text" class="form-control" name="room" value="<?php echo htmlspecialchars($record['room']); ?>" readonly>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Rent</label>
                    <input type="number" class="form-control" name="rent" value="<?php echo $record['rent']; ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Rent Received</label>
                    <input type="number" class="form-control" name="rent_rcvd" value="<?php echo $record['rent_rcvd']; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Bill</label>
                    <input type="number" class="form-control" name="bill" value="<?php echo $record['bill']; ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bill Received</label>
                    <input type="number" class="form-control" name="bill_rcvd" value="<?php echo $record['bill_rcvd']; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Previous</label>
                    <input type="number" class="form-control" name="prev" value="<?php echo $record['prev']; ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Previous Received</label>
                    <input type="number" class="form-control" name="prev_rcvd" value="<?php echo $record['prev_rcvd']; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Total Income</label>
                    <input type="number" class="form-control" name="income" value="<?php echo $record['income']; ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pending</label>
                    <input type="number" class="form-control" name="pending" value="<?php echo $record['pending']; ?>" readonly>
                </div>
            </div>

            <div class="text-end">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>

        <script>
            $('#editFinancialRecordForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                $.ajax({
                    url: 'update_financial_record.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#editModal').modal('hide');
                            $('#financialRecordsTable').DataTable().ajax.reload();
                            alert('Record updated successfully');
                        } else {
                            alert('Error updating record: ' + response.error);
                        }
                    },
                    error: function() {
                        alert('Error updating record');
                    }
                });
            });
        </script>
        <?php
    } else {
        echo '<div class="alert alert-danger">Record not found</div>';
    }
} else {
    echo '<div class="alert alert-danger">Invalid request</div>';
}

$conn->close();
?> 