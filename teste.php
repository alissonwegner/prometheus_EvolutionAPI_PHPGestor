<?php
session_start();

$baseUrl = "http://evolution_api:8080";
$apiKey = "D7rNQ9MfiNb5LlYRuQ73T81OYT40FEPF";
$arquivoJson = '/var/www/instancia.json';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $instanceName = trim($_POST['instanceName']);
    $number = trim($_POST['number']);

    // Validações
    if (empty($instanceName)) {
        $mensagem = 'Nome da instância é obrigatório!';
        $tipo_mensagem = 'error';
    } elseif (empty($number)) {
        $mensagem = 'Número é obrigatório!';
        $tipo_mensagem = 'error';
    } elseif (!preg_match('/^\d{12,15}$/', preg_replace('/[^0-9]/', '', $number))) {
        $mensagem = 'Número deve ter entre 12 e 15 dígitos (DDI + DDD + Número)!';
        $tipo_mensagem = 'error';
    } else {
        // Dados para criar a instância
        $data = [
            'instanceName' => $instanceName,
            'token' => $apiKey,
            'number' => $number,
            'integration' => 'WHATSAPP-BAILEYS',
            'qrcode' => true,
            'webhookUrl' => '',
            'webhookByEvents' => false,
            'webhookBase64' => false,
            'chatwootAccountId' => '',
            'chatwootToken' => '',
            'chatwootUrl' => '',
            'chatwootSignMsg' => false,
            'chatwootReopenConversation' => false,
            'chatwootConversationPending' => false
        ];

        // Requisição para a Evolution API
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "$baseUrl/instance/create",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "apikey: $apiKey"
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            $mensagem = "Erro cURL: $err";
            $tipo_mensagem = 'error';
        } else {
            $retorno = json_decode($response, true);
            
            if ($httpCode == 201 || $httpCode == 200) {
                // Sucesso - salvar na sessão e no arquivo
                $_SESSION['current_instance'] = [
                    'instanceName' => $instanceName,
                    'apiKey' => $apiKey,
                    'number' => $number,
                    'response' => $retorno,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                // Salvar no arquivo JSON
                if (!file_exists($arquivoJson)) {
                    if (!is_dir(dirname($arquivoJson))) {
                        mkdir(dirname($arquivoJson), 0777, true);
                    }
                    file_put_contents($arquivoJson, json_encode([], JSON_PRETTY_PRINT));
                }

                $conteudo = file_get_contents($arquivoJson);
                $instancias = json_decode($conteudo, true) ?: [];
                
                // Adicionar timestamp e informações extras
                $retorno['created_at'] = date('Y-m-d H:i:s');
                $retorno['number'] = $number;
                $retorno['apiKey'] = $apiKey;
                
                $instancias[] = $retorno;
                file_put_contents($arquivoJson, json_encode($instancias, JSON_PRETTY_PRINT));

                $mensagem = 'Instância criada com sucesso!';
                $tipo_mensagem = 'success';
                
                // Limpar campos após sucesso
                $instanceName = '';
                $number = '';
            } else {
                $errorMsg = isset($retorno['message']) ? $retorno['message'] : 'Erro desconhecido';
                $mensagem = "Erro ao criar instância: $errorMsg (HTTP: $httpCode)";
                $tipo_mensagem = 'error';
            }
        }
    }
}

// Carregar instâncias existentes
$instancias_existentes = [];
if (file_exists($arquivoJson)) {
    $conteudo = file_get_contents($arquivoJson);
    $instancias_existentes = json_decode($conteudo, true) ?: [];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Instância - Evolution API</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Styles -->
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0"><i class="fas fa-plus-circle me-3"></i>Criar Nova Instância</h1>
                    <p class="mb-0">Configure uma nova instância WhatsApp na Evolution API</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="index.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-arrow-left me-2"></i>Voltar ao Dashboard
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="main-container">
        <div class="container">
            <!-- Toast Container -->
            <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
                <?php if ($mensagem): ?>
                <div class="toast show fade-in" role="alert">
                    <div class="toast-header bg-<?php echo $tipo_mensagem === 'success' ? 'success' : 'danger'; ?> text-white">
                        <i class="fas fa-<?php echo $tipo_mensagem === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <strong class="me-auto"><?php echo $tipo_mensagem === 'success' ? 'Sucesso' : 'Erro'; ?></strong>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                    </div>
                    <div class="toast-body">
                        <?php echo htmlspecialchars($mensagem); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="row justify-content-center">
                <!-- Formulário de Criação -->
                <div class="col-lg-8">
                    <div class="main-card fade-in">
                        <div class="card-header-custom">
                            <h2 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>Nova Instância WhatsApp</h2>
                            <p class="mb-0 mt-2">Preencha os dados abaixo para criar uma nova instância</p>
                        </div>
                        
                        <div class="card-body-custom">
                            <form method="POST" id="formCriarInstancia" novalidate>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label for="instanceName" class="form-label fw-bold">
                                                <i class="fas fa-tag me-2 text-primary"></i>Nome da Instância
                                            </label>
                                            <input type="text" 
                                                   class="form-control form-control-lg" 
                                                   id="instanceName" 
                                                   name="instanceName" 
                                                   value="<?php echo htmlspecialchars($instanceName ?? ''); ?>"
                                                   placeholder="Ex: empresa_whatsapp_01"
                                                   pattern="[a-zA-Z0-9_-]+"
                                                   title="Apenas letras, números, underscore e hífen"
                                                   required>
                                            <div class="form-text">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Use apenas letras, números, _ e - (sem espaços)
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label for="number" class="form-label fw-bold">
                                                <i class="fas fa-phone me-2 text-primary"></i>Número WhatsApp
                                            </label>
                                            <input type="tel" 
                                                   class="form-control form-control-lg" 
                                                   id="number" 
                                                   name="number" 
                                                   value="<?php echo htmlspecialchars($number ?? ''); ?>"
                                                   placeholder="5511999999999"
                                                   pattern="[0-9]{12,15}"
                                                   title="Número com DDI e DDD (somente números)"
                                                   required>
                                            <div class="form-text">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Formato: DDI + DDD + Número (ex: 5511999999999)
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informações da Sessão Atual -->
                                <?php if (isset($_SESSION['current_instance'])): ?>
                                <div class="info-panel mb-4">
                                    <h5><i class="fas fa-info-circle me-2"></i>Instância Atual na Sessão</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Nome:</strong> <?php echo htmlspecialchars($_SESSION['current_instance']['instanceName']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Criada em:</strong> <?php echo $_SESSION['current_instance']['created_at']; ?>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <a href="qr_code.php" class="btn btn-success btn-sm">
                                            <i class="fas fa-qrcode me-1"></i>Gerar QR Code
                                        </a>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="reset" class="btn btn-outline-secondary btn-lg">
                                        <i class="fas fa-eraser me-2"></i>Limpar
                                    </button>
                                    <button type="submit" class="btn btn-primary-custom btn-lg" id="btnCriar">
                                        <i class="fas fa-plus-circle me-2"></i>Criar Instância
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Instâncias Existentes -->
            <?php if (!empty($instancias_existentes)): ?>
            <div class="row mt-4">
                <div class="col-12">
                    <div class="main-card fade-in">
                        <div class="card-header-custom">
                            <h3 class="mb-0"><i class="fas fa-list me-2"></i>Instâncias Criadas</h3>
                            <p class="mb-0 mt-2">Total: <?php echo count($instancias_existentes); ?> instância(s)</p>
                        </div>
                        
                        <div class="card-body-custom">
                            <div class="row">
                                <?php foreach (array_reverse(array_slice($instancias_existentes, -6)) as $index => $inst): ?>
                                <div class="col-lg-6 mb-3">
                                    <div class="info-panel">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="mb-1">
                                                <i class="fas fa-mobile-alt me-2 text-primary"></i>
                                                <?php echo htmlspecialchars($inst['instanceName'] ?? 'N/A'); ?>
                                            </h5>
                                            <span class="badge bg-<?php echo isset($inst['status']) && $inst['status'] === 'created' ? 'success' : 'warning'; ?>">
                                                <?php echo htmlspecialchars($inst['status'] ?? 'unknown'); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="small text-muted mb-2">
                                            <div><strong>ID:</strong> <?php echo htmlspecialchars($inst['instanceId'] ?? 'N/A'); ?></div>
                                            <div><strong>Número:</strong> <?php echo htmlspecialchars($inst['number'] ?? 'N/A'); ?></div>
                                            <div><strong>Criada:</strong> <?php echo htmlspecialchars($inst['created_at'] ?? 'N/A'); ?></div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="setCurrentInstance('<?php echo htmlspecialchars($inst['instanceName']); ?>', '<?php echo htmlspecialchars($apiKey); ?>')">
                                                <i class="fas fa-check me-1"></i>Usar
                                            </button>
                                            <a href="qr_code.php?instance=<?php echo urlencode($inst['instanceName']); ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-qrcode me-1"></i>QR Code
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Evolution API Dashboard - Sistema de Gerenciamento WhatsApp</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Validação do formulário
        (function() {
            'use strict';
            const form = document.getElementById('formCriarInstancia');
            
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                
                form.classList.add('was-validated');
                
                if (form.checkValidity()) {
                    const btn = document.getElementById('btnCriar');
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Criando...';
                    btn.disabled = true;
                }
            });

            // Formatação do número
            const numberInput = document.getElementById('number');
            numberInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            // Formatação do nome da instância
            const instanceInput = document.getElementById('instanceName');
            instanceInput.addEventListener('input', function() {
                this.value = this.value.toLowerCase().replace(/[^a-z0-9_-]/g, '');
            });
        })();

        // Função para definir instância atual na sessão
        function setCurrentInstance(instanceName, apiKey) {
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=set_current&instanceName=' + encodeURIComponent(instanceName) + '&apiKey=' + encodeURIComponent(apiKey)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro ao definir instância atual: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro de comunicação com o servidor');
            });
        }

        // Auto-hide toast after 5 seconds
        setTimeout(function() {
            const toasts = document.querySelectorAll('.toast');
            toasts.forEach(toast => {
                const bsToast = new bootstrap.Toast(toast);
                bsToast.hide();
            });
        }, 5000);
    </script>
</body>
</html>