<!-- Prediction Details Modal -->
<div class="modal fade" id="predictionDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-brain"></i> Detailed Prediction Analysis
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="predictionDetailsContent">
                <!-- Content loaded via AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printPredictionReport()">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Image Analysis Modal -->
<div class="modal fade" id="imageAnalysisModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-search-plus"></i> Advanced Image Analysis
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="image-viewer">
                            <img id="analysisImage" src="" alt="Analysis Image" class="img-fluid">
                            <div class="image-tools">
                                <button class="btn btn-sm btn-outline-primary" onclick="toggleImageFilters()">
                                    <i class="fas fa-adjust"></i> Filters
                                </button>
                                <button class="btn btn-sm btn-outline-success" onclick="enableAnnotations()">
                                    <i class="fas fa-pencil-alt"></i> Annotate
                                </button>
                                <button class="btn btn-sm btn-outline-info" onclick="measureDistance()">
                                    <i class="fas fa-ruler"></i> Measure
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="analysis-panel">
                            <h6>Image Properties</h6>
                            <div id="imageProperties">
                                <!-- Populated by JavaScript -->
                            </div>
                            
                            <h6 class="mt-3">AI Analysis</h6>
                            <div id="aiAnalysis">
                                <!-- Populated by JavaScript -->
                            </div>
                            
                            <h6 class="mt-3">Measurements</h6>
                            <div id="imageMeasurements">
                                <!-- Populated by JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Progress Report Modal -->
<div class="modal fade" id="progressReportModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-file-medical"></i> Comprehensive Progress Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="report-generation">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Report Type</label>
                            <select id="reportType" class="form-select">
                                <option value="summary">Executive Summary</option>
                                <option value="detailed">Detailed Analysis</option>
                                <option value="clinical">Clinical Report</option>
                                <option value="research">Research Data</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date Range</label>
                            <select id="dateRange" class="form-select">
                                <option value="all">All Time</option>
                                <option value="30">Last 30 Days</option>
                                <option value="90">Last 3 Months</option>
                                <option value="180">Last 6 Months</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="report-options mb-3">
                        <h6>Include in Report:</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeImages" checked>
                            <label class="form-check-label" for="includeImages">Prediction Images</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeCharts" checked>
                            <label class="form-check-label" for="includeCharts">Analysis Charts</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeRecommendations" checked>
                            <label class="form-check-label" for="includeRecommendations">Clinical Recommendations</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeStatistics">
                            <label class="form-check-label" for="includeStatistics">Statistical Analysis</label>
                        </div>
                    </div>
                </div>
                
                <div id="reportPreview" style="display: none;">
                    <!-- Report preview will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-info" onclick="previewReport()">
                    <i class="fas fa-eye"></i> Preview
                </button>
                <button type="button" class="btn btn-success" onclick="downloadReport()">
                    <i class="fas fa-download"></i> Download PDF
                </button>
                <button type="button" class="btn btn-primary" onclick="emailReport()">
                    <i class="fas fa-envelope"></i> Email Report
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Statistical Analysis Modal -->
<div class="modal fade" id="statisticalAnalysisModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="fas fa-calculator"></i> Advanced Statistical Analysis
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="statistics-dashboard">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Descriptive Statistics</h6>
                            <table class="table table-sm">
                                <tr><td>Mean Urgency:</td><td id="statMean">-</td></tr>
                                <tr><td>Median Urgency:</td><td id="statMedian">-</td></tr>
                                <tr><td>Standard Deviation:</td><td id="statStdDev">-</td></tr>
                                <tr><td>Variance:</td><td id="statVariance">-</td></tr>
                                <tr><td>Range:</td><td id="statRange">-</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Trend Analysis</h6>
                            <table class="table table-sm">
                                <tr><td>Linear Trend:</td><td id="trendLinear">-</td></tr>
                                <tr><td>Correlation (R²):</td><td id="trendCorrelation">-</td></tr>
                                <tr><td>Seasonality:</td><td id="trendSeasonality">-</td></tr>
                                <tr><td>Volatility:</td><td id="trendVolatility">-</td></tr>
                                <tr><td>Anomalies:</td><td id="trendAnomalies">-</td></tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6>Distribution Analysis</h6>
                            <canvas id="distributionChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="exportStatistics()">
                    <i class="fas fa-file-csv"></i> Export Data
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Modal-related JavaScript functions
function printPredictionReport() {
    const printWindow = window.open('', '_blank');
    const content = document.getElementById('predictionDetailsContent').innerHTML;
    
    printWindow.document.write(`
        <html>
        <head>
            <title>OptiVision Prediction Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; }
                .content { margin-top: 20px; }
                img { max-width: 100%; height: auto; }
                .no-print { display: none; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>OptiVision AI Prediction Report</h1>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
            </div>
            <div class="content">${content}</div>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.print();
}

function previewReport() {
    const reportType = document.getElementById('reportType').value;
    const dateRange = document.getElementById('dateRange').value;
    
    // Show loading
    document.getElementById('reportPreview').style.display = 'block';
    document.getElementById('reportPreview').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Generating preview...</div>';
    
    // Generate report via AJAX
    $.ajax({
        url: 'ajax/generate_report_preview.php',
        method: 'POST',
        data: {
            patient_id: currentPatientId,
            report_type: reportType,
            date_range: dateRange,
            include_images: document.getElementById('includeImages').checked,
            include_charts: document.getElementById('includeCharts').checked,
            include_recommendations: document.getElementById('includeRecommendations').checked,
            include_statistics: document.getElementById('includeStatistics').checked
        },
        success: function(response) {
            document.getElementById('reportPreview').innerHTML = response;
        },
        error: function() {
            document.getElementById('reportPreview').innerHTML = '<div class="alert alert-danger">Failed to generate preview</div>';
        }
    });
}

function downloadReport() {
    if (!currentPatientId) {
        showAlert('Please select a patient first', 'warning');
        return;
    }
    
    const reportType = document.getElementById('reportType').value;
    const dateRange = document.getElementById('dateRange').value;
    
    const downloadUrl = `ajax/download_report.php?patient_id=${currentPatientId}&type=${reportType}&range=${dateRange}`;
    window.open(downloadUrl, '_blank');
}

function emailReport() {
    // Implementation for email functionality
    showAlert('Email functionality will be implemented based on your email service provider', 'info');
}

function exportStatistics() {
    if (!currentPatientId) {
        showAlert('Please select a patient first', 'warning');
        return;
    }
    
    const exportUrl = `ajax/export_statistics.php?patient_id=${currentPatientId}`;
    window.open(exportUrl, '_blank');
}
</script>
