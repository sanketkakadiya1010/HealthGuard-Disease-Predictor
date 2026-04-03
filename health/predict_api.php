<?php
// PHP Error Reporting Configuration
error_reporting(E_ALL);
ini_set('display_errors', 0); // DO NOT display errors in the browser output
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/healthguard_php_error.log');

session_start();

include 'db_connect.php';

header('Content-Type: application/json');

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Collect and sanitize input data from the AJAX request
    $age = filter_input(INPUT_POST, 'age', FILTER_SANITIZE_NUMBER_INT);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_UNSAFE_RAW);
    $bmi = filter_input(INPUT_POST, 'bmi', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $bloodPressure = filter_input(INPUT_POST, 'blood_pressure', FILTER_SANITIZE_NUMBER_INT);
    $cholesterol = filter_input(INPUT_POST, 'cholesterol', FILTER_SANITIZE_NUMBER_INT);
    $glucose = filter_input(INPUT_POST, 'glucose', FILTER_SANITIZE_NUMBER_INT);
    $smokingStatus = filter_input(INPUT_POST, 'smoking_status', FILTER_UNSAFE_RAW);
    $physicalActivity = filter_input(INPUT_POST, 'physical_activity', FILTER_SANITIZE_NUMBER_INT);

    // Basic validation
    if (empty($age) || empty($gender) || empty($bmi) || empty($bloodPressure) || empty($cholesterol) || empty($glucose) || empty($smokingStatus) || $physicalActivity === null) {
        error_log("Validation failed: All input fields are required or invalid type.");
        echo json_encode(['success' => false, 'message' => 'All input fields are required.']);
        exit();
    }

    // 2. Prepare data for the Python ML API with corrected column names and format
    $ml_data = [
        'Smoker' => ($smokingStatus === 'Current Smoker' || $smokingStatus === 'Former Smoker') ? 1 : 0,
        'HeartDiseaseorAttack' => 0, // Placeholder
        'PhysActivity' => ($physicalActivity > 0) ? 1 : 0,
        'Fruits' => 0, // Placeholder
        'Veggies' => 0, // Placeholder
        'HvyAlcoholConsump' => 0, // Placeholder
        'AnyHealthcare' => 1, // Placeholder
        'NoDocbcCost' => 0, // Placeholder
        'GenHlth' => 0, // Placeholder
        'MentHlth' => 0, // Placeholder
        'PhysHlth' => 0, // Placeholder
        'DiffWalk' => 0, // Placeholder
        'Sex' => ($gender === 'Male') ? 1 : 0, // 0=Female, 1=Male from dataset codebook
        'Age' => (int)$age,
        'Education' => 0, // Placeholder
        'Income' => 0, // Placeholder
        'BMI' => (float)$bmi, // CORRECTED TO MATCH MODEL
    ];

    $json_ml_data = json_encode($ml_data);

    // 3. Make an HTTP request to your Python ML backend
    $ml_api_url = 'http://localhost:5000/predict_diabetes';
    
    // Initialize cURL session
    $ch = curl_init($ml_api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_ml_data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($json_ml_data)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10 seconds timeout

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    $diabetes_risk = 0.0;
    $heart_risk = 0.0;
    $cancer_risk = 0.0;

    if ($http_code === 200 && $response !== false) {
        $prediction_results = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE && isset($prediction_results['diabetes_risk'])) {
            $diabetes_risk = $prediction_results['diabetes_risk'];
            
            // Placeholder values from original JS logic
            $heart_risk = (float)($bloodPressure > 130 ? 0.4 : 0.1);
            $cancer_risk = (float)($smokingStatus === 'Current Smoker' ? 0.5 : 0.0);

            // 4. Save the input data and prediction results to the database
            $user_id = $_SESSION['user_id'] ?? null;

            if ($user_id && $conn) {
                $stmt = $conn->prepare("INSERT INTO predictions (user_id, age, gender, bmi, blood_pressure, cholesterol, glucose, smoking_status, physical_activity, diabetes_risk, heart_risk, cancer_risk) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // Corrected type definition string to match 12 variables
                $stmt->bind_param("iisiiisidddd",
                    $user_id,
                    $age,
                    $gender,
                    $bmi,
                    $bloodPressure,
                    $cholesterol,
                    $glucose,
                    $smokingStatus,
                    $physicalActivity,
                    $diabetes_risk,
                    $heart_risk,
                    $cancer_risk
                );

                if ($stmt->execute()) {
                    error_log("Prediction saved to database for user_id: " . $user_id);
                } else {
                    error_log("Database error saving prediction: " . $stmt->error);
                }
                $stmt->close();
            } else {
                error_log("Prediction made by unauthenticated user or no database connection. Not saving to database.");
            }

            // 5. Send prediction results back to the frontend
            echo json_encode([
                'success' => true,
                'predictions' => [
                    'diabetes_risk' => $diabetes_risk,
                    'heart_risk' => $heart_risk,
                    'cancer_risk' => $cancer_risk
                ]
            ]);

        } else {
            error_log("ML API Response JSON parsing error or missing key 'diabetes_risk'. JSON Error: " . json_last_error_msg() . " | Raw Response: " . $response);
            echo json_encode(['success' => false, 'message' => 'Invalid prediction response from ML service.']);
        }
    } else {
        error_log("ML API Communication Error. HTTP Code: " . $http_code . " | cURL Error: " . $curl_error . " | Raw Response: " . $response);
        echo json_encode(['success' => false, 'message' => 'Error communicating with prediction service.']);
    }

    if ($conn) {
        $conn->close();
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
