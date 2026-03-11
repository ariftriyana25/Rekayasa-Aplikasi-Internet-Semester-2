<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

// Cek jika user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if AI is globally enabled
try {
    $database = new Database2();
    $conn = $database->getConnection();
    
    if (!isSettingEnabled($conn, 'ai_global_enabled')) {
        echo json_encode([
            'success' => false, 
            'message' => 'Fitur AI Assistant sedang dalam pemeliharaan',
            'response' => 'Maaf, fitur AI Assistant sedang dinonaktifkan oleh administrator. Silakan hubungi admin atau coba lagi nanti.'
        ]);
        exit();
    }
} catch (Exception $e) {
    // Continue if check fails - allow AI by default
}

// Konfigurasi OpenRouter API
$openai_api_key = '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'; 
$openai_endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// Ambil data dari request
$input = json_decode(file_get_contents('php://input'), true);
$question = $input['question'] ?? '';
$user_name = $input['user_name'] ?? 'Mahasiswa';
$context = $input['context'] ?? 'ucic_e_learning';

if (empty($question)) {
    echo json_encode(['success' => false, 'message' => 'Question is required']);
    exit();
}

// Konteks sistem untuk UCIC E-Learning
$system_prompt = "You are UCIC AI Assistant, an intelligent assistant for UCIC E-Learning System. You help students with:
1. Academic questions about courses, assignments, and materials
2. Technical issues with the e-learning platform
3. Study tips and learning strategies
4. Information about UCIC university system
5. Guidance on using various features of the platform

You are helpful, professional, and knowledgeable about UCIC E-Learning. Always provide accurate and useful information.
Current user: $user_name
Context: $context

Important: Always respond in Indonesian language unless specifically asked in another language.
Keep responses clear, concise, and focused on educational support.";

try {
    // Siapkan data untuk OpenRouter API
    $data = [
        'model' => 'deepseek/deepseek-r1-0528:free',
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $question]
        ],
        'max_tokens' => 1000,
        'temperature' => 0.7,
        'top_p' => 0.9
    ];

    // Kirim request ke OpenRouter API
    $ch = curl_init($openai_endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $openai_api_key,
        'HTTP-Referer: http://localhost/Website', // Required by OpenRouter
        'X-Title: UCIC E-Learning' // Required by OpenRouter
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 && $response) {
        $response_data = json_decode($response, true);
        $ai_response = $response_data['choices'][0]['message']['content'] ?? '';
        
        // Log interaksi untuk analytics dan activity log
        logAIConversation($_SESSION['user_id'], $question, $ai_response);
        
        // Log to activity_log table
        if (isset($conn)) {
            logActivity($conn, $_SESSION['user_id'], 'ai_usage', 'AI Assistant digunakan: ' . substr($question, 0, 50) . '...');
        }
        
        echo json_encode([
            'success' => true,
            'response' => $ai_response,
            'usage' => $response_data['usage'] ?? null
        ]);
    } else {
        // Error dari API
        $error_msg = "Maaf, sistem AI sedang offline. Silakan coba beberapa saat lagi.";
        if ($response) {
            $response_data = json_decode($response, true);
            if (isset($response_data['error']['message'])) {
                $error_msg .= " (" . $response_data['error']['message'] . ")";
            }
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'API Error: ' . $http_code,
            'response' => $error_msg
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error processing request',
        'error' => $e->getMessage()
    ]);
}

// Fungsi untuk logging (opsional)
function logAIConversation($user_id, $question, $response) {
    // Implementasi logging sesuai kebutuhan
    // Bisa disimpan ke database atau file log
    $log_entry = date('Y-m-d H:i:s') . " | User: $user_id | Q: " . substr($question, 0, 100) . "...\n";
    @file_put_contents(__DIR__ . '/../ai_assistant.log', $log_entry, FILE_APPEND);
}
?>
