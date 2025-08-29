<?php
session_start();
header('Content-Type: application/json');

// Configurações
$baseUrl = "http://evolution_api:8080";
$defaultApiKey = "D7rNQ9MfiNb5LlYRuQ73T81OYT40FEPF";

// Função para fazer requisições à Evolution API
function makeApiRequest($url, $method = 'GET', $data = null, $apiKey = null) {
    global $defaultApiKey;
    $apiKey = $apiKey ?: $defaultApiKey;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "apikey: $apiKey"
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'success' => $httpCode >= 200 && $httpCode < 300,
        'httpCode' => $httpCode,
        'data' => $response ? json_decode($response, true) : null,
        'error' => $error,
        'raw' => $response
    ];
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'set_current_instance':
            $instanceName = $_POST['instanceName'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $defaultApiKey;
            
            if ($instanceName) {
                $_SESSION['current_instance'] = [
                    'instanceName' => $instanceName,
                    'apiKey' => $apiKey,
                    'last_access' => date('Y-m-d H:i:s')
                ];
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Instância atual definida com sucesso',
                    'data' => $_SESSION['current_instance']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Nome da instância é obrigatório'
                ]);
            }
            break;
            
        case 'get_qr_code':
            $instance = $_POST['instance'] ?? $_SESSION['current_instance']['instanceName'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $_SESSION['current_instance']['apiKey'] ?? $defaultApiKey;
            
            if ($instance) {
                $result = makeApiRequest("$baseUrl/instance/connect/$instance", 'GET', null, $apiKey);
                
                if ($result['success'] && isset($result['data']['code'])) {
                    echo json_encode([
                        'success' => true,
                        'qrCode' => $result['data']['code'],
                        'data' => $result['data']
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao obter QR Code: ' . ($result['data']['message'] ?? 'Erro desconhecido'),
                        'httpCode' => $result['httpCode']
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Instância não especificada'
                ]);
            }
            break;
            
        case 'check_instance_status':
            $instance = $_POST['instance'] ?? $_SESSION['current_instance']['instanceName'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $_SESSION['current_instance']['apiKey'] ?? $defaultApiKey;
            
            if ($instance) {
                $result = makeApiRequest("$baseUrl/instance/fetchInstances", 'GET', null, $apiKey);
                
                if ($result['success']) {
                    $instances = $result['data'];
                    $currentInstance = null;
                    
                    foreach ($instances as $inst) {
                        if ($inst['instanceName'] === $instance) {
                            $currentInstance = $inst;
                            break;
                        }
                    }
                    
                    if ($currentInstance) {
                        echo json_encode([
                            'success' => true,
                            'status' => $currentInstance['status'] ?? 'unknown',
                            'data' => $currentInstance
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Instância não encontrada'
                        ]);
                    }
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao consultar instâncias',
                        'httpCode' => $result['httpCode']
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Instância não especificada'
                ]);
            }
            break;
            
        case 'restart_instance':
            $instance = $_POST['instance'] ?? $_SESSION['current_instance']['instanceName'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $_SESSION['current_instance']['apiKey'] ?? $defaultApiKey;
            
            if ($instance) {
                $result = makeApiRequest("$baseUrl/instance/restart/$instance", 'PUT', null, $apiKey);
                
                if ($result['success']) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Instância reiniciada com sucesso',
                        'data' => $result['data']
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao reiniciar instância: ' . ($result['data']['message'] ?? 'Erro desconhecido'),
                        'httpCode' => $result['httpCode']
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Instância não especificada'
                ]);
            }
            break;
            
        case 'logout_instance':
            $instance = $_POST['instance'] ?? $_SESSION['current_instance']['instanceName'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $_SESSION['current_instance']['apiKey'] ?? $defaultApiKey;
            
            if ($instance) {
                $result = makeApiRequest("$baseUrl/instance/logout/$instance", 'DELETE', null, $apiKey);
                
                if ($result['success']) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Instância desconectada com sucesso',
                        'data' => $result['data']
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao desconectar instância: ' . ($result['data']['message'] ?? 'Erro desconhecido'),
                        'httpCode' => $result['httpCode']
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Instância não especificada'
                ]);
            }
            break;
            
        case 'delete_instance':
            $instance = $_POST['instance'] ?? '';
            $apiKey = $_POST['apiKey'] ?? $defaultApiKey;
            
            if ($instance) {
                $result = makeApiRequest("$baseUrl/instance/delete/$instance", 'DELETE', null, $apiKey);
                
                if ($result['success']) {
                    // Remover da sessão se for a instância atual
                    if (isset($_SESSION['current_instance']['instanceName']) && 
                        $_SESSION['current_instance']['instanceName'] === $instance) {
                        unset($_SESSION['current_instance']);
                    }
                    
                    // Atualizar arquivo JSON
                    $arquivoJson = '/var/www/instancia.json';
                    if (file_exists($arquivoJson)) {
                        $instancias = json_decode(file_get_contents($arquivoJson), true) ?: [];
                        $instancias = array_filter($instancias, function($inst) use ($instance) {
                            return ($inst['instanceName'] ?? '') !== $instance;
                        });
                        file_put_contents($arquivoJson, json_encode(array_values($instancias), JSON_PRETTY_PRINT));
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Instância deletada com sucesso'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao deletar instância: ' . ($result['data']['message'] ?? 'Erro desconhecido'),
                        'httpCode' => $result['httpCode']
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Instância não especificada'
                ]);
            }
            break;
            
        case 'list_instances':
            $apiKey = $_POST['apiKey'] ?? $defaultApiKey;
            
            $result = makeApiRequest("$baseUrl/instance/fetchInstances", 'GET', null, $apiKey);
            
            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'instances' => $result['data'],
                    'count' => count($result['data'])
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Erro ao listar instâncias',
                    'httpCode' => $result['httpCode']
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Ação não reconhecida: ' . $action
            ]);
            break;
    }
} else {
    // GET requests - informações de sessão
    $info = $_GET['info'] ?? '';
    
    switch ($info) {
        case 'session':
            echo json_encode([
                'success' => true,
                'session' => $_SESSION,
                'current_instance' => $_SESSION['current_instance'] ?? null
            ]);
            break;
            
        case 'config':
            echo json_encode([
                'success' => true,
                'config' => [
                    'baseUrl' => $baseUrl,
                    'hasCurrentInstance' => isset($_SESSION['current_instance']),
                    'currentInstance' => $_SESSION['current_instance']['instanceName'] ?? null
                ]
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Informação não especificada'
            ]);
            break;
    }
}
?>