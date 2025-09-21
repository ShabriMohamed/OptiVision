<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-images"></i> Side-by-Side Image Comparison</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Select First Prediction:</label>
                        <select id="firstPrediction" class="form-select">
                            <option value="">Choose prediction...</option>
                            <?php foreach ($predictions_data as $prediction): ?>
                                <option value="<?php echo $prediction['id']; ?>">
                                    <?php echo date('M j, Y H:i', strtotime($prediction['created_at'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Select Second Prediction:</label>
                        <select id="secondPrediction" class="form-select">
                            <option value="">Choose prediction...</option>
                            <?php foreach ($predictions_data as $prediction): ?>
                                <option value="<?php echo $prediction['id']; ?>">
                                    <?php echo date('M j, Y H:i', strtotime($prediction['created_at'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div id="comparisonResult" style="display: none;">
                    <div class="row">
                        <!-- First Image -->
                        <div class="col-md-6">
                            <div class="comparison-panel">
                                <div class="comparison-header">
                                    <h6 id="firstPredictionDate"></h6>
                                </div>
                                <div class="image-container">
                                    <img id="firstImage" class="comparison-image" src="" alt="First Prediction">
                                    
                                </div>
                                <div class="prediction-details" id="firstDetails">
                                    <!-- Details will be populated by JavaScript -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Second Image -->
                        <div class="col-md-6">
                            <div class="comparison-panel">
                                <div class="comparison-header">
                                    <h6 id="secondPredictionDate"></h6>
                                </div>
                                <div class="image-container">
                                    <img id="secondImage" class="comparison-image" src="" alt="Second Prediction">
                                   
                                </div>
                                <div class="prediction-details" id="secondDetails">
                                    <!-- Details will be populated by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Comparison Analysis -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6><i class="fas fa-analytics"></i> Comparison Analysis</h6>
                                </div>
                                <div class="card-body" id="comparisonAnalysis">
                                    <!-- Analysis will be populated by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Grid for Quick Selection -->
<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-th"></i> All Predictions - Quick Select</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach ($predictions_data as $prediction): 
                $clinical = json_decode($prediction['clinical_assessment'], true);
            ?>
                <div class="col-md-2 mb-3">
                    <div class="prediction-thumbnail" 
                         onclick="selectForComparison(<?php echo $prediction['id']; ?>)"
                         data-prediction-id="<?php echo $prediction['id']; ?>">
                        <img src="../assets/uploads/<?php echo $prediction['image_filename']; ?>" 
                             class="thumbnail-image" 
                             alt="Prediction <?php echo date('M j', strtotime($prediction['created_at'])); ?>">
                        <div class="thumbnail-info">
                            <small><?php echo date('M j', strtotime($prediction['created_at'])); ?></small><br>
                            <span class="urgency-badge urgency-<?php echo strtolower($clinical['urgency']); ?>">
                                <?php echo $clinical['urgency']; ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
// Store all prediction data for JavaScript access
const predictionsData = <?php echo json_encode($predictions_data); ?>;

let selectedForComparison = [];

function selectForComparison(predictionId) {
    if (selectedForComparison.length < 2 && !selectedForComparison.includes(predictionId)) {
        selectedForComparison.push(predictionId);
        
        // Update UI
        const thumbnail = document.querySelector(`[data-prediction-id="${predictionId}"]`);
        thumbnail.classList.add('selected');
        
        // Update dropdowns
        if (selectedForComparison.length === 1) {
            document.getElementById('firstPrediction').value = predictionId;
        } else if (selectedForComparison.length === 2) {
            document.getElementById('secondPrediction').value = predictionId;
            performComparison();
        }
    } else if (selectedForComparison.includes(predictionId)) {
        // Deselect
        selectedForComparison = selectedForComparison.filter(id => id !== predictionId);
        const thumbnail = document.querySelector(`[data-prediction-id="${predictionId}"]`);
        thumbnail.classList.remove('selected');
    }
}

document.getElementById('firstPrediction').addEventListener('change', function() {
    selectedForComparison[0] = this.value;
    if (selectedForComparison.length === 2 && selectedForComparison[1]) {
        performComparison();
    }
});

document.getElementById('secondPrediction').addEventListener('change', function() {
    selectedForComparison[1] = this.value;
    if (selectedForComparison.length === 2 && selectedForComparison[0]) {
        performComparison();
    }
});

function performComparison() {
    if (selectedForComparison.length !== 2) return;
    
    const first = predictionsData.find(p => p.id == selectedForComparison[0]);
    const second = predictionsData.find(p => p.id == selectedForComparison[1]);
    
    if (!first || !second) return;
    
    // Show comparison result
    document.getElementById('comparisonResult').style.display = 'block';
    
    // Update images and details
    updateComparisonPanel('first', first);
    updateComparisonPanel('second', second);
    
    // Generate comparison analysis
    generateComparisonAnalysis(first, second);
}

function updateComparisonPanel(position, prediction) {
    const clinical = JSON.parse(prediction.clinical_assessment);
    const category = JSON.parse(prediction.category_prediction);
    const type = JSON.parse(prediction.type_prediction);
    const grade = JSON.parse(prediction.grade_prediction);
    
    // Update date
    document.getElementById(`${position}PredictionDate`).textContent = 
        new Date(prediction.created_at).toLocaleString();
    
    // Update image
    document.getElementById(`${position}Image`).src = 
        `../assets/uploads/${prediction.image_filename}`;
    
    // Update details
    const detailsHtml = `
        <div class="prediction-metric">
            <strong>Category:</strong> ${category.label}<br>
            <small>Confidence: ${(category.confidence * 100).toFixed(1)}%</small>
        </div>
        <div class="prediction-metric">
            <strong>Type:</strong> ${type.label}<br>
            <small>Confidence: ${(type.confidence * 100).toFixed(1)}%</small>
        </div>
        <div class="prediction-metric">
            <strong>Grade:</strong> ${grade.label}<br>
            <small>Confidence: ${(grade.confidence * 100).toFixed(1)}%</small>
        </div>
        <div class="prediction-metric">
            <strong>Urgency:</strong> 
            <span class="urgency-badge urgency-${clinical.urgency.toLowerCase()}">
                ${clinical.urgency}
            </span>
        </div>
        <div class="prediction-metric">
            <strong>Recommendation:</strong><br>
            <small>${clinical.recommendation}</small>
        </div>
    `;
    
    document.getElementById(`${position}Details`).innerHTML = detailsHtml;
}

function generateComparisonAnalysis(first, second) {
    const firstClinical = JSON.parse(first.clinical_assessment);
    const secondClinical = JSON.parse(second.clinical_assessment);
    const firstCategory = JSON.parse(first.category_prediction);
    const secondCategory = JSON.parse(second.category_prediction);
    
    const urgencyMapping = {'LOW': 1, 'MODERATE': 2, 'HIGH': 3};
    const firstUrgency = urgencyMapping[firstClinical.urgency];
    const secondUrgency = urgencyMapping[secondClinical.urgency];
    
    let analysisHtml = '<div class="row">';
    
    // Time difference
    const timeDiff = new Date(second.created_at) - new Date(first.created_at);
    const daysDiff = Math.floor(timeDiff / (1000 * 60 * 60 * 24));
    
    analysisHtml += `
        <div class="col-md-3">
            <div class="analysis-metric">
                <h6>Time Interval</h6>
                <strong>${daysDiff} days</strong>
            </div>
        </div>
    `;
    
    // Urgency change
    let urgencyChange = 'No Change';
    let urgencyIcon = 'fas fa-minus text-muted';
    if (secondUrgency < firstUrgency) {
        urgencyChange = 'Improved';
        urgencyIcon = 'fas fa-arrow-down text-success';
    } else if (secondUrgency > firstUrgency) {
        urgencyChange = 'Worsened';
        urgencyIcon = 'fas fa-arrow-up text-danger';
    }
    
    analysisHtml += `
        <div class="col-md-3">
            <div class="analysis-metric">
                <h6>Urgency Change</h6>
                <i class="${urgencyIcon}"></i> <strong>${urgencyChange}</strong>
            </div>
        </div>
    `;
    
    // Confidence change
    const confidenceChange = ((secondCategory.confidence - firstCategory.confidence) * 100).toFixed(1);
    const confidenceIcon = confidenceChange > 0 ? 'fas fa-arrow-up text-success' : 'fas fa-arrow-down text-danger';
    
    analysisHtml += `
        <div class="col-md-3">
            <div class="analysis-metric">
                <h6>Confidence Change</h6>
                <i class="${confidenceIcon}"></i> <strong>${confidenceChange}%</strong>
            </div>
        </div>
    `;
    
    // Clinical recommendation
    const recommendationChanged = firstClinical.recommendation !== secondClinical.recommendation;
    analysisHtml += `
        <div class="col-md-3">
            <div class="analysis-metric">
                <h6>Treatment Plan</h6>
                <strong>${recommendationChanged ? 'Modified' : 'Unchanged'}</strong>
            </div>
        </div>
    `;
    
    analysisHtml += '</div>';
    
    // Add clinical insights
    analysisHtml += `
        <div class="mt-3">
            <h6>Clinical Insights:</h6>
            <ul>
    `;
    
    if (urgencyChange === 'Improved') {
        analysisHtml += '<li class="text-success">Patient condition shows positive improvement over time.</li>';
    } else if (urgencyChange === 'Worsened') {
        analysisHtml += '<li class="text-danger">Patient condition requires immediate attention - deterioration detected.</li>';
    }
    
    if (Math.abs(parseFloat(confidenceChange)) > 10) {
        analysisHtml += `<li>Significant change in prediction confidence (${confidenceChange}%) - consider additional evaluation.</li>`;
    }
    
    if (daysDiff > 30) {
        analysisHtml += '<li class="text-info">Long interval between predictions - regular monitoring recommended.</li>';
    }
    
    analysisHtml += '</ul></div>';
    
    document.getElementById('comparisonAnalysis').innerHTML = analysisHtml;
}
</script>
