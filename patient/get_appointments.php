<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$patient_id = $_SESSION['student_row_id'] ?? null;
$status = $_POST['status'] ?? 'pending';

if (!$patient_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

try {
    include '../includes/db_connect.php';
    
    // Function to convert 24-hour time range to 12-hour format
    function convertTimeRange($timeRange) {
        if (empty($timeRange) || !strpos($timeRange, '-')) {
            return $timeRange; // Return as is if not a time range
        }
        
        $times = explode('-', $timeRange);
        if (count($times) !== 2) {
            return $timeRange; // Return as is if not a valid range
        }
        
        $startTime = trim($times[0]);
        $endTime = trim($times[1]);
        
        // Convert start time
        $startFormatted = date('g:i A', strtotime($startTime));
        
        // Convert end time
        $endFormatted = date('g:i A', strtotime($endTime));
        
        return $startFormatted . '-' . $endFormatted;
    }
    
    // Build status condition
    $statusCondition = '';
    switch($status) {
        case 'pending':
            $statusCondition = "status = 'pending'";
            break;
        case 'approved':
            $statusCondition = "status IN ('approved', 'confirmed')";
            break;
        case 'declined':
            $statusCondition = "status = 'declined'";
            break;
        case 'rescheduled':
            $statusCondition = "status = 'rescheduled'";
            break;
        default:
            $statusCondition = "status = 'pending'";
    }
    
    // Fetch appointments for the logged-in patient only
    $sql = "SELECT id, date, time, reason, status, doctor_name, student_id FROM appointments 
            WHERE student_id = ? AND $statusCondition 
            ORDER BY date DESC, time DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$patient_id]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log the query and patient ID for verification
    error_log("Patient ID: " . $patient_id . ", Status: " . $status . ", Found appointments: " . count($appointments));
    
    // Debug: Log the actual SQL query being executed
    error_log("SQL Query: " . $sql);
    error_log("Patient ID being used: " . $patient_id);
    
    // Format appointments
    $formattedAppointments = [];
    foreach ($appointments as $appt) {
        $formattedAppointments[] = [
            'id' => $appt['id'],
            'date' => $appt['date'],
            'time' => convertTimeRange($appt['time']),
            'reason' => htmlspecialchars($appt['reason']),
            'status' => $appt['status'],
            'doctor_name' => htmlspecialchars($appt['doctor_name'] ?? 'Dr. Sarah Johnson'),
            'formatted_date' => date('D, M j, Y', strtotime($appt['date'])),
            'student_id' => $appt['student_id'] ?? 'N/A' // Add student_id to debug
        ];
    }
    
    // Debug: Add patient ID to response for verification
    echo json_encode([
        'success' => true,
        'appointments' => $formattedAppointments,
        'debug_info' => [
            'patient_id' => $patient_id,
            'status_filter' => $status,
            'total_found' => count($appointments)
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
