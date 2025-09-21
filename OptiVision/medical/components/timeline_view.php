<!-- Analytics Overview Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="analytics-card bg-primary">
            <div class="card-body text-white">
                <h3><?php echo $analytics_data['prediction_count']; ?></h3>
                <p>Total Predictions</p>
                <i class="fas fa-brain"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="analytics-card bg-success">
            <div class="card-body text-white">
                <h3><?php echo number_format($analytics_data['improvement_rate'], 1); ?>%</h3>
                <p>Improvement Rate</p>
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="analytics-card bg-<?php echo strtolower($analytics_data['risk_assessment']) === 'high' ? 'danger' : (strtolower($analytics_data['risk_assessment']) === 'moderate' ? 'warning' : 'info'); ?>">
            <div class="card-body text-white">
                <h3><?php echo $analytics_data['risk_assessment']; ?></h3>
                <p>Current Risk Level</p>
                <i class="fas fa-shield-alt"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="analytics-card bg-secondary">
            <div class="card-body text-white">
                <h3><?php echo $analytics_data['progress_entries']; ?></h3>
                <p>Progress Notes</p>
                <i class="fas fa-notes-medical"></i>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Timeline Charts -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-exclamation-triangle"></i> Urgency Trend Over Time</h5>
            </div>
            <div class="card-body">
                <canvas id="urgencyTrendChart" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-percentage"></i> Prediction Confidence Trend</h5>
            </div>
            <div class="card-body">
                <canvas id="confidenceTrendChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Prediction Comparison Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5><i class="fas fa-table"></i> Detailed Prediction Timeline</h5>
        
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="predictionsTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Image Preview</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Grade</th>
                        <th>Urgency</th>
                        <th>Confidence</th>
                        <th>Change</th>
                        
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $previous_prediction = null;
                    foreach ($predictions_data as $index => $prediction): 
                        $clinical = json_decode($prediction['clinical_assessment'], true);
                        $category = json_decode($prediction['category_prediction'], true);
                        $type = json_decode($prediction['type_prediction'], true);
                        $grade = json_decode($prediction['grade_prediction'], true);
                        
                        // Calculate change indicators
                        $change_indicator = '';
                        if ($previous_prediction) {
                            $prev_clinical = json_decode($previous_prediction['clinical_assessment'], true);
                            $urgency_mapping = ['LOW' => 1, 'MODERATE' => 2, 'HIGH' => 3];
                            $current_urgency = $urgency_mapping[$clinical['urgency']];
                            $prev_urgency = $urgency_mapping[$prev_clinical['urgency']];
                            
                            if ($current_urgency < $prev_urgency) {
                                $change_indicator = '<i class="fas fa-arrow-down text-success" title="Improved"></i>';
                            } elseif ($current_urgency > $prev_urgency) {
                                $change_indicator = '<i class="fas fa-arrow-up text-danger" title="Worsened"></i>';
                            } else {
                                $change_indicator = '<i class="fas fa-minus text-muted" title="No Change"></i>';
                            }
                        }
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo date('M j, Y', strtotime($prediction['created_at'])); ?></strong><br>
                                <small class="text-muted"><?php echo date('H:i', strtotime($prediction['created_at'])); ?></small>
                            </td>
                            <td>
                                <img src="../assets/uploads/<?php echo $prediction['image_filename']; ?>" 
                                     class="table-image" 
                                     onclick="showImageModal('<?php echo $prediction['image_filename']; ?>')"
                                     style="cursor: pointer;">
                            </td>
                            <td>
                                <strong><?php echo $category['label']; ?></strong><br>
                                <small class="text-muted"><?php echo round($category['confidence'] * 100, 1); ?>%</small>
                            </td>
                            <td>
                                <strong><?php echo $type['label']; ?></strong><br>
                                <small class="text-muted"><?php echo round($type['confidence'] * 100, 1); ?>%</small>
                            </td>
                            <td>
                                <strong><?php echo $grade['label']; ?></strong><br>
                                <small class="text-muted"><?php echo round($grade['confidence'] * 100, 1); ?>%</small>
                            </td>
                            <td>
                                <span class="urgency-badge urgency-<?php echo strtolower($clinical['urgency']); ?>">
                                    <?php echo $clinical['urgency']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo round($category['confidence'] * 100); ?>%"
                                         aria-valuenow="<?php echo round($category['confidence'] * 100); ?>" 
                                         aria-valuemin="0" aria-valuemax="100">
                                        <?php echo round($category['confidence'] * 100); ?>%
                                    </div>
                                </div>
                            </td>
                            <td class="text-center"><?php echo $change_indicator; ?></td>
                            
                        </tr>
                    <?php 
                        $previous_prediction = $prediction;
                    endforeach; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Chart data preparation
const dates = <?php echo json_encode(array_map(function($p) { return date('Y-m-d', strtotime($p['created_at'])); }, $predictions_data)); ?>;
const urgencyData = <?php echo json_encode($analytics_data['urgency_trend']); ?>;
const confidenceData = <?php echo json_encode(array_map(function($p) { 
    return json_decode($p['category_prediction'], true)['confidence'] * 100; 
}, $predictions_data)); ?>;

// Urgency Trend Chart
const urgencyCtx = document.getElementById('urgencyTrendChart').getContext('2d');
new Chart(urgencyCtx, {
    type: 'line',
    data: {
        labels: dates,
        datasets: [{
            label: 'Urgency Level',
            data: urgencyData,
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            tension: 0.1,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                min: 0,
                max: 3,
                ticks: {
                    callback: function(value) {
                        const labels = {0: '', 1: 'Low', 2: 'Moderate', 3: 'High'};
                        return labels[value] || '';
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    afterLabel: function(context) {
                        const urgencyLabels = {1: 'Low Risk', 2: 'Moderate Risk', 3: 'High Risk'};
                        return 'Risk Level: ' + urgencyLabels[context.raw];
                    }
                }
            }
        }
    }
});

// Confidence Trend Chart
const confidenceCtx = document.getElementById('confidenceTrendChart').getContext('2d');
new Chart(confidenceCtx, {
    type: 'line',
    data: {
        labels: dates,
        datasets: [{
            label: 'Prediction Confidence (%)',
            data: confidenceData,
            borderColor: 'rgb(54, 162, 235)',
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            tension: 0.1,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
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
