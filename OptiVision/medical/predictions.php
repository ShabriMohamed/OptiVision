<?php
require_once '../config/database.php';
requireMedical();

$database = new Database();
$db = $database->getConnection();
$medical_id = $_SESSION['user_id'];

// Get patients for dropdown
$query = "SELECT id, patient_id, full_name FROM patients WHERE registered_by = ? ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get predictions made by this medical professional
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$patient_filter = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';

$query = "SELECT p.*, pt.full_name as patient_name, pt.patient_id as patient_code 
          FROM predictions p 
          JOIN patients pt ON p.patient_id = pt.id 
          WHERE p.medical_professional_id = ?";
$params = [$medical_id];

if ($filter === 'urgent') {
    $query .= " AND JSON_EXTRACT(p.clinical_assessment, '$.urgency') = 'HIGH'";
} elseif ($filter === 'recent') {
    $query .= " AND p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

if ($patient_filter) {
    $query .= " AND p.patient_id = ?";
    $params[] = $patient_filter;
}

$query .= " ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$predictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Predictions - OptiVision</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/medical-style.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h4><i class="fas fa-eye"></i> OptiVision</h4>
                <small>Medical Professional</small>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="patients.php" class="nav-link">
                    <i class="fas fa-users"></i> My Patients
                </a>
                <a href="predictions.php" class="nav-link">
                    <i class="fas fa-brain"></i> AI Predictions
                </a>
                <a href="progress.php" class="nav-link">
                    <i class="fa-solid fa-notes-medical"></i> Notes
                </a>
                <a href="progress_tracking.php" class="nav-link">
                    <i class="fas fa-chart-line"></i> Progress Tracking
                </a>
                <a href="../logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="topbar">
                <h2>AI Predictions</h2>
                <div class="user-info">
                    <i class="fas fa-user-md"></i>
                    Dr. <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <!-- Quick Actions and Filters -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="btn-group" role="group">
                            <a href="predictions.php" class="btn btn-outline-primary <?php echo !$filter ? 'active' : ''; ?>">
                                All Predictions
                            </a>
                            <a href="predictions.php?filter=urgent" class="btn btn-outline-danger <?php echo $filter === 'urgent' ? 'active' : ''; ?>">
                                Urgent Cases
                            </a>
                            <a href="predictions.php?filter=recent" class="btn btn-outline-info <?php echo $filter === 'recent' ? 'active' : ''; ?>">
                                Recent (7 days)
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6 text-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newPredictionModal">
                            <i class="fas fa-brain"></i> New AI Prediction
                        </button>
                    </div>
                </div>

                <!-- Predictions List -->
                <div class="row">
                    <?php if (count($predictions) > 0): ?>
                        <?php foreach ($predictions as $prediction): ?>
                            <?php 
                            $clinical_assessment = json_decode($prediction['clinical_assessment'], true);
                            $category_prediction = json_decode($prediction['category_prediction'], true);
                            $type_prediction = json_decode($prediction['type_prediction'], true);
                            $grade_prediction = json_decode($prediction['grade_prediction'], true);
                            ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <strong><?php echo $prediction['patient_name']; ?></strong>
                                        <span class="urgency-<?php echo strtolower($clinical_assessment['urgency']); ?>">
                                            <?php echo $clinical_assessment['urgency']; ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <img src="../assets/uploads/<?php echo $prediction['image_filename']; ?>" 
                                                 alt="Prediction Image" class="prediction-image w-100">
                                        </div>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted">Category:</small><br>
                                            <strong><?php echo $category_prediction['label']; ?></strong>
                                            <span class="badge bg-primary"><?php echo round($category_prediction['confidence'] * 100, 1); ?>%</span>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted">Type:</small><br>
                                            <strong><?php echo $type_prediction['label']; ?></strong>
                                            <span class="badge bg-info"><?php echo round($type_prediction['confidence'] * 100, 1); ?>%</span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted">Grade:</small><br>
                                            <strong><?php echo $grade_prediction['label']; ?></strong>
                                            <span class="badge bg-warning"><?php echo round($grade_prediction['confidence'] * 100, 1); ?>%</span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted">Recommendation:</small><br>
                                            <?php echo $clinical_assessment['recommendation']; ?>
                                        </div>
                                        
                                        <?php if ($prediction['notes']): ?>
                                            <div class="mb-3">
                                                <small class="text-muted">Notes:</small><br>
                                                <?php echo $prediction['notes']; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer">
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> <?php echo date('M j, Y H:i', strtotime($prediction['created_at'])); ?>
                                        </small>
                                        <div class="float-end">
                                            <button type="button" class="btn btn-sm btn-outline-info" onclick="viewFullPrediction(<?php echo $prediction['id']; ?>)">
                                                <i class="fas fa-eye"></i> Details
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-brain fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No predictions found</h5>
                                    <p class="text-muted">Start by making your first AI prediction.</p>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newPredictionModal">
                                        <i class="fas fa-brain"></i> Make First Prediction
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- New Prediction Modal -->
    <div class="modal fade" id="newPredictionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-brain"></i> New AI Prediction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="predictionForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Patient *</label>
                            <select name="patient_id" class="form-select" required>
                                <option value="">Choose a patient...</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>" 
                                            <?php echo ($patient_filter && $patient_filter == $patient['id']) ? 'selected' : ''; ?>>
                                        <?php echo $patient['patient_id'] . ' - ' . $patient['full_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Corneal Image *</label>
                            <input type="file" name="image" class="form-control" accept="image/jpeg,image/jpg,image/png" required>
                            <small class="form-text text-muted">Upload JPG, JPEG, or PNG image (max 10MB)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Clinical Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Add any additional clinical observations or notes..."></textarea>
                        </div>
                        
                        <div id="predictionResults" class="d-none">
                            <!-- Results will be displayed here -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <span id="submitBtnText"><i class="fas fa-brain"></i> Analyze Image</span>
                            <span id="submitBtnLoading" class="d-none"><i class="fas fa-spinner fa-spin"></i> Processing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Prediction Details Modal -->
    <div class="modal fade" id="predictionDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-brain"></i> Prediction Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="predictionDetailsContent">
                    <!-- Detailed prediction content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $('#predictionForm').on('submit', function(e) {
            e.preventDefault();
            
            var formData = new FormData(this);
            
            // Show loading state
            $('#submitBtnText').addClass('d-none');
            $('#submitBtnLoading').removeClass('d-none');
            
            $.ajax({
                url: 'ajax/make_prediction.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    var result = JSON.parse(response);
                    if (result.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + result.message);
                    }
                },
                error: function() {
                    alert('Error making prediction. Please try again.');
                },
                complete: function() {
                    // Reset loading state
                    $('#submitBtnText').removeClass('d-none');
                    $('#submitBtnLoading').addClass('d-none');
                }
            });
        });
        
        function viewFullPrediction(predictionId) {
            $('#predictionDetailsContent').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#predictionDetailsModal').modal('show');
            
            $.ajax({
                url: 'ajax/get_prediction_details.php',
                method: 'POST',
                data: { prediction_id: predictionId },
                success: function(response) {
                    $('#predictionDetailsContent').html(response);
                },
                error: function() {
                    $('#predictionDetailsContent').html('<div class="alert alert-danger">Error loading prediction details</div>');
                }
            });
        }
    </script>
</body>
</html>
