<?php
require_once '../../config/database.php';
requireMedical();

if ($_POST) {
    $database = new Database();
    $db = $database->getConnection();
    
    $patient_id = $_POST['patient_id'];
    $medical_id = $_SESSION['user_id'];
    $notes = $_POST['notes'];
    
    // Verify patient belongs to this medical professional
    $query = "SELECT id FROM patients WHERE id = ? AND registered_by = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$patient_id, $medical_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Invalid patient selection']);
        exit;
    }
    
    // Handle file upload
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No image uploaded or upload error']);
        exit;
    }
    
    $upload_dir = '../../assets/uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, and PNG are allowed']);
        exit;
    }
    
    $filename = 'prediction_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
        exit;
    }
    
    // Make API call to Flask application
    $flask_url = 'http://127.0.0.1:5000/predict';
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $flask_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($filepath)
        ],
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    if ($http_code !== 200 || !$response) {
        // Clean up uploaded file
        unlink($filepath);
        echo json_encode(['success' => false, 'message' => 'Flask API is not available or returned an error']);
        exit;
    }
    
    $prediction_result = json_decode($response, true);
    
    if (!$prediction_result || isset($prediction_result['error'])) {
        // Clean up uploaded file
        unlink($filepath);
        $error_msg = isset($prediction_result['error']) ? $prediction_result['error'] : 'Invalid response from AI service';
        echo json_encode(['success' => false, 'message' => $error_msg]);
        exit;
    }
    
    // Save prediction to database
    $query = "INSERT INTO predictions (patient_id, medical_professional_id, image_filename, category_prediction, type_prediction, grade_prediction, clinical_assessment, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    $category_json = json_encode($prediction_result['predictions']['category']);
    $type_json = json_encode($prediction_result['predictions']['type']);
    $grade_json = json_encode($prediction_result['predictions']['grade']);
    $clinical_json = json_encode($prediction_result['clinical_assessment']);
    
    if ($stmt->execute([$patient_id, $medical_id, $filename, $category_json, $type_json, $grade_json, $clinical_json, $notes])) {
        echo json_encode(['success' => true, 'message' => 'Prediction completed successfully']);
    } else {
        // Clean up uploaded file
        unlink($filepath);
        echo json_encode(['success' => false, 'message' => 'Failed to save prediction to database']);
    }
}
?>
