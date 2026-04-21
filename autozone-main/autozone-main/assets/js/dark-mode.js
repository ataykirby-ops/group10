

class DarkModeManager {
    constructor() {
        this.isDarkMode = localStorage.getItem('darkMode') === 'true';
        this.init();
    }

    init() {
        if (this.isDarkMode) {
            this.enableDarkMode();
        }
        this.injectStyles();
    }

    injectStyles() {
        const style = document.createElement('style');
        style.textContent = `
            /* Dark Mode Variables */
            :root {
                --bg-primary: #ffffff;
                --bg-secondary: #f5f7fa;
                --bg-tertiary: #eeeeee;
                --text-primary: #1a2332;
                --text-secondary: #a0aec0;
                --text-tertiary: #666666;
                --border-color: #e2e8f0;
                --shadow-color: rgba(0, 0, 0, 0.05);
                --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
                --sidebar-bg: linear-gradient(180deg, #1a2332 0%, #0f1823 100%);
            }

            body.dark-mode {
                --bg-primary: #1a1f2e;
                --bg-secondary: #0f1419;
                --bg-tertiary: #272d3a;
                --text-primary: #e8ecf1;
                --text-secondary: #a0aec0;
                --text-tertiary: #999999;
                --border-color: #3a4556;
                --shadow-color: rgba(0, 0, 0, 0.3);
                --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
                --sidebar-bg: linear-gradient(180deg, #0f1419 0%, #0a0d14 100%);
            }

            /* Light Mode */
            body {
                background: var(--bg-secondary);
                color: var(--text-primary);
            }

            .sidebar {
                background: var(--sidebar-bg);
            }

            .top-bar {
                background: var(--bg-primary);
                box-shadow: 0 2px 8px var(--shadow-color);
                border-bottom: 1px solid var(--border-color);
            }

            .card, .modal-content, .sidebar-card, .metric-card, .supplier-card, .shop-card {
                background: var(--bg-primary);
                box-shadow: var(--card-shadow);
                border-color: var(--border-color);
            }

            .page-header h1 {
                color: var(--text-primary);
            }

            .page-header p, .metric-description, .stat-label, .info-label {
                color: var(--text-secondary);
            }

            .search-bar input {
                background: var(--bg-primary);
                color: var(--text-primary);
                border-color: var(--border-color);
            }

            .search-bar input:focus {
                border-color: #1a3a5c;
            }

            .user-info .name {
                color: var(--text-primary);
            }

            .form-group label {
                color: var(--text-primary);
            }

            .form-group input, .form-group textarea {
                background: var(--bg-tertiary);
                color: var(--text-primary);
                border-color: var(--border-color);
            }

            .form-group input:focus, .form-group textarea:focus {
                border-color: #1a3a5c;
                background: var(--bg-primary);
            }

            .stat-item {
                border-bottom-color: var(--border-color);
                color: var(--text-primary);
            }

            .info-value {
                color: var(--text-tertiary);
            }

            table {
                background: var(--bg-primary);
                color: var(--text-primary);
                border-color: var(--border-color);
            }

            thead {
                background: var(--bg-tertiary);
                color: var(--text-primary);
            }

            tr:hover {
                background: var(--bg-tertiary);
            }

            .modal {
                background: rgba(0, 0, 0, 0.5);
            }

            .alert {
                color: inherit;
            }

            .back-link {
                color: var(--text-primary);
            }

            .back-link:hover {
                color: #2d5a8c;
            }

            /* Smooth transition */
            * {
                transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
            }

            .sidebar, .top-bar, .card {
                transition: background-color 0.3s ease, box-shadow 0.3s ease;
            }
        `;
        document.head.appendChild(style);
    }

    enableDarkMode() {
        document.body.classList.add('dark-mode');
        localStorage.setItem('darkMode', 'true');
        this.isDarkMode = true;
        this.updateToggleButton();
    }

    disableDarkMode() {
        document.body.classList.remove('dark-mode');
        localStorage.setItem('darkMode', 'false');
        this.isDarkMode = false;
        this.updateToggleButton();
    }

    toggle() {
        if (this.isDarkMode) {
            this.disableDarkMode();
        } else {
            this.enableDarkMode();
        }
    }

    updateToggleButton() {
        const btn = document.getElementById('darkModeToggle');
        if (btn) {
            btn.innerHTML = this.isDarkMode ? '☀️' : '🌙';
            btn.title = this.isDarkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode';
        }
    }
}

const darkModeManager = new DarkModeManager();

if (typeof module !== 'undefined' && module.exports) {
    module.exports = DarkModeManager;
}
