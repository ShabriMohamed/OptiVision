<?php
require_once '../../config/database.php';
requireAdmin();

if (isset($_POST['medical_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get detailed medical professional information
    $query = "SELECT mp.*, a.full_name as created_by_name,
              (SELECT COUNT(*) FROM patients WHERE registered_by = mp.id) as patient_count,
              (SELECT COUNT(*) FROM predictions WHERE medical_professional_id = mp.id) as prediction_count,
              (SELECT COUNT(*) FROM patient_progress WHERE medical_professional_id = mp.id) as progress_count
              FROM medical_professionals mp 
              LEFT JOIN admins a ON mp.created_by = a.id 
              WHERE mp.id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$_POST['medical_id']]);
    $medical = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$medical) {
        echo '<div class="alert alert-danger">Medical professional not found</div>';
        exit;
    }
    ?>
    
    <div class="row">
        <div class="col-md-6">
            <h6><i class="fas fa-user"></i> Personal Information</h6>
            <table class="table table-borderless">
                <tr><td><strong>Full Name:</strong></td><td><?php echo htmlspecialchars($medical['full_name']); ?></td></tr>
                <tr><td><strong>Username:</strong></td><td><?php echo htmlspecialchars($medical['username']); ?></td></tr>
                <tr><td><strong>Email:</strong></td><td><?php echo htmlspecialchars($medical['email']); ?></td></tr>
                <tr><td><strong>Phone:</strong></td><td><?php echo htmlspecialchars($medical['phone'] ?: 'Not provided'); ?></td></tr>
                <tr><td><strong>License Number:</strong></td><td><?php echo htmlspecialchars($medical['license_number']); ?></td></tr>
                <tr><td><strong>Specialization:</strong></td><td><?php echo htmlspecialchars($medical['specialization'] ?: 'General'); ?></td></tr>
                <tr><td><strong>Hospital/Clinic:</strong></td><td><?php echo htmlspecialchars($medical['hospital_clinic'] ?: 'Not specified'); ?></td></tr>
            </table>
        </div>
        <div class="col-md-6">
            <h6><i class="fas fa-chart-bar"></i> Activity Statistics</h6>
            <div class="row text-center">
                <div class="col-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4 class="text-primary"><?php echo $medical['patient_count']; ?></h4>
                            <small>Patients</small>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4 class="text-success"><?php echo $medical['prediction_count']; ?></h4>
                            <small>Predictions</small>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4 class="text-info"><?php echo $medical['progress_count']; ?></h4>
                            <small>Progress Notes</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <h6 class="mt-4"><i class="fas fa-info-circle"></i> Account Information</h6>
            <table class="table table-borderless">
                <tr><td><strong>Status:</strong></td><td><span class="badge bg-<?php echo $medical['status'] === 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst($medical['status']); ?></span></td></tr>
                <tr><td><strong>Registered:</strong></td><td><?php echo date('F j, Y H:i', strtotime($medical['created_at'])); ?></td></tr>
                <tr><td><strong>Last Updated:</strong></td><td><?php echo date('F j, Y H:i', strtotime($medical['updated_at'])); ?></td></tr>
                <?php if ($medical['created_by_name']): ?>
                <tr><td><strong>Created By:</strong></td><td><?php echo htmlspecialchars($medical['created_by_name']); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <?php
}
?>
