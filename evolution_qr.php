<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Configurações da Evolution API
$evolutionApiUrl = 'https://sua-evolution-api.com';
$apiKey = 'sua-api-key-aqui';
$instanceName = 'sua-instancia';

// Verificar método da requisição
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Receber dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'generate_qr';

try {
    switch ($action) {
        case 'generate_qr':
            $qrData = generateQRCode();
            echo json_encode($qrData);
            break;
            
        case 'check_status':
            $status = checkConnectionStatus();
            echo json_encode($status);
            break;
            
        default:
            throw new Exception('Ação inválida');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}

function generateQRCode() {
    global $evolutionApiUrl, $apiKey, $instanceName;
    
    // Exemplo de requisição para a Evolution API
    $url = "{$evolutionApiUrl}/instance/connect/{$instanceName}";
    
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . $apiKey
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'webhook' => 'https://seu-webhook.com/callback',
        'webhookByEvents' => false
    ]));
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception('Erro ao conectar com a Evolution API');
    }
    
    $data = json_decode($response, true);
    
    // Retornar dados formatados para o frontend
    return [
        'qrCodeImage' => $data['qrcode'] ?? null, // Base64 da imagem
        'qrCodeUrl' => $data['pairingCode'] ?? null, // URL ou código de pareamento
        'qrCodeText' => 'QR Code para conexão WhatsApp Evolution',
        'expiresIn' => '5 minutos',
        'instanceId' => $instanceName,
        'timestamp' => date('Y-m-d H:i:s'),
        'status' => 'active'
    ];
}

function checkConnectionStatus() {
    global $evolutionApiUrl, $apiKey, $instanceName;
    
    $url = "{$evolutionApiUrl}/instance/connectionState/{$instanceName}";
    
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . $apiKey
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        throw new Exception('Erro ao verificar status da conexão');
    }
    
    $data = json_decode($response, true);
    
    return [
        'connected' => $data['state'] === 'open',
        'status' => $data['state'] ?? 'unknown',
        'instanceName' => $instanceName,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

// Função auxiliar para log de erros
function logError($message) {
    $logFile = 'evolution_qr_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$timestamp}] {$message}" . PHP_EOL, FILE_APPEND);
}
?>