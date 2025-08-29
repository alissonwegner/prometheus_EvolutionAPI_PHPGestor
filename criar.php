<?php
session_start();

$baseUrl = "http://evolution_api:8080";
$apiKey = "D7rNQ9MfiNb5LlYRuQ73T81OYT40FEPF";
$arquivoJson = '/var/www/instancia.json';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'set_current') {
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
        $data = [
            'instanceName' => $instanceName,
            'token' => $apiKey,
            'number' => $number,
            'integration' => 'WHATSAPP-BAILEYS',
            'qrcode' => true
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "$baseUrl/instance/create",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "apikey: $apiKey"
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
        ]);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $retorno = json_decode($response, true);

        if ($httpCode == 201 || $httpCode == 200) {
            $_SESSION['current_instance'] = [
                'instanceName' => $instanceName,
                'apiKey' => $apiKey,
                'number' => $number,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $instancias = file_exists($arquivoJson) ? json_decode(file_get_contents($arquivoJson), true) : [];
            $retorno['created_at'] = date('Y-m-d H:i:s');
            $retorno['number'] = $number;
            $instancias[] = $retorno;
            file_put_contents($arquivoJson, json_encode($instancias, JSON_PRETTY_PRINT));

            $mensagem = 'Instância criada com sucesso!';
            $tipo_mensagem = 'success';
        } else {
            $mensagem = "Erro ao criar instância: " . ($retorno['message'] ?? 'Erro desconhecido');
            $tipo_mensagem = 'error';
        }
    }
}

// Instâncias já criadas
$instancias_existentes = [];
if (file_exists($arquivoJson)) {
    $instancias_existentes = json_decode(file_get_contents($arquivoJson), true) ?: [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Criar Instância - Evolution API</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <!-- Custom -->
  <link href="styles.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">
      <i class="fas fa-chart-line me-2"></i>Evolution Dashboard
    </a>
    <a href="index.php" class="btn btn-outline-light">
      <i class="fas fa-arrow-left me-2"></i>Voltar
    </a>
  </div>
</nav>

<div class="container">

  <!-- Alerta -->
  <?php if ($mensagem): ?>
  <div class="alert alert-<?php echo $tipo_mensagem === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
    <i class="fas fa-<?php echo $tipo_mensagem === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
    <?php echo htmlspecialchars($mensagem); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- Card Criar -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white fw-bold">
      <i class="fas fa-plus-circle me-2"></i>Criar Nova Instância
    </div>
    <div class="card-body">
      <form method="POST" class="needs-validation" novalidate>
        <div class="row mb-3">
          <div class="col-md-6">
            <label class="form-label fw-bold"><i class="fas fa-tag me-2"></i>Nome</label>
            <input type="text" name="instanceName" class="form-control" placeholder="empresa01" required>
            <div class="form-text">Somente letras, números, - e _</div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold"><i class="fas fa-phone me-2"></i>Número</label>
            <input type="tel" name="number" class="form-control" placeholder="5511999999999" required>
            <div class="form-text">Formato: DDI + DDD + Número</div>
          </div>
        </div>
        <div class="text-end">
          <button type="reset" class="btn btn-outline-secondary">
            <i class="fas fa-eraser me-2"></i>Limpar
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-plus-circle me-2"></i>Criar
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Sessão Atual -->
  <?php if (!empty($_SESSION['current_instance'])): ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white fw-bold">
      <i class="fas fa-star me-2"></i>Instância Atual
    </div>
    <div class="card-body">
      <p><strong>Nome:</strong> <?php echo htmlspecialchars($_SESSION['current_instance']['instanceName']); ?></p>
      <p><strong>Número:</strong> <?php echo htmlspecialchars($_SESSION['current_instance']['number']); ?></p>
      <a href="qr_code.php?instance=<?php echo urlencode($_SESSION['current_instance']['instanceName']); ?>" class="btn btn-success btn-sm">
        <i class="fas fa-qrcode me-1"></i>QR Code
      </a>
      <a href="send_message.php?instance=<?php echo urlencode($_SESSION['current_instance']['instanceName']); ?>" class="btn btn-primary btn-sm">
        <i class="fas fa-paper-plane me-1"></i>Enviar Mensagem
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- Lista de Instâncias -->
  <?php if (!empty($instancias_existentes)): ?>
  <div class="card shadow-sm">
    <div class="card-header bg-light fw-bold">
      <i class="fas fa-list me-2"></i>Instâncias Existentes
    </div>
    <div class="card-body table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-secondary">
          <tr>
            <th>Nome</th>
            <th>Número</th>
            <th>Status</th>
            <th>Criada em</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach (array_reverse($instancias_existentes) as $inst): ?>
          <tr>
            <td><?php echo htmlspecialchars($inst['instanceName']); ?></td>
            <td><?php echo htmlspecialchars($inst['number'] ?? '---'); ?></td>
            <td>
              <?php if (($inst['status'] ?? '') === 'connected'): ?>
                <span class="badge bg-success">Conectada</span>
              <?php else: ?>
                <span class="badge bg-danger">Desconectada</span>
              <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($inst['created_at'] ?? '---'); ?></td>
            <td>
              <a href="qr_code.php?instance=<?php echo urlencode($inst['instanceName']); ?>" class="btn btn-success btn-sm"><i class="fas fa-qrcode"></i></a>
              <a href="send_message.php?instance=<?php echo urlencode($inst['instanceName']); ?>" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

</div>

<footer class="bg-light text-center py-3 mt-4">
  <p class="mb-0">&copy; <?php echo date("Y"); ?> Evolution API Dashboard</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
