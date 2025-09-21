<?php
require_once '../../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Get search parameters
$search = $_GET['search'] ?? '';
$medical_filter = $_GET['medical_filter'] ?? '';
$age_range = $_GET['age_range'] ?? '';
$gender_filter = $_GET['gender'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(p.full_name LIKE ? OR p.patient_id LIKE ? OR p.phone LIKE ? OR p.email LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if ($medical_filter) {
    $where_conditions[] = "p.registered_by = ?";
    $params[] = $medical_filter;
}

if ($gender_filter) {
    $where_conditions[] = "p.gender = ?";
    $params[] = $gender_filter;
}

if ($age_range) {
    switch ($age_range) {
        case '0-18':
            $where_conditions[] = "p.age BETWEEN 0 AND 18";
            break;
        case '19-35':
            $where_conditions[] = "p.age BETWEEN 19 AND 35";
            break;
        case '36-55':
            $where_conditions[] = "p.age BETWEEN 36 AND 55";
            break;
        case '56+':
            $where_conditions[] = "p.age >= 56";
            break;
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get patients for export
$query = "SELECT p.patient_id, p.full_name, p.age, p.gender, p.phone, p.email, p.address, 
          p.medical_history, mp.full_name as medical_professional_name, mp.specialization,
          p.created_at, p.updated_at,
          (SELECT COUNT(*) FROM predictions WHERE patient_id = p.id) as prediction_count,
          (SELECT COUNT(*) FROM patient_progress WHERE patient_id = p.id) as progress_count
          FROM patients p 
          LEFT JOIN medical_professionals mp ON p.registered_by = mp.id 
          {$where_clause}
          ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers for CSV download
$filename = 'patients_export_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Create file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add CSV headers
$headers = [
    'Patient ID',
    'Full Name', 
    'Age',
    'Gender',
    'Phone',
    'Email',
    'Address',
    'Medical Professional',
    'Specialization',
    'Predictions Count',
    'Progress Notes Count',
    'Medical History',
    'Registration Date',
    'Last Updated'
];

fputcsv($output, $headers);

// Add patient data
foreach ($patients as $patient) {
    $row = [
        $patient['patient_id'],
        $patient['full_name'],
        $patient['age'],
        ucfirst($patient['gender']),
        $patient['phone'] ?: 'N/A',
        $patient['email'] ?: 'N/A',
        str_replace(["\r", "\n"], ' ', $patient['address'] ?: 'N/A'),
        $patient['medical_professional_name'] ?: 'Unassigned',
        $patient['specialization'] ?: 'General',
        $patient['prediction_count'],
        $patient['progress_count'],
        str_replace(["\r", "\n"], ' ', $patient['medical_history'] ?: 'None'),
        date('Y-m-d H:i:s', strtotime($patient['created_at'])),
        date('Y-m-d H:i:s', strtotime($patient['updated_at']))
    ];
    
    fputcsv($output, $row);
}

// Close the file pointer
fclose($output);
exit;
?>
