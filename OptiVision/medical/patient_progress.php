<?php
include '../config.php';
include '../includes/auth_check.php';

// Get patient ID from query string if specified
$patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : null;

// Get all patients for this medical professional
$stmt = $pdo->prepare("SELECT id, patient_id, full_name FROM patients WHERE medical_professional_id = ? ORDER BY full_name");
$stmt->execute([$_SESSION['user_id']]);
$patients = $stmt->fetchAll();

// Get predictions for selected patient
$predictions = [];
if ($patient_id) {
    $stmt = $pdo->prepare("
        SELECT p.*, pat.full_name as patient_name 
        FROM predictions p 
        JOIN patients pat ON p.patient_id = pat.id 
        WHERE p.patient_id = ? 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$patient_id]);
    $predictions = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Progress Tracking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php 
    $page_title = "Patient Progress Tracking";
    include '../includes/header.php'; 
    ?>
    
    <div class="row">
        <div class="col-md-12">
            <h2>Patient Progress Tracking</h2>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Select Patient</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-8">
                                <select class="form-select" name="patient_id" onchange="this.form.submit()">
                                    <option value="">-- Select Patient --</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?php echo $patient['id']; ?>" 
                                            <?php echo ($patient_id == $patient['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($patient['full_name'] . ' (' . $patient['patient_id'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">View Progress</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if ($patient_id && count($predictions) > 0): 
                // Prepare data for charts
                $dates = [];
                $urgency_scores = [];
                $category_confidences = [];
                $type_confidences = [];
                $grade_confidences = [];
                
                foreach ($predictions as $prediction) {
                    $result = json_decode($prediction['prediction_result'], true);
                    $dates[] = date('M j, Y', strtotime($prediction['created_at']));
                    
                    // Convert urgency to numerical value for charting
                    $urgency = $result['clinical_assessment']['urgency'];
                    $urgency_value = 0;
                    if ($urgency == 'HIGH') $urgency_value = 3;
                    elseif ($urgency == 'MODERATE') $urgency_value = 2;
                    else $urgency_value = 1;
                    
                    $urgency_scores[] = $urgency_value;
                    $category_confidences[] = round($result['predictions']['category']['confidence'] * 100, 2);
                    $type_confidences[] = round($result['predictions']['type']['confidence'] * 100, 2);
                    $grade_confidences[] = round($result['predictions']['grade']['confidence'] * 100, 2);
                }
                
                // Reverse to show chronological order
                $dates = array_reverse($dates);
                $urgency_scores = array_reverse($urgency_scores);
                $category_confidences = array_reverse($category_confidences);
                $type_confidences = array_reverse($type_confidences);
                $grade_confidences = array_reverse($grade_confidences);
            ?>
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Urgency Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="urgencyChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Confidence Levels</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="confidenceChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5>Prediction History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Category</th>
                                        <th>Type</th>
                                        <th>Grade</th>
                                        <th>Urgency</th>
                                        <th>Confidence</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($predictions as $prediction): 
                                        $result = json_decode($prediction['prediction_result'], true);
                                    ?>
                                        <tr>
                                            <td><?php echo date('M j, Y g:i A', strtotime($prediction['created_at'])); ?></td>
                                            <td><?php echo $result['predictions']['category']['label']; ?></td>
                                            <td><?php echo $result['predictions']['type']['label']; ?></td>
                                            <td><?php echo $result['predictions']['grade']['label']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $result['clinical_assessment']['urgency'] == 'HIGH' ? 'danger' : 
                                                         ($result['clinical_assessment']['urgency'] == 'MODERATE' ? 'warning' : 'success'); 
                                                ?>">
                                                    <?php echo $result['clinical_assessment']['urgency']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo round($result['predictions']['category']['confidence'] * 100, 2); ?>%
                                            </td>
                                            <td><?php echo htmlspecialchars($prediction['notes']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <script>
                    // Urgency Trend Chart
                    const urgencyCtx = document.getElementById('urgencyChart').getContext('2d');
                    const urgencyChart = new Chart(urgencyCtx, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode($dates); ?>,
                            datasets: [{
                                label: 'Urgency Level',
                                data: <?php echo json_encode($urgency_scores); ?>,
                                borderColor: 'rgb(255, 99, 132)',
                                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            scales: {
                                y: {
                                    min: 0,
                                    max: 3,
                                    ticks: {
                                        callback: function(value) {
                                            if (value === 3) return 'High';
                                            if (value === 2) return 'Moderate';
                                            if (value === 1) return 'Low';
                                            return '';
                                        }
                                    }
                                }
                            }
                        }
                    });
                    
                    // Confidence Chart
                    const confidenceCtx = document.getElementById('confidenceChart').getContext('2d');
                    const confidenceChart = new Chart(confidenceCtx, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode($dates); ?>,
                            datasets: [
                                {
                                    label: 'Category Confidence',
                                    data: <?php echo json_encode($category_confidences); ?>,
                                    borderColor: 'rgb(54, 162, 235)',
                                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                                    tension: 0.3,
                                    fill: true
                                },
                                {
                                    label: 'Type Confidence',
                                    data: <?php echo json_encode($type_confidences); ?>,
                                    borderColor: 'rgb(75, 192, 192)',
                                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                                    tension: 0.3,
                                    fill: true
                                },
                                {
                                    label: 'Grade Confidence',
                                    data: <?php echo json_encode($grade_confidences); ?>,
                                    borderColor: 'rgb(255, 159, 64)',
                                    backgroundColor: 'rgba(255, 159, 64, 0.2)',
                                    tension: 0.3,
                                    fill: true
                                }
                            ]
                        },
                        options: {
                            scales: {
                                y: {
                                    min: 0,
                                    max: 100,
                                    ticks: {
                                        callback: function(value) {
                                            return value + '%';
                                        }
                                    }
                                }
                            }
                        }
                    });
                </script>
            <?php elseif ($patient_id): ?>
                <div class="alert alert-info">No predictions found for this patient.</div>
            <?php else: ?>
                <div class="alert alert-info">Please select a patient to view their progress.</div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>