<!-- Advanced Analytics Dashboard -->
<div class="row mb-4">
    <!-- Statistical Summary -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h6><i class="fas fa-chart-pie"></i> Statistical Summary</h6>
            </div>
            <div class="card-body">
                <canvas id="categoryDistribution" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Risk Assessment -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h6><i class="fas fa-shield-alt"></i> Risk Assessment</h6>
            </div>
            <div class="card-body">
                <?php
                $risk_score = 0;
                $recent_predictions = array_slice($predictions_data, -3);
                foreach ($recent_predictions as $pred) {
                    $clinical = json_decode($pred['clinical_assessment'], true);
                    $urgency_scores = ['LOW' => 1, 'MODERATE' => 2, 'HIGH' => 3];
                    $risk_score += $urgency_scores[$clinical['urgency']];
                }
                $avg_risk = $risk_score / count($recent_predictions);
                $risk_percentage = ($avg_risk / 3) * 100;
                ?>
                
                <div class="risk-gauge">
                    <div class="progress mb-3" style="height: 30px;">
                        <div class="progress-bar bg-<?php echo $avg_risk >= 2.5 ? 'danger' : ($avg_risk >= 1.5 ? 'warning' : 'success'); ?>" 
                             role="progressbar" style="width: <?php echo $risk_percentage; ?>%">
                            <?php echo round($risk_percentage); ?>%
                        </div>
                    </div>
                </div>
                
                <div class="risk-indicators">
                    <div class="risk-item">
                        <strong>Current Risk Level:</strong>
                        <span class="badge bg-<?php echo $avg_risk >= 2.5 ? 'danger' : ($avg_risk >= 1.5 ? 'warning' : 'success'); ?>">
                            <?php echo $analytics_data['risk_assessment']; ?>
                        </span>
                    </div>
                    <div class="risk-item mt-2">
                        <strong>Trend:</strong>
                        <?php 
                        $trend = 'Stable';
                        if (count($analytics_data['urgency_trend']) > 1) {
                            $recent = array_slice($analytics_data['urgency_trend'], -2);
                            if ($recent[1] > $recent[0]) $trend = 'Increasing';
                            elseif ($recent[1] < $recent[0]) $trend = 'Decreasing';
                        }
                        ?>
                        <span class="text-<?php echo $trend === 'Increasing' ? 'danger' : ($trend === 'Decreasing' ? 'success' : 'muted'); ?>">
                            <?php echo $trend; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Treatment Effectiveness -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h6><i class="fas fa-pills"></i> Treatment Effectiveness</h6>
            </div>
            <div class="card-body">
                <?php
                $effectiveness_score = 0;
                if ($analytics_data['improvement_rate'] > 20) $effectiveness_score = 'Excellent';
                elseif ($analytics_data['improvement_rate'] > 10) $effectiveness_score = 'Good';
                elseif ($analytics_data['improvement_rate'] > 0) $effectiveness_score = 'Moderate';
                else $effectiveness_score = 'Poor';
                ?>
                
                <div class="effectiveness-meter">
                    <h4 class="text-center text-<?php echo $effectiveness_score === 'Excellent' ? 'success' : ($effectiveness_score === 'Good' ? 'info' : ($effectiveness_score === 'Moderate' ? 'warning' : 'danger')); ?>">
                        <?php echo $effectiveness_score; ?>
                    </h4>
                    <p class="text-center">
                        <?php echo round($analytics_data['improvement_rate'], 1); ?>% Improvement Rate
                    </p>
                </div>
                
                <div class="effectiveness-details">
                    <small>
                        <strong>Based on:</strong><br>
                        • <?php echo count($predictions_data); ?> total predictions<br>
                        • <?php echo count($progress_data); ?> progress notes<br>
                        • Urgency trend analysis
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Prediction Accuracy Analysis -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bullseye"></i> Prediction Accuracy & Confidence Analysis</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <canvas id="accuracyChart" height="300"></canvas>
                    </div>
                    <div class="col-md-4">
                        <h6>Confidence Metrics</h6>
                        <?php
                        $confidence_stats = [
                            'category' => [],
                            'type' => [],
                            'grade' => []
                        ];
                        
                        foreach ($predictions_data as $pred) {
                            $category = json_decode($pred['category_prediction'], true);
                            $type = json_decode($pred['type_prediction'], true);
                            $grade = json_decode($pred['grade_prediction'], true);
                            
                            $confidence_stats['category'][] = $category['confidence'];
                            $confidence_stats['type'][] = $type['confidence'];
                            $confidence_stats['grade'][] = $grade['confidence'];
                        }
                        
                        foreach ($confidence_stats as $type => $values) {
                            $avg = array_sum($values) / count($values);
                            echo "<div class='confidence-metric'>";
                            echo "<strong>" . ucfirst($type) . ":</strong> " . round($avg * 100, 1) . "%<br>";
                            echo "<div class='progress mb-2' style='height: 10px;'>";
                            echo "<div class='progress-bar' style='width: " . ($avg * 100) . "%;'></div>";
                            echo "</div>";
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Clinical Decision Support -->
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-stethoscope"></i> Clinical Decision Support</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>Recommendations Based on Analysis:</h6>
                <div class="recommendations">
                    <?php
                    $recommendations = [];
                    
                    // Risk-based recommendations
                    if ($analytics_data['risk_assessment'] === 'High') {
                        $recommendations[] = [
                            'icon' => 'fas fa-exclamation-triangle text-danger',
                            'text' => 'Immediate specialist referral recommended due to high-risk findings.',
                            'priority' => 'urgent'
                        ];
                    }
                    
                    // Improvement-based recommendations
                    if ($analytics_data['improvement_rate'] < 0) {
                        $recommendations[] = [
                            'icon' => 'fas fa-chart-line text-warning',
                            'text' => 'Treatment plan review needed - condition showing deterioration.',
                            'priority' => 'important'
                        ];
                    } elseif ($analytics_data['improvement_rate'] > 15) {
                        $recommendations[] = [
                            'icon' => 'fas fa-check-circle text-success',
                            'text' => 'Current treatment showing good results - continue monitoring.',
                            'priority' => 'info'
                        ];
                    }
                    
                    // Frequency-based recommendations
                    $last_prediction = end($predictions_data);
                    $days_since = (time() - strtotime($last_prediction['created_at'])) / (24 * 3600);
                    
                    if ($days_since > 14) {
                        $recommendations[] = [
                            'icon' => 'fas fa-calendar-alt text-info',
                            'text' => 'Regular monitoring due - consider scheduling follow-up.',
                            'priority' => 'routine'
                        ];
                    }
                    
                    foreach ($recommendations as $rec): ?>
                        <div class="recommendation-item priority-<?php echo $rec['priority']; ?>">
                            <i class="<?php echo $rec['icon']; ?>"></i>
                            <span><?php echo $rec['text']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <h6>Next Steps:</h6>
                <div class="next-steps">
                    <div class="step-item">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <strong>Review Latest Findings</strong><br>
                            <small>Analyze the most recent prediction results and compare with previous assessments.</small>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <strong>Update Treatment Plan</strong><br>
                            <small>Adjust medication or treatment based on progress analysis.</small>
                        </div>
                    </div>
                    <div class="step-item">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <strong>Schedule Follow-up</strong><br>
                            <small>Plan next assessment based on current risk level and improvement rate.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Category Distribution Pie Chart
const categoryData = <?php
$category_counts = [];
foreach ($predictions_data as $pred) {
    $category = json_decode($pred['category_prediction'], true);
    $label = $category['label'];
    $category_counts[$label] = ($category_counts[$label] ?? 0) + 1;
}
echo json_encode($category_counts);
?>;

const categoryCtx = document.getElementById('categoryDistribution').getContext('2d');
new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: Object.keys(categoryData),
        datasets: [{
            data: Object.values(categoryData),
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

// Accuracy Chart
const accuracyCtx = document.getElementById('accuracyChart').getContext('2d');
const confidenceData = {
    category: <?php echo json_encode(array_map(function($p) { 
        return json_decode($p['category_prediction'], true)['confidence'] * 100; 
    }, $predictions_data)); ?>,
    type: <?php echo json_encode(array_map(function($p) { 
        return json_decode($p['type_prediction'], true)['confidence'] * 100; 
    }, $predictions_data)); ?>,
    grade: <?php echo json_encode(array_map(function($p) { 
        return json_decode($p['grade_prediction'], true)['confidence'] * 100; 
    }, $predictions_data)); ?>
};

new Chart(accuracyCtx, {
    type: 'line',
    data: {
        labels: dates,
        datasets: [
            {
                label: 'Category Confidence',
                data: confidenceData.category,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1
            },
            {
                label: 'Type Confidence',
                data: confidenceData.type,
                borderColor: 'rgb(54, 162, 235)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                tension: 0.1
            },
            {
                label: 'Grade Confidence',
                data: confidenceData.grade,
                borderColor: 'rgb(255, 205, 86)',
                backgroundColor: 'rgba(255, 205, 86, 0.2)',
                tension: 0.1
            }
        ]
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
