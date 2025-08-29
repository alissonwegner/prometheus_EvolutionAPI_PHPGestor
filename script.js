class EvolutionQRPortal {
    constructor() {
        this.initializeElements();
        this.bindEvents();
        this.currentQRData = null;
        
        this.initializePortal();
    }

    initializeElements() {
        this.elements = {
            qrCodeDisplay: document.getElementById('qrCodeDisplay'),
            refreshQR: document.getElementById('refreshQR'),
            downloadQR: document.getElementById('downloadQR'),
            loadingIndicator: document.getElementById('loadingIndicator'),
            qrStatus: document.getElementById('qrStatus'),
            lastUpdate: document.getElementById('lastUpdate')
        };
    }

    bindEvents() {
        this.elements.refreshQR.addEventListener('click', () => this.loadQRCode());
        this.elements.downloadQR.addEventListener('click', () => this.downloadQRCode());
    }

    async initializePortal() {
        // Carregar QR Code inicial
        await this.loadQRCode();
        
        this.showToast('Portal Evolution inicializado com sucesso!', 'success');
    }

    async loadQRCode() {
        try {
            this.showLoading();
            this.updateStatus('Carregando QR Code...', 'warning');
            
            // Aqui você fará a requisição para seu PHP
            // Substitua esta simulação pela sua lógica real
            const qrData = await this.fetchQRFromPHP();
            
            if (qrData) {
                this.displayQRCode(qrData);
                this.updateStatus('QR Code carregado com sucesso', 'success');
                this.updateLastUpdateTime();
            } else {
                throw new Error('Nenhum dado retornado do servidor Evolution');
            }
            
        } catch (error) {
            this.showError('Erro ao carregar QR Code: ' + error.message);
            this.updateStatus('Erro ao carregar QR Code', 'error');
            this.showToast('Erro ao carregar QR Code', 'error');
        } finally {
            this.hideLoading();
        }
    }

    async fetchQRFromPHP() {
        // SUBSTITUA ESTA SIMULAÇÃO pela sua requisição real ao PHP
        // Exemplo de como implementar:
        /*
        try {
            const response = await fetch('evolution_qr.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    action: 'generate_qr',
                    instance: 'default' 
                })
            });
            
            if (!response.ok) {
                throw new Error('Erro na requisição ao servidor');
            }
            
            const data = await response.json();
            return data;
        } catch (error) {
            throw error;
        }
        */
        
        // Simulação para demonstração - REMOVA ESTA PARTE
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    qrCodeImage: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzUwIiBoZWlnaHQ9IjM1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KICA8cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmZmZlIi8+CiAgPHRleHQgeD0iNTAlIiB5PSI0NSUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIyNCIgZmlsbD0iIzQ5YmM5NCIgdGV4dC1hbmNob3I9Im1pZGRsZSI+UVIgQ29kZTwvdGV4dD4KICA8dGV4dCB4PSI1MCUiIHk9IjU1JSIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjE2IiBmaWxsPSIjNmM3NTdkIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5Fc3RlIMOpIHVtIGV4ZW1wbG88L3RleHQ+Cjwvc3ZnPgo=',
                    qrCodeUrl: 'https://evolution-api.com/webhook/instance/abc123',
                    qrCodeText: 'QR Code para conexão Evolution API',
                    expiresIn: '5 minutos',
                    instanceId: 'instance_' + Date.now()
                });
            }, 1500);
        });
    }

    displayQRCode(qrData) {
        this.currentQRData = qrData;
        
        // Se tiver imagem base64 do QR Code
        if (qrData.qrCodeImage) {
            this.elements.qrCodeDisplay.innerHTML = `
                <div class="qr-code-container">
                    <img src="${qrData.qrCodeImage}" 
                         alt="QR Code Evolution" 
                         style="max-width: 350px; max-height: 350px; border-radius: 15px;"
                         class="img-fluid">
                </div>
            `;
        } 
        // Se tiver apenas texto/URL para gerar QR
        else if (qrData.qrCodeUrl || qrData.qrCodeText) {
            const qrText = qrData.qrCodeUrl || qrData.qrCodeText;
            const qrImageUrl = `https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=${encodeURIComponent(qrText)}&bgcolor=f8fffe&color=49bc94&margin=20`;
            
            this.elements.qrCodeDisplay.innerHTML = `
                <div class="qr-code-container">
                    <img src="${qrImageUrl}" 
                         alt="QR Code Evolution" 
                         style="max-width: 350px; max-height: 350px; border-radius: 15px;"
                         class="img-fluid">
                </div>
            `;
        }
        
        // Mostrar botões
        this.elements.downloadQR.style.display = 'inline-block';
    }

    downloadQRCode() {
        const img = this.elements.qrCodeDisplay.querySelector('img');
        if (img) {
            const link = document.createElement('a');
            link.download = `evolution-qr-${Date.now()}.png`;
            link.href = img.src;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            this.showToast('QR Code baixado com sucesso!', 'success');
        }
    }

    showLoading() {
        this.elements.loadingIndicator.style.display = 'block';
    }

    hideLoading() {
        this.elements.loadingIndicator.style.display = 'none';
    }

    updateStatus(message, type) {
        const statusClasses = {
            'success': 'status-success',
            'error': 'status-error',
            'warning': 'status-warning'
        };
        
        this.elements.qrStatus.innerHTML = `
            <span class="status-indicator ${statusClasses[type] || 'status-warning'}"></span>
            ${message}
        `;
    }

    updateLastUpdateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('pt-BR');
        this.elements.lastUpdate.textContent = timeString;
    }

    showError(message) {
        this.elements.qrCodeDisplay.innerHTML = `
            <div class="qr-code-container">
                <div class="qr-placeholder">
                    <i class="fas fa-exclamation-triangle fa-4x mb-3 text-danger"></i>
                    <h4 class="text-danger">Erro ao carregar QR Code</h4>
                    <p class="text-muted mb-0">${message}</p>
                </div>
            </div>
        `;
    }

    showToast(message, type = 'info') {
        const colors = {
            'success': '#49bc94',
            'error': '#dc2626',
            'info': '#3b82f6'
        };

        const toast = document.createElement('div');
        toast.className = 'custom-toast fade-in';
        toast.style.borderLeftColor = colors[type];
        toast.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'} me-2" style="color: ${colors[type]}"></i>
                <span>${message}</span>
                <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;

        const container = document.querySelector('.toast-container');
        container.appendChild(toast);

        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 4000);
    }
}

// Inicializar quando a página carregar
document.addEventListener('DOMContentLoaded', () => {
    new EvolutionQRPortal();
});

// Função global que pode ser chamada pelo PHP via JavaScript (opcional)
function updateQRCode(qrData) {
    if (window.evolutionQRInstance) {
        window.evolutionQRInstance.displayQRCode(qrData);
    }
}