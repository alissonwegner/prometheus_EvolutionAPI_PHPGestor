<?php
session_start();

$arquivoJson = '/var/www/instancia.json';

// Carregar instâncias
$instancias = [];
if (file_exists($arquivoJson)) {
    $conteudo = file_get_contents($arquivoJson);
    $instancias = json_decode($conteudo, true) ?: [];
}

$current = $_SESSION['current_instance'] ?? null;

// Estatísticas
$total = count($instancias);
$conectadas = count(array_filter($instancias, fn($i) => ($i['status'] ?? '') === 'connected'));
$desconectadas = $total - $conectadas;
$ultima = $total > 0 ? end($instancias) : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Evolution API</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet"> <!-- seu CSS custom -->
    <script src="https://kit.fontawesome.com/4a3b2d6e7c.js" crossorigin="anonymous"></script>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm custom-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-chart-line me-2"></i>Evolution Dashboard</a>
            <div class="d-flex">
                <a href="criar.php" class="btn btn-custom"><i class="fas fa-plus-circle me-2"></i>Criar Instância</a>
            </div>
                        <div class="d-flex">
                <a href="criar.php" class="btn btn-custom"><i class="fas fa-plus-circle me-2"></i>Criar Instância</a>
            </div>
        </div>
    </nav>

    <div class="container">

        <!-- Cards de Estatísticas -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted"><i class="fas fa-database me-2"></i>Total</h6>
                        <h2 class="fw-bold"><?php echo $total; ?></h2>
                        <p class="small mb-0">Instâncias Registradas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card connected shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted"><i class="fas fa-check-circle me-2"></i>Conectadas</h6>
                        <h2 class="fw-bold"><?php echo $conectadas; ?></h2>
                        <p class="small mb-0">Ativas no momento</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card disconnected shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted"><i class="fas fa-times-circle me-2"></i>Desconectadas</h6>
                        <h2 class="fw-bold"><?php echo $desconectadas; ?></h2>
                        <p class="small mb-0">Precisam reconectar</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card warning shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted"><i class="fas fa-clock me-2"></i>Última Criada</h6>
                        <h5 class="fw-bold"><?php echo $ultima ? htmlspecialchars($ultima['instanceName']) : '---'; ?></h5>
                        <p class="small mb-0"><?php echo $ultima ? htmlspecialchars($ultima['created_at']) : '---'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instância Atual -->
        <?php if ($current): ?>
        <div class="card shadow-sm mb-4 custom-panel">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="fas fa-star me-2"></i>Instância Atual na Sessão
            </div>
            <div class="card-body">
                <h5 class="mb-1"><?php echo htmlspecialchars($current['instanceName']); ?></h5>
                <p class="mb-1"><strong>Número:</strong> <?php echo htmlspecialchars($current['number'] ?? '---'); ?></p>
                <p class="mb-1"><strong>Criada em:</strong> <?php echo htmlspecialchars($current['created_at']); ?></p>
                <a href="qr_code.php?instance=<?php echo urlencode($current['instanceName']); ?>" class="btn btn-success btn-sm">
                    <i class="fas fa-qrcode me-1"></i>QR Code
                </a>
                <a href="send_message.php?instance=<?php echo urlencode($current['instanceName']); ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-paper-plane me-1"></i>Enviar Mensagem
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Lista de Instâncias -->
        <div class="card shadow-sm custom-panel">
            <div class="card-header bg-light fw-bold">
                <i class="fas fa-list me-2"></i>Instâncias Criadas
            </div>
            <div class="card-body">
                <?php if (!empty($instancias)): ?>
                <div class="table-responsive">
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
                            <?php foreach (array_reverse($instancias) as $inst): ?>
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
                                    <a href="qr_code.php?instance=<?php echo urlencode($inst['instanceName']); ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-qrcode"></i>
                                    </a>
                                    <a href="send_message.php?instance=<?php echo urlencode($inst['instanceName']); ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-paper-plane"></i>
                                    </a>
                                    <a href="use_instance.php?instance=<?php echo urlencode($inst['instanceName']); ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-check"></i> Usar
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p class="text-muted">Nenhuma instância criada ainda. <a href="criar.php">Criar agora</a>.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <footer class="bg-light text-center py-3 mt-4">
        <p class="mb-0">&copy; <?php echo date("Y"); ?> Evolution API Dashboard</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> <!-- seu JS -->
</body>
</html>
