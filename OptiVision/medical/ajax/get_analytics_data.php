<?php
require_once '../../config/database.php';
requireMedical();

if ($_POST && isset($_POST['patient_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $patient_id = $_POST['patient_id'];
    $medical_id = $_SESSION['user_id'];
    
    // Get all predictions for analytics
    $query = "SELECT * FROM predictions 
              WHERE patient_id = ? AND medical_professional_id = ?
              ORDER BY created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id, $medical_id]);
    $predictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($predictions)) {
        echo json_encode(['success' => false, 'message' => 'No predictions found']);
        exit;
    }
    
    // Calculate comprehensive analytics
    $analytics = calculateComprehensiveAnalytics($predictions);
    
    echo json_encode([
        'success' => true,
        'data' => $analytics
    ]);
}

function calculateComprehensiveAnalytics($predictions) {
    $urgency_scores = [];
    $confidence_scores = [];
    $category_changes = [];
    $timestamps = [];
    
    $urgency_mapping = ['LOW' => 1, 'MODERATE' => 2, 'HIGH' => 3];
    
    foreach ($predictions as $prediction) {
        $clinical = json_decode($prediction['clinical_assessment'], true);
        $category = json_decode($prediction['category_prediction'], true);
        $type = json_decode($prediction['type_prediction'], true);
        $grade = json_decode($prediction['grade_prediction'], true);
        
        $urgency_scores[] = $urgency_mapping[$clinical['urgency']];
        $confidence_scores[] = $category['confidence'];
        $category_changes[] = $category['label'];
        $timestamps[] = $prediction['created_at'];
    }
    
    // Advanced analytics calculations
    $risk_analysis = calculateRiskAnalysis($urgency_scores, $timestamps);
    $improvement_metrics = calculateImprovementMetrics($urgency_scores, $confidence_scores);
    $accuracy_metrics = calculateAccuracyMetrics($predictions);
    $predictive_insights = generatePredictiveInsights($urgency_scores, $timestamps);
    $clinical_recommendations = generateAdvancedRecommendations($risk_analysis, $improvement_metrics);
    
    return [
        'risk' => $risk_analysis,
        'improvement' => $improvement_metrics,
        'accuracy' => $accuracy_metrics,
        'predictions' => $predictive_insights,
        'recommendations' => $clinical_recommendations,
        'statistical_summary' => calculateStatisticalSummary($urgency_scores, $confidence_scores)
    ];
}

function calculateRiskAnalysis($urgency_scores, $timestamps) {
    $current_risk = end($urgency_scores);
    $risk_trend = calculateTrend($urgency_scores);
    $volatility = calculateVolatility($urgency_scores);
    
    // Risk scoring algorithm
    $risk_score = ($current_risk * 40) + ($risk_trend * 30) + ($volatility * 30);
    
    // Determine risk level
    $risk_level = 'Low';
    if ($risk_score >= 80) $risk_level = 'High';
    elseif ($risk_score >= 60) $risk_level = 'Moderate';
    
    // Calculate time-based risk factors
    $time_intervals = [];
    for ($i = 1; $i < count($timestamps); $i++) {
        $interval = (strtotime($timestamps[$i]) - strtotime($timestamps[$i-1])) / (24 * 3600);
        $time_intervals[] = $interval;
    }
    
    $avg_interval = !empty($time_intervals) ? array_sum($time_intervals) / count($time_intervals) : 0;
    
    return [
        'level' => $risk_level,
        'score' => round($risk_score),
        'current_urgency' => $current_risk,
        'trend' => $risk_trend > 0.1 ? 'worsening' : ($risk_trend < -0.1 ? 'improving' : 'stable'),
        'volatility' => $volatility,
        'average_interval' => round($avg_interval),
        'nextReview' => calculateNextReviewDate($risk_level, $avg_interval)
    ];
}

function calculateImprovementMetrics($urgency_scores, $confidence_scores) {
    if (count($urgency_scores) < 2) {
        return [
            'rate' => 0,
            'direction' => 'insufficient_data',
            'consistency' => 0,
            'velocity' => 0
        ];
    }
    
    $improvement_rate = calculateLinearRegressionSlope($urgency_scores) * -100; // Negative slope = improvement
    $confidence_trend = calculateLinearRegressionSlope($confidence_scores) * 100;
    
    // Calculate improvement velocity (rate of change)
    $velocity = 0;
    if (count($urgency_scores) >= 3) {
        $recent_slope = calculateLinearRegressionSlope(array_slice($urgency_scores, -3));
        $overall_slope = calculateLinearRegressionSlope($urgency_scores);
        $velocity = ($recent_slope - $overall_slope) * 100;
    }
    
    // Consistency score (lower variance = more consistent)
    $consistency = 100 - (calculateVariance($urgency_scores) * 50);
    
    return [
        'rate' => round($improvement_rate, 2),
        'direction' => $improvement_rate > 5 ? 'improving' : ($improvement_rate < -5 ? 'deteriorating' : 'stable'),
        'confidence_trend' => round($confidence_trend, 2),
        'consistency' => max(0, min(100, round($consistency))),
        'velocity' => round($velocity, 2)
    ];
}

function calculateAccuracyMetrics($predictions) {
    $confidence_scores = [];
    $accuracy_estimates = [];
    
    foreach ($predictions as $prediction) {
        $category = json_decode($prediction['category_prediction'], true);
        $type = json_decode($prediction['type_prediction'], true);
        $grade = json_decode($prediction['grade_prediction'], true);
        
        $avg_confidence = ($category['confidence'] + $type['confidence'] + $grade['confidence']) / 3;
        $confidence_scores[] = $avg_confidence;
        
        // Estimate accuracy based on confidence consistency
        $confidence_variance = pow($category['confidence'] - $avg_confidence, 2) +
                              pow($type['confidence'] - $avg_confidence, 2) +
                              pow($grade['confidence'] - $avg_confidence, 2);
        
        $accuracy_estimates[] = $avg_confidence * (1 - $confidence_variance);
    }
    
    return [
        'average_confidence' => round(array_sum($confidence_scores) / count($confidence_scores) * 100, 2),
        'confidence_stability' => round((1 - calculateVariance($confidence_scores)) * 100, 2),
        'estimated_accuracy' => round(array_sum($accuracy_estimates) / count($accuracy_estimates) * 100, 2),
        'prediction_consistency' => calculatePredictionConsistency($predictions)
    ];
}

// Helper functions
function calculateLinearRegressionSlope($data) {
    $n = count($data);
    if ($n < 2) return 0;
    
    $sum_x = array_sum(array_keys($data));
    $sum_y = array_sum($data);
    $sum_xy = 0;
    $sum_xx = 0;
    
    foreach ($data as $i => $y) {
        $sum_xy += $i * $y;
        $sum_xx += $i * $i;
    }
    
    $denominator = $n * $sum_xx - $sum_x * $sum_x;
    return $denominator == 0 ? 0 : ($n * $sum_xy - $sum_x * $sum_y) / $denominator;
}

function calculateVariance($data) {
    $mean = array_sum($data) / count($data);
    $variance = array_sum(array_map(function($x) use ($mean) {
        return pow($x - $mean, 2);
    }, $data)) / count($data);
    return $variance;
}

function calculateTrend($data) {
    return calculateLinearRegressionSlope($data);
}

function calculateVolatility($data) {
    return sqrt(calculateVariance($data));
}

function calculateNextReviewDate($risk_level, $avg_interval) {
    $days_ahead = 7; // Default
    
    switch ($risk_level) {
        case 'High':
            $days_ahead = 3;
            break;
        case 'Moderate':
            $days_ahead = 7;
            break;
        case 'Low':
            $days_ahead = 14;
            break;
    }
    
    return date('M j, Y', strtotime("+{$days_ahead} days"));
}
?>
