<?php
require_once '../../config/database.php';
requireMedical();

if ($_POST && isset($_POST['first_prediction']) && isset($_POST['second_prediction'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $first_id = $_POST['first_prediction'];
    $second_id = $_POST['second_prediction'];
    $medical_id = $_SESSION['user_id'];
    
    // Get both predictions
    $query = "SELECT p.*, pt.full_name as patient_name 
              FROM predictions p 
              JOIN patients pt ON p.patient_id = pt.id 
              WHERE p.id IN (?, ?) AND p.medical_professional_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$first_id, $second_id, $medical_id]);
    $predictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($predictions) !== 2) {
        echo json_encode(['success' => false, 'message' => 'Invalid prediction IDs']);
        exit;
    }
    
    // Organize predictions by ID
    $first = null;
    $second = null;
    foreach ($predictions as $pred) {
        if ($pred['id'] == $first_id) $first = $pred;
        if ($pred['id'] == $second_id) $second = $pred;
    }
    
    // Parse JSON data
    $first_clinical = json_decode($first['clinical_assessment'], true);
    $first_category = json_decode($first['category_prediction'], true);
    $first_type = json_decode($first['type_prediction'], true);
    $first_grade = json_decode($first['grade_prediction'], true);
    
    $second_clinical = json_decode($second['clinical_assessment'], true);
    $second_category = json_decode($second['category_prediction'], true);
    $second_type = json_decode($second['type_prediction'], true);
    $second_grade = json_decode($second['grade_prediction'], true);
    
    // Calculate comparison metrics
    $comparison = calculateComparisonMetrics($first, $second);
    
    // Generate analysis HTML
    $analysis_html = generateComparisonAnalysisHTML($comparison, $first, $second);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'first' => $first,
            'second' => $second,
            'comparison' => $comparison,
            'analysis' => $analysis_html
        ]
    ]);
}

function calculateComparisonMetrics($first, $second) {
    $first_clinical = json_decode($first['clinical_assessment'], true);
    $second_clinical = json_decode($second['clinical_assessment'], true);
    $first_category = json_decode($first['category_prediction'], true);
    $second_category = json_decode($second['category_prediction'], true);
    
    $urgency_mapping = ['LOW' => 1, 'MODERATE' => 2, 'HIGH' => 3];
    
    $time_diff = strtotime($second['created_at']) - strtotime($first['created_at']);
    $days_diff = floor($time_diff / (24 * 3600));
    
    $urgency_change = $urgency_mapping[$second_clinical['urgency']] - $urgency_mapping[$first_clinical['urgency']];
    $confidence_change = ($second_category['confidence'] - $first_category['confidence']) * 100;
    
    return [
        'time_interval_days' => $days_diff,
        'urgency_change' => $urgency_change,
        'confidence_change' => round($confidence_change, 2),
        'category_changed' => $first_category['label'] !== $second_category['label'],
        'recommendation_changed' => $first_clinical['recommendation'] !== $second_clinical['recommendation'],
        'improvement_direction' => $urgency_change < 0 ? 'improved' : ($urgency_change > 0 ? 'worsened' : 'stable')
    ];
}

function generateComparisonAnalysisHTML($comparison, $first, $second) {
    $html = '<div class="comparison-analysis">';
    
    // Time interval analysis
    $html .= '<div class="analysis-section">';
    $html .= '<h6><i class="fas fa-clock"></i> Time Analysis</h6>';
    $html .= '<p>Time between predictions: <strong>' . $comparison['time_interval_days'] . ' days</strong></p>';
    
    if ($comparison['time_interval_days'] > 30) {
        $html .= '<div class="alert alert-info">Long interval between assessments - consider more frequent monitoring.</div>';
    }
    $html .= '</div>';
    
    // Clinical progression analysis
    $html .= '<div class="analysis-section">';
    $html .= '<h6><i class="fas fa-chart-line"></i> Clinical Progression</h6>';
    
    switch ($comparison['improvement_direction']) {
        case 'improved':
            $html .= '<div class="alert alert-success">';
            $html .= '<i class="fas fa-arrow-down"></i> <strong>Condition Improved</strong><br>';
            $html .= 'Patient shows positive clinical progression. Current treatment appears effective.';
            $html .= '</div>';
            break;
        case 'worsened':
            $html .= '<div class="alert alert-danger">';
            $html .= '<i class="fas fa-arrow-up"></i> <strong>Condition Deteriorated</strong><br>';
            $html .= 'Patient condition has worsened. Immediate review of treatment plan recommended.';
            $html .= '</div>';
            break;
        default:
            $html .= '<div class="alert alert-secondary">';
            $html .= '<i class="fas fa-minus"></i> <strong>Stable Condition</strong><br>';
            $html .= 'No significant change in condition. Continue current monitoring schedule.';
            $html .= '</div>';
    }
    $html .= '</div>';
    
    // Confidence analysis
    $html .= '<div class="analysis-section">';
    $html .= '<h6><i class="fas fa-percentage"></i> Prediction Confidence</h6>';
    $html .= '<p>Confidence change: <strong>' . ($comparison['confidence_change'] > 0 ? '+' : '') . $comparison['confidence_change'] . '%</strong></p>';
    
    if (abs($comparison['confidence_change']) > 15) {
        $html .= '<div class="alert alert-warning">Significant confidence change detected. Consider additional diagnostic evaluation.</div>';
    }
    $html .= '</div>';
    
    // Treatment recommendations
    $html .= '<div class="analysis-section">';
    $html .= '<h6><i class="fas fa-stethoscope"></i> Clinical Recommendations</h6>';
    
    if ($comparison['improvement_direction'] === 'worsened') {
        $html .= '<ul>';
        $html .= '<li>Immediate treatment plan review</li>';
        $html .= '<li>Consider specialist referral</li>';
        $html .= '<li>Increase monitoring frequency</li>';
        $html .= '<li>Patient compliance assessment</li>';
        $html .= '</ul>';
    } elseif ($comparison['improvement_direction'] === 'improved') {
        $html .= '<ul>';
        $html .= '<li>Continue current treatment regimen</li>';
        $html .= '<li>Maintain regular follow-up schedule</li>';
        $html .= '<li>Patient education on treatment compliance</li>';
        $html .= '</ul>';
    } else {
        $html .= '<ul>';
        $html .= '<li>Continue monitoring</li>';
        $html .= '<li>Consider treatment optimization</li>';
        $html .= '<li>Assess for underlying factors</li>';
        $html .= '</ul>';
    }
    $html .= '</div>';
    
    $html .= '</div>';
    
    return $html;
}
?>
