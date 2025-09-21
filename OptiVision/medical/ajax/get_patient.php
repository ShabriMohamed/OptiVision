<?php
require_once '../../config/database.php';
requireMedical();

if (isset($_POST['patient_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $patient_id = $_POST['patient_id'];
    $medical_id = $_SESSION['user_id'];
    
    // Get patient details - verify belongs to this medical professional
    $query = "SELECT * FROM patients WHERE id = ? AND registered_by = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id, $medical_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        echo '<div class="alert alert-danger">Patient not found or access denied</div>';
        exit;
    }
    
    // Get prediction count for this patient
    $query = "SELECT COUNT(*) as count FROM predictions WHERE patient_id = ? AND medical_professional_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id, $medical_id]);
    $prediction_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Get progress entries count
    $query = "SELECT COUNT(*) as count FROM patient_progress WHERE patient_id = ? AND medical_professional_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id, $medical_id]);
    $progress_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    ?>
    
    <div class="row">
        <div class="col-md-8">
            <h6><i class="fas fa-id-badge"></i> Basic Information</h6>
            <table class="table table-borderless">
                <tr>
                    <td><strong>Patient ID:</strong></td>
                    <td><?php echo $patient['patient_id']; ?></td>
                </tr>
                <tr>
                    <td><strong>Full Name:</strong></td>
                    <td><?php echo $patient['full_name']; ?></td>
                </tr>
                <tr>
                    <td><strong>Age:</strong></td>
                    <td><?php echo $patient['age']; ?> years</td>
                </tr>
                <tr>
                    <td><strong>Gender:</strong></td>
                    <td><?php echo ucfirst($patient['gender']); ?></td>
                </tr>
                <tr>
                    <td><strong>Phone:</strong></td>
                    <td><?php echo $patient['phone'] ?: 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td><strong>Email:</strong></td>
                    <td><?php echo $patient['email'] ?: 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td><strong>Address:</strong></td>
                    <td><?php echo $patient['address'] ?: 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td><strong>Registered:</strong></td>
                    <td><?php echo date('F j, Y', strtotime($patient['created_at'])); ?></td>
                </tr>
            </table>
        </div>
        <div class="col-md-4">
            <h6><i class="fas fa-chart-bar"></i> Statistics</h6>
            <div class="card bg-light">
                <div class="card-body">
                    <div class="text-center mb-2">
                        <h4 class="text-primary"><?php echo $prediction_count; ?></h4>
                        <small>AI Predictions</small>
                    </div>
                    <div class="text-center">
                        <h4 class="text-success"><?php echo $progress_count; ?></h4>
                        <small>Progress Entries</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($patient['medical_history']): ?>
    <div class="mt-3">
        <h6><i class="fas fa-history"></i> Medical History</h6>
        <div class="card">
            <div class="card-body">
                <?php echo nl2br(htmlspecialchars($patient['medical_history'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="mt-3">
        <h6><i class="fas fa-tools"></i> Quick Actions</h6>
        <div class="btn-group" role="group">
            <a href="predictions.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-brain"></i> Make Prediction
            </a>
            <a href="progress.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-success btn-sm">
                <i class="fas fa-chart-line"></i> View Progress
            </a>
        </div>
    </div>
    
    <?php
}
?>
