// Progress Tracking JavaScript Functions

// Global variables
let currentPatientId = null;
let comparisonMode = 'timeline';

// Initialize progress tracking
$(document).ready(function() {
    initializeProgressTracking();
});

function initializeProgressTracking() {
    // Initialize data tables
    if ($('#predictionsTable').length) {
        $('#predictionsTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 10,
            responsive: true,
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    }
    
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Setup event listeners
    setupEventListeners();
}

function setupEventListeners() {
    // Patient selection change
    $('#patientSelect').on('change', function() {
        currentPatientId = $(this).val();
        if (currentPatientId) {
            loadPatientProgress(currentPatientId);
        }
    });
    
    // Mode switching
    $('.mode-btn').on('click', function() {
        comparisonMode = $(this).data('mode');
        $('.mode-btn').removeClass('active');
        $(this).addClass('active');
        switchViewMode(comparisonMode);
    });
}

// Patient Progress Loading
function loadPatientProgress(patientId) {
    showLoadingOverlay();
    
    $.ajax({
        url: 'ajax/get_patient_progress.php',
        method: 'POST',
        data: { patient_id: patientId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                updateProgressDisplay(response.data);
            } else {
                showAlert('Error loading patient progress: ' + response.message, 'danger');
            }
        },
        error: function() {
            showAlert('Failed to load patient progress', 'danger');
        },
        complete: function() {
            hideLoadingOverlay();
        }
    });
}

// View Mode Switching
function switchViewMode(mode) {
    $('.view-content').hide();
    $('#' + mode + 'View').show();
    
    switch(mode) {
        case 'timeline':
            initializeTimelineCharts();
            break;
        case 'comparison':
            initializeImageComparison();
            break;
        case 'analytics':
            initializeAnalyticsView();
            break;
    }
}

// Timeline Functions
function initializeTimelineCharts() {
    // Implementation already in PHP template
}

// Image Comparison Functions
function initializeImageComparison() {
    selectedForComparison = [];
    $('.prediction-thumbnail').removeClass('selected');
}

function selectImageForComparison(predictionId, imageElement) {
    if (selectedForComparison.length >= 2) {
        // Reset if already have 2 selected
        selectedForComparison = [];
        $('.prediction-thumbnail').removeClass('selected');
    }
    
    if (!selectedForComparison.includes(predictionId)) {
        selectedForComparison.push(predictionId);
        $(imageElement).parent().addClass('selected');
        
        if (selectedForComparison.length === 2) {
            performImageComparison();
        }
    }
}

function performImageComparison() {
    if (selectedForComparison.length !== 2) return;
    
    const firstId = selectedForComparison[0];
    const secondId = selectedForComparison[1];
    
    $.ajax({
        url: 'ajax/compare_predictions.php',
        method: 'POST',
        data: { 
            first_prediction: firstId, 
            second_prediction: secondId 
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                displayComparisonResults(response.data);
            } else {
                showAlert('Error comparing predictions: ' + response.message, 'danger');
            }
        },
        error: function() {
            showAlert('Failed to compare predictions', 'danger');
        }
    });
}

function displayComparisonResults(data) {
    $('#comparisonResult').show();
    
    // Update comparison panels
    updateComparisonPanel('first', data.first);
    updateComparisonPanel('second', data.second);
    
    // Update analysis
    $('#comparisonAnalysis').html(data.analysis);
    
    // Scroll to results
    $('#comparisonResult')[0].scrollIntoView({ behavior: 'smooth' });
}

// Analytics Functions
function initializeAnalyticsView() {
    // Initialize advanced charts and analytics
    loadAnalyticsData();
}

function loadAnalyticsData() {
    if (!currentPatientId) return;
    
    $.ajax({
        url: 'ajax/get_analytics_data.php',
        method: 'POST',
        data: { patient_id: currentPatientId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                updateAnalyticsDisplay(response.data);
            }
        }
    });
}

function updateAnalyticsDisplay(data) {
    // Update risk assessment
    updateRiskAssessment(data.risk);
    
    // Update improvement metrics
    updateImprovementMetrics(data.improvement);
    
    // Update prediction accuracy
    updateAccuracyMetrics(data.accuracy);
    
    // Update recommendations
    updateRecommendations(data.recommendations);
}

// Prediction Detail Functions
function viewPredictionDetails(predictionId) {
    $.ajax({
        url: 'ajax/get_prediction_details.php',
        method: 'POST',
        data: { prediction_id: predictionId },
        success: function(response) {
            $('#predictionDetailsModal .modal-body').html(response);
            $('#predictionDetailsModal').modal('show');
        }
    });
}

function comparePredictions(firstId, secondId) {
    selectedForComparison = [firstId, secondId];
    performImageComparison();
    
    // Switch to comparison mode
    $('a[href="?mode=comparison"]').click();
}

// Export Functions
function exportData() {
    if (!currentPatientId) {
        showAlert('Please select a patient first', 'warning');
        return;
    }
    
    const exportUrl = `ajax/export_progress.php?patient_id=${currentPatientId}&format=csv`;
    window.open(exportUrl, '_blank');
}

function generateReport() {
    if (!currentPatientId) {
        showAlert('Please select a patient first', 'warning');
        return;
    }
    
    showLoadingOverlay();
    
    $.ajax({
        url: 'ajax/generate_report.php',
        method: 'POST',
        data: { 
            patient_id: currentPatientId,
            mode: comparisonMode 
        },
        success: function(response) {
            // Open report in new window
            const reportWindow = window.open('', '_blank');
            reportWindow.document.write(response);
        },
        complete: function() {
            hideLoadingOverlay();
        }
    });
}

// Image Modal Functions
function showImageModal(imagePath) {
    const modal = `
        <div class="modal fade" id="imageModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Prediction Image</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img src="../assets/uploads/${imagePath}" class="img-fluid" alt="Prediction Image">
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('body').append(modal);
    $('#imageModal').modal('show');
    
    $('#imageModal').on('hidden.bs.modal', function() {
        $(this).remove();
    });
}

// Utility Functions
function showLoadingOverlay() {
    if ($('.loading-overlay').length === 0) {
        $('body').append(`
            <div class="loading-overlay">
                <div class="loading-spinner"></div>
            </div>
        `);
    }
}

function hideLoadingOverlay() {
    $('.loading-overlay').remove();
}

function showAlert(message, type = 'info') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('.container-fluid').prepend(alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        $('.alert').first().fadeOut();
    }, 5000);
}

// Risk Assessment Updates
function updateRiskAssessment(riskData) {
    const riskLevel = riskData.level;
    const riskScore = riskData.score;
    
    // Update risk gauge
    $('.risk-gauge .progress-bar')
        .css('width', `${riskScore}%`)
        .removeClass('bg-success bg-warning bg-danger')
        .addClass(riskLevel === 'High' ? 'bg-danger' : (riskLevel === 'Moderate' ? 'bg-warning' : 'bg-success'));
    
    // Update risk indicators
    $('.risk-indicators').html(`
        <div class="risk-item">
            <strong>Current Level:</strong>
            <span class="badge bg-${riskLevel.toLowerCase()}">${riskLevel}</span>
        </div>
        <div class="risk-item">
            <strong>Trend:</strong>
            <span class="text-${riskData.trend === 'improving' ? 'success' : (riskData.trend === 'worsening' ? 'danger' : 'muted')}">${riskData.trend}</span>
        </div>
        <div class="risk-item">
            <strong>Next Review:</strong>
            <span>${riskData.nextReview}</span>
        </div>
    `);
}

// Chart Update Functions
function updateProgressCharts(chartData) {
    // Update existing charts with new data
    Object.keys(chartData).forEach(chartId => {
        const chart = Chart.getChart(chartId);
        if (chart) {
            chart.data = chartData[chartId];
            chart.update();
        }
    });
}

// Advanced Analytics Functions
function calculateTrends(data) {
    // Implement trend calculation algorithms
    const trends = {
        urgency: calculateUrgencyTrend(data.urgency),
        confidence: calculateConfidenceTrend(data.confidence),
        improvement: calculateImprovementRate(data.timeline)
    };
    
    return trends;
}

function calculateUrgencyTrend(urgencyData) {
    if (urgencyData.length < 2) return 'insufficient_data';
    
    const recent = urgencyData.slice(-3);
    const previous = urgencyData.slice(-6, -3);
    
    const recentAvg = recent.reduce((a, b) => a + b, 0) / recent.length;
    const previousAvg = previous.reduce((a, b) => a + b, 0) / previous.length;
    
    if (recentAvg < previousAvg - 0.3) return 'improving';
    if (recentAvg > previousAvg + 0.3) return 'worsening';
    return 'stable';
}

function calculateConfidenceTrend(confidenceData) {
    if (confidenceData.length < 2) return 'insufficient_data';
    
    const slope = calculateLinearRegressionSlope(confidenceData);
    
    if (slope > 0.05) return 'increasing';
    if (slope < -0.05) return 'decreasing';
    return 'stable';
}

function calculateLinearRegressionSlope(data) {
    const n = data.length;
    const sumX = data.reduce((sum, _, i) => sum + i, 0);
    const sumY = data.reduce((sum, y) => sum + y, 0);
    const sumXY = data.reduce((sum, y, i) => sum + i * y, 0);
    const sumXX = data.reduce((sum, _, i) => sum + i * i, 0);
    
    return (n * sumXY - sumX * sumY) / (n * sumXX - sumX * sumX);
}

// Clinical Decision Support (continued)
function generateClinicalRecommendations(analysisData) {
    const recommendations = [];
    
    // Risk-based recommendations
    if (analysisData.risk_level === 'High') {
        recommendations.push({
            priority: 'urgent',
            icon: 'fas fa-exclamation-triangle text-danger',
            title: 'Immediate Action Required',
            description: 'High-risk condition detected. Immediate specialist consultation recommended.',
            actions: ['Schedule urgent ophthalmology referral', 'Consider emergency treatment', 'Increase monitoring frequency']
        });
    }
    
    // Trend-based recommendations
    if (analysisData.trend === 'worsening') {
        recommendations.push({
            priority: 'important',
            icon: 'fas fa-chart-line text-warning',
            title: 'Treatment Review Needed',
            description: 'Condition showing deterioration. Current treatment plan needs reassessment.',
            actions: ['Review current medications', 'Consider alternative treatments', 'Increase follow-up frequency']
        });
    }
    
    // Improvement recommendations
    if (analysisData.improvement_rate > 20) {
        recommendations.push({
            priority: 'info',
            icon: 'fas fa-check-circle text-success',
            title: 'Excellent Progress',
            description: 'Patient showing significant improvement. Continue current treatment.',
            actions: ['Maintain current regimen', 'Standard follow-up schedule', 'Patient education on compliance']
        });
    }
    
    return recommendations;
}

// Advanced Analytics Functions
function performStatisticalAnalysis(data) {
    const stats = {
        mean: calculateMean(data),
        median: calculateMedian(data),
        standardDeviation: calculateStandardDeviation(data),
        variance: calculateVariance(data),
        trend: calculateTrendDirection(data),
        correlation: calculateCorrelation(data.urgency, data.confidence),
        predictiveScore: calculatePredictiveScore(data)
    };
    
    return stats;
}

function calculateMean(arr) {
    return arr.reduce((sum, val) => sum + val, 0) / arr.length;
}

function calculateMedian(arr) {
    const sorted = [...arr].sort((a, b) => a - b);
    const mid = Math.floor(sorted.length / 2);
    return sorted.length % 2 === 0 ? (sorted[mid - 1] + sorted[mid]) / 2 : sorted[mid];
}

function calculateStandardDeviation(arr) {
    const mean = calculateMean(arr);
    const variance = arr.reduce((sum, val) => sum + Math.pow(val - mean, 2), 0) / arr.length;
    return Math.sqrt(variance);
}

function calculateVariance(arr) {
    const mean = calculateMean(arr);
    return arr.reduce((sum, val) => sum + Math.pow(val - mean, 2), 0) / arr.length;
}

function calculateTrendDirection(data) {
    if (data.length < 3) return 'insufficient_data';
    
    const recent = data.slice(-3);
    const previous = data.slice(-6, -3);
    
    const recentTrend = calculateLinearRegressionSlope(recent);
    const overallTrend = calculateLinearRegressionSlope(data);
    
    if (recentTrend > 0.1) return 'strongly_improving';
    if (recentTrend > 0.05) return 'improving';
    if (recentTrend < -0.1) return 'strongly_deteriorating';
    if (recentTrend < -0.05) return 'deteriorating';
    return 'stable';
}

function calculateCorrelation(x, y) {
    const n = x.length;
    const sumX = x.reduce((a, b) => a + b, 0);
    const sumY = y.reduce((a, b) => a + b, 0);
    const sumXY = x.reduce((sum, xi, i) => sum + xi * y[i], 0);
    const sumXX = x.reduce((sum, xi) => sum + xi * xi, 0);
    const sumYY = y.reduce((sum, yi) => sum + yi * yi, 0);
    
    const numerator = n * sumXY - sumX * sumY;
    const denominator = Math.sqrt((n * sumXX - sumX * sumX) * (n * sumYY - sumY * sumY));
    
    return denominator === 0 ? 0 : numerator / denominator;
}

function calculatePredictiveScore(data) {
    // Advanced predictive scoring based on multiple factors
    const weights = {
        urgency_trend: 0.3,
        confidence_consistency: 0.2,
        improvement_rate: 0.25,
        prediction_accuracy: 0.15,
        treatment_compliance: 0.1
    };
    
    const scores = {
        urgency_trend: calculateUrgencyTrendScore(data.urgency),
        confidence_consistency: calculateConfidenceConsistency(data.confidence),
        improvement_rate: normalizeImprovementRate(data.improvement_rate),
        prediction_accuracy: calculatePredictionAccuracy(data),
        treatment_compliance: estimateComplianceScore(data.progress_notes)
    };
    
    let totalScore = 0;
    for (const factor in weights) {
        totalScore += weights[factor] * (scores[factor] || 0);
    }
    
    return Math.max(0, Math.min(100, totalScore * 100));
}

// Machine Learning-inspired Functions
function detectAnomalies(data) {
    const anomalies = [];
    const threshold = calculateOutlierThreshold(data);
    
    data.forEach((point, index) => {
        if (isOutlier(point, data, threshold)) {
            anomalies.push({
                index: index,
                value: point,
                severity: calculateAnomalySeverity(point, data),
                timestamp: data.timestamps[index],
                recommendation: generateAnomalyRecommendation(point, data)
            });
        }
    });
    
    return anomalies;
}

function calculateOutlierThreshold(data) {
    const mean = calculateMean(data);
    const stdDev = calculateStandardDeviation(data);
    return {
        upper: mean + (2 * stdDev),
        lower: mean - (2 * stdDev)
    };
}

function isOutlier(value, data, threshold) {
    return value > threshold.upper || value < threshold.lower;
}

function calculateAnomalySeverity(value, data) {
    const mean = calculateMean(data);
    const stdDev = calculateStandardDeviation(data);
    const zScore = Math.abs((value - mean) / stdDev);
    
    if (zScore > 3) return 'critical';
    if (zScore > 2) return 'high';
    if (zScore > 1.5) return 'moderate';
    return 'low';
}

// Predictive Modeling Functions
function buildProgressPredictionModel(historicalData) {
    // Simple linear regression for progress prediction
    const model = {
        slope: calculateLinearRegressionSlope(historicalData),
        intercept: calculateLinearRegressionIntercept(historicalData),
        r_squared: calculateRSquared(historicalData),
        confidence_interval: calculateConfidenceInterval(historicalData)
    };
    
    return model;
}

function predictFutureProgress(model, timeHorizon) {
    const predictions = [];
    const currentTime = Date.now();
    
    for (let i = 1; i <= timeHorizon; i++) {
        const futureTime = currentTime + (i * 24 * 60 * 60 * 1000); // i days ahead
        const predictedValue = model.slope * i + model.intercept;
        
        predictions.push({
            date: new Date(futureTime),
            predicted_urgency: Math.max(1, Math.min(3, predictedValue)),
            confidence: model.r_squared,
            confidence_interval: {
                lower: predictedValue - model.confidence_interval,
                upper: predictedValue + model.confidence_interval
            }
        });
    }
    
    return predictions;
}
