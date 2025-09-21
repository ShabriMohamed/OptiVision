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

// Selected patient for analysis
$selected_patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';
$comparison_mode = isset($_GET['mode']) ? $_GET['mode'] : 'timeline';

// Initialize data arrays
$predictions_data = [];
$progress_data = [];
$analytics_data = [];

if ($selected_patient_id) {
    // Get all predictions for selected patient
    $query = "SELECT p.*, pt.full_name as patient_name, pt.patient_id as patient_code 
              FROM predictions p 
              JOIN patients pt ON p.patient_id = pt.id 
              WHERE p.patient_id = ? AND p.medical_professional_id = ?
              ORDER BY p.created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->execute([$selected_patient_id, $medical_id]);
    $predictions_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get progress entries
    $query = "SELECT * FROM patient_progress 
              WHERE patient_id = ? AND medical_professional_id = ?
              ORDER BY visit_date ASC";
    $stmt = $db->prepare($query);
    $stmt->execute([$selected_patient_id, $medical_id]);
    $progress_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate analytics
    $analytics_data = calculateAnalytics($predictions_data, $progress_data);
}

function calculateAnalytics($predictions, $progress) {
    $analytics = [
        'prediction_count' => count($predictions),
        'progress_entries' => count($progress),
        'urgency_trend' => [],
        'confidence_trend' => [],
        'improvement_rate' => 0,
        'risk_assessment' => 'Low',
        'recommendation_summary' => []
    ];

    if (empty($predictions)) return $analytics;

    $urgency_scores = [];
    $confidence_scores = [];
    $urgency_mapping = ['LOW' => 1, 'MODERATE' => 2, 'HIGH' => 3];

    foreach ($predictions as $prediction) {
        $clinical = json_decode($prediction['clinical_assessment'], true);
        $category = json_decode($prediction['category_prediction'], true);
        
        $urgency_scores[] = $urgency_mapping[$clinical['urgency']] ?? 1;
        $confidence_scores[] = $category['confidence'];
        
        $analytics['recommendation_summary'][] = $clinical['recommendation'];
    }

    $analytics['urgency_trend'] = $urgency_scores;
    $analytics['confidence_trend'] = $confidence_scores;
    
    // Calculate improvement rate
    if (count($urgency_scores) > 1) {
        $recent_avg = array_sum(array_slice($urgency_scores, -3)) / min(3, count($urgency_scores));
        $initial_avg = array_sum(array_slice($urgency_scores, 0, 3)) / min(3, count($urgency_scores));
        $analytics['improvement_rate'] = (($initial_avg - $recent_avg) / $initial_avg) * 100;
    }

    // Risk assessment
    $recent_urgency = end($urgency_scores);
    $analytics['risk_assessment'] = $recent_urgency >= 3 ? 'High' : ($recent_urgency >= 2 ? 'Moderate' : 'Low');

    return $analytics;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Progress Tracking - OptiVision</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/medical-style.css" rel="stylesheet">
    <link href="../assets/css/progress-tracking.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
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
                <h2>Advanced Progress Tracking</h2>
                <div class="user-info">
                    <i class="fas fa-user-md"></i>
                    Dr. <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <!-- Patient Selection and Mode Controls -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <form method="GET" class="d-flex">
                            <select name="patient_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Select Patient for Analysis</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>" 
                                            <?php echo ($selected_patient_id == $patient['id']) ? 'selected' : ''; ?>>
                                        <?php echo $patient['patient_id'] . ' - ' . $patient['full_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <?php if ($selected_patient_id): ?>
                            <div class="btn-group" role="group">
                                <a href="?patient_id=<?php echo $selected_patient_id; ?>&mode=timeline" 
                                   class="btn btn-outline-primary <?php echo $comparison_mode === 'timeline' ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line"></i> Timeline View
                                </a>
                                <a href="?patient_id=<?php echo $selected_patient_id; ?>&mode=comparison" 
                                   class="btn btn-outline-success <?php echo $comparison_mode === 'comparison' ? 'active' : ''; ?>">
                                    <i class="fas fa-images"></i> Image Comparison
                                </a>
                                <a href="?patient_id=<?php echo $selected_patient_id; ?>&mode=analytics" 
                                   class="btn btn-outline-info <?php echo $comparison_mode === 'analytics' ? 'active' : ''; ?>">
                                    <i class="fas fa-analytics"></i> Analytics
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($selected_patient_id && !empty($predictions_data)): ?>
                    
                    <?php if ($comparison_mode === 'timeline'): ?>
                        <!-- Timeline Mode -->
                        <?php include 'components/timeline_view.php'; ?>
                    <?php elseif ($comparison_mode === 'comparison'): ?>
                        <!-- Image Comparison Mode -->
                        <?php include 'components/image_comparison.php'; ?>
                    <?php elseif ($comparison_mode === 'analytics'): ?>
                        <!-- Analytics Mode -->
                        <?php include 'components/analytics_view.php'; ?>
                    <?php endif; ?>

                <?php elseif ($selected_patient_id): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h5>No Predictions Found</h5>
                        <p>This patient doesn't have any AI predictions yet.</p>
                        <a href="predictions.php?patient_id=<?php echo $selected_patient_id; ?>" class="btn btn-primary">
                            <i class="fas fa-brain"></i> Make First Prediction
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-secondary text-center">
                        <i class="fas fa-user-check fa-3x mb-3"></i>
                        <h5>Select a Patient</h5>
                        <p>Choose a patient from the dropdown to view their progress tracking and analysis.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modals and Scripts -->
    <?php include 'components/progress_modals.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/progress-tracking.js"></script>
</body>
</html>
