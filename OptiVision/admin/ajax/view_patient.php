<?php
require_once '../../config/database.php';
requireAdmin();

if (isset($_POST['patient_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $patient_id = $_POST['patient_id'];
    
    // Get detailed patient information
    $query = "SELECT p.*, mp.full_name as medical_professional_name, mp.specialization, mp.phone as doctor_phone,
              (SELECT COUNT(*) FROM predictions WHERE patient_id = p.id) as prediction_count,
              (SELECT COUNT(*) FROM patient_progress WHERE patient_id = p.id) as progress_count,
              (SELECT created_at FROM predictions WHERE patient_id = p.id ORDER BY created_at DESC LIMIT 1) as last_prediction,
              (SELECT created_at FROM patient_progress WHERE patient_id = p.id ORDER BY created_at DESC LIMIT 1) as last_progress
              FROM patients p 
              LEFT JOIN medical_professionals mp ON p.registered_by = mp.id 
              WHERE p.id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        echo '<div class="alert alert-danger">Patient not found</div>';
        exit;
    }
    
    // Get recent predictions
    $pred_query = "SELECT pr.*, pr.created_at as prediction_date,
                   JSON_EXTRACT(pr.clinical_assessment, '$.urgency') as urgency
                   FROM predictions pr 
                   WHERE pr.patient_id = ? 
                   ORDER BY pr.created_at DESC LIMIT 5";
    $pred_stmt = $db->prepare($pred_query);
    $pred_stmt->execute([$patient_id]);
    $recent_predictions = $pred_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent progress entries
    $prog_query = "SELECT * FROM patient_progress 
                   WHERE patient_id = ? 
                   ORDER BY visit_date DESC LIMIT 5";
    $prog_stmt = $db->prepare($prog_query);
    $prog_stmt->execute([$patient_id]);
    $recent_progress = $prog_stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div class="row">
        <!-- Patient Basic Information -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-user"></i> Patient Information</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-12 text-center">
                            <div class="patient-avatar-large <?php echo $patient['gender']; ?> mx-auto mb-2">
                                <?php echo strtoupper(substr($patient['full_name'], 0, 2)); ?>
                            </div>
                            <h5><?php echo htmlspecialchars($patient['full_name']); ?></h5>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($patient['patient_id']); ?></span>
                        </div>
                    </div>
                    
                    <table class="table table-borderless table-sm">
                        <tr><td><strong>Age:</strong></td><td><?php echo $patient['age']; ?> years</td></tr>
                        <tr><td><strong>Gender:</strong></td><td><?php echo ucfirst($patient['gender']); ?></td></tr>
                        <tr><td><strong>Phone:</strong></td><td><?php echo htmlspecialchars($patient['phone'] ?: 'Not provided'); ?></td></tr>
                        <tr><td><strong>Email:</strong></td><td><?php echo htmlspecialchars($patient['email'] ?: 'Not provided'); ?></td></tr>
                        <tr><td><strong>Registered:</strong></td><td><?php echo date('F j, Y', strtotime($patient['created_at'])); ?></td></tr>
                        <tr><td><strong>Last Updated:</strong></td><td><?php echo date('F j, Y', strtotime($patient['updated_at'])); ?></td></tr>
                    </table>
                    
                    <?php if ($patient['address']): ?>
                        <div class="mt-3">
                            <strong>Address:</strong><br>
                            <small class="text-muted"><?php echo nl2br(htmlspecialchars($patient['address'])); ?></small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Medical Professional & Statistics -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-user-md"></i> Medical Care & Statistics</h6>
                </div>
                <div class="card-body">
                    <?php if ($patient['medical_professional_name']): ?>
                        <div class="mb-3">
                            <h6>Assigned Medical Professional</h6>
                            <div class="d-flex align-items-center">
                                <div class="medical-professional-info">
                                    <strong><?php echo htmlspecialchars($patient['medical_professional_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($patient['specialization'] ?: 'General Medicine'); ?></small><br>
                                    <?php if ($patient['doctor_phone']): ?>
                                        <small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($patient['doctor_phone']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> No medical professional assigned
                        </div>
                    <?php endif; ?>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stat-box bg-info text-white rounded p-2">
                                <h4><?php echo $patient['prediction_count']; ?></h4>
                                <small>AI Predictions</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-box bg-success text-white rounded p-2">
                                <h4><?php echo $patient['progress_count']; ?></h4>
                                <small>Progress Notes</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-box bg-warning text-white rounded p-2">
                                <h4><?php echo $patient['last_prediction'] ? ceil((strtotime('now') - strtotime($patient['last_prediction'])) / (60 * 60 * 24)) : 'N/A'; ?></h4>
                                <small>Days Since Last Visit</small>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($patient['last_prediction']): ?>
                        <div class="mt-3">
                            <small class="text-muted">Last Prediction: <?php echo date('M j, Y H:i', strtotime($patient['last_prediction'])); ?></small>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($patient['last_progress']): ?>
                        <div>
                            <small class="text-muted">Last Progress Note: <?php echo date('M j, Y', strtotime($patient['last_progress'])); ?></small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Medical History -->
    <?php if ($patient['medical_history']): ?>
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0"><i class="fas fa-notes-medical"></i> Medical History</h6>
                </div>
                <div class="card-body">
                    <?php echo nl2br(htmlspecialchars($patient['medical_history'])); ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Activity -->
    <div class="row mt-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-brain"></i> Recent AI Predictions</h6>
                </div>
                <div class="card-body">
                    <?php if (count($recent_predictions) > 0): ?>
                        <div class="timeline">
                            <?php foreach ($recent_predictions as $prediction): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-<?php echo json_decode($prediction['urgency'], true) === 'HIGH' ? 'danger' : (json_decode($prediction['urgency'], true) === 'MODERATE' ? 'warning' : 'success'); ?>"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1"><?php echo date('M j, Y H:i', strtotime($prediction['prediction_date'])); ?></h6>
                                        <span class="badge bg-<?php echo json_decode($prediction['urgency'], true) === 'HIGH' ? 'danger' : (json_decode($prediction['urgency'], true) === 'MODERATE' ? 'warning' : 'success'); ?>">
                                            <?php echo json_decode($prediction['urgency'], true); ?> Priority
                                        </span>
                                        <small class="text-muted d-block mt-1">ID: <?php echo $prediction['id']; ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No AI predictions recorded yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-line"></i> Recent Progress Notes</h6>
                </div>
                <div class="card-body">
                    <?php if (count($recent_progress) > 0): ?>
                        <div class="timeline">
                            <?php foreach ($recent_progress as $progress): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-<?php echo $progress['status'] === 'improving' ? 'success' : ($progress['status'] === 'worsening' ? 'danger' : 'warning'); ?>"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1"><?php echo date('M j, Y', strtotime($progress['visit_date'])); ?></h6>
                                        <span class="badge bg-<?php echo $progress['status'] === 'improving' ? 'success' : ($progress['status'] === 'worsening' ? 'danger' : 'warning'); ?>">
                                            <?php echo ucfirst($progress['status']); ?>
                                        </span>
                                        <?php if ($progress['notes']): ?>
                                            <small class="text-muted d-block mt-1"><?php echo htmlspecialchars(substr($progress['notes'], 0, 50) . (strlen($progress['notes']) > 50 ? '...' : '')); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No progress notes recorded yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .patient-avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 24px;
        }
        .patient-avatar-large.male { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .patient-avatar-large.female { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .patient-avatar-large.other { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .stat-box {
            margin-bottom: 10px;
        }
        
        .timeline {
            position: relative;
            padding-left: 20px;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 15px;
        }
        
        .timeline-marker {
            position: absolute;
            left: -25px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        
        .timeline-content h6 {
            font-size: 0.9rem;
        }
    </style>
    
    <?php
}
?>
