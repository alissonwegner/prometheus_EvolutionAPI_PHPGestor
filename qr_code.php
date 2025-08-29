<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

// Configurações padrão
$baseUrl = "http://evolution_api:8080";
$defaultApiKey = "D7rNQ9MfiNb5LlYRuQ73T81OYT40FEPF";

// Pegar instância da URL ou da sessão
$instance = $_GET['instance'] ?? $_SESSION['current_instance']['instanceName'] ?? null;
$apiKey = $_GET['apikey'] ?? $_SESSION['current_instance']['apiKey'] ?? $defaultApiKey;

// Se não tem instância, redirecionar para criar
if (!$instance) {
    header('Location: criar.php');
    exit;
}

// Função para conectar à instância e obter QR Code
function getQRCode($baseUrl, $instance, $apiKey) {
    $url = "$baseUrl/instance/connect/$instance";
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ["apikey: $apiKey"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'response' => $response,
        'httpCode' => $httpCode,
        'error' => $error,
        'data' => $response ? json_decode($response, true) : null
    ];
}

// Obter dados do QR Code
$qrResult = getQRCode($baseUrl, $instance, $apiKey);
$qrString = $qrResult['data']['code'] ?? null;

// Atualizar sessão com a instância atual se veio da URL
if (isset($_GET['instance'])) {
    $_SESSION['current_instance'] = [
        'instanceName' => $instance,
        'apiKey' => $apiKey,
        'last_access' => date('Y-m-d H:i:s')
    ];
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code WhatsApp - <?php echo htmlspecialchars($instance); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Styles -->
    <link href="styles.css" rel="stylesheet">
    
    <style>
        .auto-refresh {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0"><i class="fas fa-qrcode me-3"></i>QR Code WhatsApp</h1>
                    <p class="mb-0">Instância: <strong><?php echo htmlspecialchars($instance); ?></strong></p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="btn-group" role="group">
                        <a href="criar.php" class="btn btn-outline-light">
                            <i class="fas fa-plus me-1"></i>Nova Instância
                        </a>
                        <a href="index.php" class="btn btn-outline-light">
                            <i class="fas fa-home me-1"></i>Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="main-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    
                    <!-- Status da Conexão -->
                    <div class="status-section fade-in mb-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4>
                                    <span class="status-indicator <?php 
                                        echo $qrResult['httpCode'] == 200 && $qrString ? 'status-success' : 'status-error';
                                    ?>"></span>
                                    Status da Conexão: 
                                    <?php if ($qrResult['httpCode'] == 200 && $qrString): ?>
                                        <span class="text-success">QR Code Disponível</span>
                                    <?php else: ?>
                                        <span class="text-danger">Erro na Conexão</span>
                                    <?php endif; ?>
                                </h4>
                                <p class="mb-0">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Última atualização: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span>
                                    </small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <button class="btn btn-primary-custom" onclick="refreshQR()" id="btnRefresh">
                                    <i class="fas fa-sync-alt me-2"></i>Atualizar QR
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Display -->
                    <div class="qr-display-section fade-in">
                        <div id="qrContent">
                            <?php if ($qrString): ?>
                                <h2 class="text-success mb-4">
                                    <i class="fas fa-mobile-alt me-2"></i>
                                    Escaneie este QR no WhatsApp!
                                </h2>
                                <p class="mb-4">
                                    <i class="fas fa-info-circle me-2 text-primary"></i>
                                    Abra WhatsApp → Configurações → Aparelhos conectados → Conectar aparelho
                                </p>
                                
                                <div class="qr-code-container" id="qrContainer">
                                    <?php
                                    try {
                                        $builder = new Builder(
                                            writer: new PngWriter(),
                                            data: $qrString,
                                            size: 350,
                                            margin: 15
                                        );
                                        
                                        $result = $builder->build();
                                        $base64 = base64_encode($result->getString());
                                        echo '<img src="data:image/png;base64,' . $base64 . '" alt="QR Code WhatsApp" class="img-fluid">';
                                    } catch (Exception $e) {
                                        echo '<div class="alert alert-danger">Erro ao gerar QR: ' . htmlspecialchars($e->getMessage()) . '</div>';
                                    }
                                    ?>
                                </div>
                                
                                <div class="mt-4">
                                    <button class="btn btn-success-custom btn-lg me-3" onclick="downloadQR()">
                                        <i class="fas fa-download me-2"></i>Baixar QR Code
                                    </button>
                                    <button class="btn btn-outline-custom btn-lg" onclick="copyQRText()">
                                        <i class="fas fa-copy me-2"></i>Copiar Código
                                    </button>
                                </div>
                                
                            <?php else: ?>
                                <div class="qr-placeholder">
                                    <i class="fas fa-exclamation-triangle fa-4x mb-3 text-warning"></i>
                                    <h3 class="text-warning">QR Code não disponível</h3>
                                    <p class="text-muted mb-4">
                                        <?php if ($qrResult['error']): ?>
                                            Erro de conexão: <?php echo htmlspecialchars($qrResult['error']); ?>
                                        <?php elseif ($qrResult['httpCode'] != 200): ?>
                                            Erro HTTP: <?php echo $qrResult['httpCode']; ?>
                                        <?php else: ?>
                                            A instância pode já estar conectada ou não estar disponível.
                                        <?php endif; ?>
                                    </p>
                                    <button class="btn btn-primary-custom" onclick="refreshQR()">
                                        <i class="fas fa-retry me-2"></i>Tentar Novamente
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Loading Indicator -->
                        <div id="loadingIndicator" class="text-center" style="display: none;">
                            <div class="loading-spinner"></div>
                            <p class="mt-3">Carregando novo QR Code...</p>
                        </div>
                    </div>

                    <!-- Informações Técnicas -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="info-panel">
                                <h5><i class="fas fa-server me-2"></i>Informações da Instância</h5>
                                <ul class="list-unstyled mb-0">
                                    <li><strong>Nome:</strong> <?php echo htmlspecialchars($instance); ?></li>
                                    <li><strong>Servidor:</strong> <?php echo htmlspecialchars($baseUrl); ?></li>
                                    <li><strong>API Key:</strong> <?php echo substr($apiKey, 0, 8) . '...'; ?></li>
                                    <li><strong>HTTP Status:</strong> 
                                        <span class="badge bg-<?php echo $qrResult['httpCode'] == 200 ? 'success' : 'danger'; ?>">
                                            <?php echo $qrResult['httpCode']; ?>
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="info-panel">
                                <h5><i class="fas fa-cog me-2"></i>Ações Rápidas</h5>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary" onclick="checkInstanceStatus()">
                                        <i class="fas fa-heartbeat me-2"></i>Verificar Status
                                    </button>
                                    <button class="btn btn-outline-warning" onclick="restartInstance()">
                                        <i class="fas fa-redo me-2"></i>Reiniciar Instância
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="logoutInstance()">
                                        <i class="fas fa-sign-out-alt me-2"></i>Desconectar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Debug Info (expandible) -->
                    <div class="mt-4">
                        <div class="card">
                            <div class="card-header">
                                <button class="btn btn-link text-decoration-none p-0 fw-bold" 
                                        type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#debugInfo">
                                    <i class="fas fa-bug me-2"></i>Informações de Debug
                                    <i class="fas fa-chevron-down ms-2"></i>
                                </button>
                            </div>
                            <div class="collapse" id="debugInfo">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Sessão PHP:</h6>
                                            <pre class="bg-light p-2 rounded small"><?php 
                                                echo json_encode($_SESSION, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); 
                                            ?></pre>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Resposta da API:</h6>
                                            <pre class="bg-light p-2 rounded small"><?php 
                                                echo htmlspecialchars($qrResult['response'] ?: 'Nenhuma resposta'); 
                                            ?></pre>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Evolution API Dashboard - QR Code Generator</p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Dados globais
        const CONFIG = {
            instance: '<?php echo htmlspecialchars($instance); ?>',
            baseUrl: '<?php echo htmlspecialchars($baseUrl); ?>',
            apiKey: '<?php echo htmlspecialchars($apiKey); ?>',
            qrString: <?php echo json_encode($qrString); ?>,
            autoRefresh: true,
            refreshInterval: 30000 // 30 segundos
        };

        let refreshTimer;

        // Função para atualizar QR Code
        async function refreshQR() {
            const btn = document.getElementById('btnRefresh');
            const originalContent = btn.innerHTML;
            
            try {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Atualizando...';
                btn.disabled = true;
                
                showLoading();
                
                // Fazer requisição para atualizar QR
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=refresh_qr'
                });
                
                if (response.ok) {
                    // Recarregar a página para mostrar novo QR
                    window.location.reload();
                } else {
                    throw new Error('Erro na requisição');
                }
                
            } catch (error) {
                console.error('Erro ao atualizar QR:', error);
                showToast('Erro ao atualizar QR Code', 'error');
            } finally {
                btn.innerHTML = originalContent;
                btn.disabled = false;
                hideLoading();
            }
        }

        // Função para baixar QR Code
        function downloadQR() {
            const img = document.querySelector('#qrContainer img');
            if (img) {
                const link = document.createElement('a');
                link.download = `whatsapp-qr-${CONFIG.instance}-${Date.now()}.png`;
                link.href = img.src;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                showToast('QR Code baixado com sucesso!', 'success');
            } else {
                showToast('Nenhum QR Code disponível para download', 'error');
            }
        }

        // Função para copiar código QR
        function copyQRText() {
            if (CONFIG.qrString) {
                navigator.clipboard.writeText(CONFIG.qrString).then(() => {
                    showToast('Código QR copiado para a área de transferência!', 'success');
                }).catch(() => {
                    // Fallback para navegadores mais antigos
                    const textArea = document.createElement('textarea');
                    textArea.value = CONFIG.qrString;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showToast('Código QR copiado!', 'success');
                });
            } else {
                showToast('Nenhum código QR disponível', 'error');
            }
        }

        // Função para verificar status da instância
        async function checkInstanceStatus() {
            try {
                showToast('Verificando status da instância...', 'info');
                
                const response = await fetch(`${CONFIG.baseUrl}/instance/fetchInstances`, {
                    headers: {
                        'apikey': CONFIG.apiKey
                    }
                });
                
                const data = await response.json();
                console.log('Status:', data);
                
                // Procurar pela instância atual
                const currentInstance = data.find(inst => inst.instanceName === CONFIG.instance);
                if (currentInstance) {
                    showToast(`Status: ${currentInstance.status || 'Desconhecido'}`, 'success');
                } else {
                    showToast('Instância não encontrada', 'warning');
                }
                
            } catch (error) {
                console.error('Erro ao verificar status:', error);
                showToast('Erro ao verificar status da instância', 'error');
            }
        }

        // Função para reiniciar instância
        async function restartInstance() {
            if (!confirm('Tem certeza que deseja reiniciar a instância?')) return;
            
            try {
                showToast('Reiniciando instância...', 'info');
                
                const response = await fetch(`${CONFIG.baseUrl}/instance/restart/${CONFIG.instance}`, {
                    method: 'PUT',
                    headers: {
                        'apikey': CONFIG.apiKey
                    }
                });
                
                if (response.ok) {
                    showToast('Instância reiniciada com sucesso!', 'success');
                    setTimeout(() => refreshQR(), 2000);
                } else {
                    throw new Error('Falha ao reiniciar');
                }
                
            } catch (error) {
                console.error('Erro ao reiniciar:', error);
                showToast('Erro ao reiniciar instância', 'error');
            }
        }

        // Função para desconectar instância
        async function logoutInstance() {
            if (!confirm('Tem certeza que deseja desconectar a instância?')) return;
            
            try {
                showToast('Desconectando instância...', 'info');
                
                const response = await fetch(`${CONFIG.baseUrl}/instance/logout/${CONFIG.instance}`, {
                    method: 'DELETE',
                    headers: {
                        'apikey': CONFIG.apiKey
                    }
                });
                
                if (response.ok) {
                    showToast('Instância desconectada com sucesso!', 'success');
                    setTimeout(() => refreshQR(), 2000);
                } else {
                    throw new Error('Falha ao desconectar');
                }
                
            } catch (error) {
                console.error('Erro ao desconectar:', error);
                showToast('Erro ao desconectar instância', 'error');
            }
        }

        // Funções auxiliares
        function showLoading() {
            document.getElementById('loadingIndicator').style.display = 'block';
            document.getElementById('qrContent').style.opacity = '0.5';
        }

        function hideLoading() {
            document.getElementById('loadingIndicator').style.display = 'none';
            document.getElementById('qrContent').style.opacity = '1';
        }

        function updateLastUpdate() {
            const now = new Date();
            document.getElementById('lastUpdate').textContent = now.toLocaleTimeString('pt-BR');
        }

        function showToast(message, type = 'info') {
            const colors = {
                'success': '#28a745',
                'error': '#dc3545',
                'warning': '#ffc107',
                'info': '#17a2b8'
            };
            
            const icons = {
                'success': 'check-circle',
                'error': 'exclamation-triangle',
                'warning': 'exclamation-triangle',
                'info': 'info-circle'
            };

            const toast = document.createElement('div');
            toast.className = 'alert alert-dismissible fade show position-fixed';
            toast.style.cssText = `
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                border-left: 4px solid ${colors[type]};
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            
            toast.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-${icons[type]} me-2" style="color: ${colors[type]}"></i>
                    <span>${message}</span>
                    <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;

            document.body.appendChild(toast);

            setTimeout(() => {
                if (toast.parentNode) {
                    toast.remove();
                }
            }, 5000);
        }

        // Auto-refresh do QR Code
        function startAutoRefresh() {
            if (CONFIG.autoRefresh && CONFIG.qrString) {
                refreshTimer = setInterval(() => {
                    console.log('Auto-refreshing QR Code...');
                    refreshQR();
                }, CONFIG.refreshInterval);
                
                // Adicionar indicador visual
                const btn = document.getElementById('btnRefresh');
                btn.classList.add('auto-refresh');
            }
        }

        function stopAutoRefresh() {
            if (refreshTimer) {
                clearInterval(refreshTimer);
                document.getElementById('btnRefresh').classList.remove('auto-refresh');
            }
        }

        // Inicializar quando página carrega
        document.addEventListener('DOMContentLoaded', function() {
            console.log('QR Code Dashboard carregado');
            console.log('Config:', CONFIG);
            
            // Iniciar auto-refresh se QR estiver disponível
            if (CONFIG.qrString) {
                startAutoRefresh();
                showToast('QR Code carregado - Auto-refresh ativo', 'success');
            }
            
            // Atualizar timestamp inicial
            updateLastUpdate();
        });

        // Limpar timer quando página é fechada
        window.addEventListener('beforeunload', function() {
            stopAutoRefresh();
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'r':
                        e.preventDefault();
                        refreshQR();
                        break;
                    case 'd':
                        e.preventDefault();
                        downloadQR();
                        break;
                    case 'c':
                        e.preventDefault();
                        copyQRText();
                        break;
                }
            }
        });
    </script>
</body>
</html>