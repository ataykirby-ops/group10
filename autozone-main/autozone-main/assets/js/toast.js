

class ToastNotification {
    constructor() {
        this.container = this.createContainer();
    }

    createContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        `;
        document.body.appendChild(container);
        return container;
    }

    show(message, type = 'info', duration = 4000) {
        const toast = document.createElement('div');
        
        const colors = {
            success: { bg: '#d4edda', text: '#155724', border: '#c3e6cb', icon: '✅' },
            error: { bg: '#f8d7da', text: '#721c24', border: '#f5c6cb', icon: '❌' },
            warning: { bg: '#fff3cd', text: '#856404', border: '#ffeaa7', icon: '⚠️' },
            info: { bg: '#d1ecf1', text: '#0c5460', border: '#bee5eb', icon: 'ℹ️' }
        };

        const color = colors[type] || colors.info;

        toast.style.cssText = `
            background: ${color.bg};
            color: ${color.text};
            border: 1px solid ${color.border};
            padding: 16px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideIn 0.3s ease-in-out;
            font-weight: 600;
            max-width: 400px;
        `;

        const icon = document.createElement('span');
        icon.textContent = color.icon;
        icon.style.fontSize = '20px';

        const text = document.createElement('span');
        text.textContent = message;
        text.style.flex = '1';

        const closeBtn = document.createElement('button');
        closeBtn.textContent = '✕';
        closeBtn.style.cssText = `
            background: none;
            border: none;
            color: ${color.text};
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            opacity: 0.6;
        `;

        closeBtn.addEventListener('click', () => {
            toast.style.animation = 'slideOut 0.3s ease-in-out';
            setTimeout(() => toast.remove(), 300);
        });

        toast.appendChild(icon);
        toast.appendChild(text);
        toast.appendChild(closeBtn);
        this.container.appendChild(toast);

        if (duration > 0) {
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.animation = 'slideOut 0.3s ease-in-out';
                    setTimeout(() => toast.remove(), 300);
                }
            }, duration);
        }
    }

    success(message, duration) { this.show(message, 'success', duration); }
    error(message, duration) { this.show(message, 'error', duration); }
    warning(message, duration) { this.show(message, 'warning', duration); }
    info(message, duration) { this.show(message, 'info', duration); }
}


const toast = new ToastNotification();


const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }

    @media (max-width: 640px) {
        #toast-container {
            left: 10px !important;
            right: 10px !important;
            max-width: none !important;
        }
    }
`;
document.head.appendChild(style);
