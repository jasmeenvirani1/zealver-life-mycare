<?php

// 1️⃣ RAW डेटा पढ़ें
$raw_input = file_get_contents('php://input');

// 2️⃣ डेटा को JSON में बदलें
$data = json_decode($raw_input, true);

// 3️⃣ अगर डेटा नहीं आया तो रोकें
if (!$data) {
    http_response_code(400);
    die(json_encode(['error' => 'No data received']));
}

// 4️⃣ स्टेटस निकालें
$event_type = isset($data['type']) ? $data['type'] : 'unknown';
$msg_id = isset($data['data']['message']['id']) ? $data['data']['message']['id'] : 'N/A';
$to = isset($data['data']['message']['to']) ? $data['data']['message']['to'] : 'N/A';
$status = isset($data['data']['message']['message_status']) ? $data['data']['message']['message_status'] : 'N/A';
$error = isset($data['data']['message']['channel_failure_reason']) ? $data['data']['message']['channel_failure_reason'] : '';

// 5️⃣ स्टेटस को आसान भाषा में
$status_text = '';
switch ($event_type) {
    case 'message_api_sent':
        $status_text = 'SENT';
        break;
    case 'message_api_delivered':
        $status_text = 'DELIVERED';
        break;
    case 'message_api_read':
        $status_text = 'READ';
        break;
    case 'message_api_failed':
        $status_text = 'FAILED';
        break;
    case 'Webhook Test':
        $status_text = 'TEST';
        break;
    default:
        $status_text = $event_type;
}

// 6️⃣ Headers set करें
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Content-Type: application/json');

// 7️⃣ Zoho को भेजने के लिए डेटा तैयार करें
$formData = [
    'msg_id' => $msg_id,
    'status' => $status_text,
    'to' => $to,
    'error' => $error
];

// 8️⃣ JSON में कन्वर्ट करें
$jsonString = json_encode($formData, JSON_UNESCAPED_SLASHES);

// 9️⃣ Zoho API URL
$apiUrl = 'https://sandbox.zohoapis.in/crm/v7/functions/getandupdatemsgstatus/actions/execute?auth_type=apikey&zapikey=1003.579a7ed36c8b8c307e5125b6bb988ae5.492db8ae0909658935b4c11dce2723dc';

// 🔟 payload parameter के साथ URL बनाएं
$apiUrl .= '&payload=' . rawurlencode($jsonString);

// 1️⃣1️⃣ cURL सेटअप
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

// 1️⃣2️⃣ Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'CURL Error: ' . curl_error($ch)
    ]);
    curl_close($ch);
    exit();
}

curl_close($ch);

// 1️⃣3️⃣ Zoho Response को parse करें
$responseData = json_decode($response, true);

// 1️⃣4️⃣ लॉग एंट्री बनाएं
$log_entry = "[" . date('Y-m-d H:i:s') . "] | ";
$log_entry .= "Event: $event_type | ";
$log_entry .= "ID: $msg_id | ";
$log_entry .= "To: $to | ";
$log_entry .= "Status: $status_text";
$log_entry .= " | Zoho Response: " . $response;
$log_entry .= " (HTTP $httpCode)";
$log_entry .= "\n" . str_repeat("-", 80) . "\n";

// 1️⃣5️⃣ लॉग फाइल में सेव करें
$log_file = __DIR__ . "/status_log.txt";
file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);

// 1️⃣6️⃣ Interakt को 200 OK दें
http_response_code(200);
header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'zoho_response' => $responseData
]);
?>