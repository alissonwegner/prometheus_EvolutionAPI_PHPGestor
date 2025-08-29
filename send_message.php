<?php
session_start();

// Pegar instância e apiKey da URL ou sessão
$instance = $_GET['instance'] ?? ($_SESSION['current_instance']['instanceName'] ?? null);
$apiKey   = $_GET['apikey']   ?? ($_SESSION['current_instance']['apiKey'] ?? null);

// Se não tiver instância, redireciona para criar.php
if (!$instance || !$apiKey) {
    header("Location: criar.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Enviar Mensagem - Evolution</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://kit.fontawesome.com/4a3b2d6e7c.js" crossorigin="anonymous"></script>
</head>
<body>
    <!-- Header -->
    <header class="header text-center">
        <h1>📩 Evolution - Enviar Mensagem</h1>
        <p>Instância conectada: <strong><?php echo htmlspecialchars($instance); ?></strong></p>
    </header>

    <!-- Container -->
    <main class="main-container">
        <div class="container">
            <div class="main-card fade-in">
                <div class="card-header-custom">
                    <h2>Envio de Mensagem</h2>
                    <p>Preencha os dados abaixo para enviar uma mensagem via WhatsApp</p>
                </div>
                <div class="card-body-custom">
                    <form id="sendMessageForm" method="POST" action="send_message.php" class="fade-in">
                        <input type="hidden" name="instance" value="<?php echo htmlspecialchars($instance); ?>">
                        <input type="hidden" name="apikey" value="<?php echo htmlspecialchars($apiKey); ?>">

                        <div class="info-panel">
                            <label for="phone">📱 Número de destino (com DDI e DDD):</label><br>
                            <input type="text" id="phone" name="phone" placeholder="55DDDNUMERO" required style="width:100%;padding:10px;border-radius:8px;border:1px solid var(--border-color);margin-top:5px;">
                        </div>

                        <div class="info-panel">
                            <label for="message">💬 Mensagem:</label><br>
                            <textarea id="message" name="message" rows="4" placeholder="Digite a mensagem aqui..." required style="width:100%;padding:10px;border-radius:8px;border:1px solid var(--border-color);margin-top:5px;"></textarea>
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn-custom btn-success-custom">
                                <i class="fas fa-paper-plane"></i> Enviar Mensagem
                            </button>
                            <a href="criar.php" class="btn-custom btn-outline-custom">
                                <i class="fas fa-plus-circle"></i> Nova Instância
                            </a>
                        </div>
                    </form>

                    <!-- Área de retorno -->
                    <div id="responseMessage" class="fade-in" style="margin-top:20px;"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>Evolution API - Portal de Mensagens</p>
    </footer>

    <!-- Toast Container -->
    <div class="toast-container"></div>

    <script src="script.js"></script>
    <script>
    // Captura o retorno do envio sem recarregar a página
    document.getElementById('sendMessageForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const responseBox = document.getElementById('responseMessage');

        try {
            const response = await fetch(this.action, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                responseBox.innerHTML = `<div class="info-panel" style="border-left-color: var(--success-color);">
                    ✅ Mensagem enviada com sucesso para ${formData.get('phone')}
                </div>`;
            } else {
                responseBox.innerHTML = `<div class="info-panel" style="border-left-color: var(--danger-color);">
                    ❌ Erro: ${data.error || 'Falha desconhecida'}
                </div>`;
            }
        } catch (error) {
            responseBox.innerHTML = `<div class="info-panel" style="border-left-color: var(--danger-color);">
                ❌ Erro de conexão com o servidor
            </div>`;
        }
    });
    </script>
</body>
</html>
