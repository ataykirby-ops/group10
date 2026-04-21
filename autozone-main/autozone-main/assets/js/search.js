/**
 * Global Search UI
 * Provides real-time search with autocomplete
 */

class SearchUI {
    constructor() {
        this.searchInput = document.querySelector('.search-bar input');
        this.searchContainer = document.querySelector('.search-bar');
        
        if (!this.searchInput) return;
        
        this.initSearch();
    }

    initSearch() {
        // Create dropdown container
        this.dropdown = document.createElement('div');
        this.dropdown.className = 'search-dropdown';
        this.dropdown.style.cssText = `
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-top: none;
            border-radius: 0 0 6px 6px;
            max-height: 400px;
            overflow-y: auto;
            display: none;
            z-index: 1000;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        `;
        
        this.searchContainer.style.position = 'relative';
        this.searchContainer.appendChild(this.dropdown);

        // Add event listeners
        this.searchInput.addEventListener('input', (e) => this.handleInput(e));
        this.searchInput.addEventListener('focus', (e) => this.handleFocus(e));
        document.addEventListener('click', (e) => this.handleClickOutside(e));
    }

    handleInput(e) {
        const query = e.target.value.trim();

        if (query.length < 2) {
            this.dropdown.style.display = 'none';
            return;
        }

        this.performSearch(query);
    }

    handleFocus(e) {
        if (e.target.value.length >= 2) {
            this.dropdown.style.display = 'block';
        }
    }

    handleClickOutside(e) {
        if (!this.searchContainer.contains(e.target)) {
            this.dropdown.style.display = 'none';
        }
    }

    async performSearch(query) {
        try {
            // Determine API root from the search input data attribute (set in topbar.php)
            const root = (this.searchInput && this.searchInput.dataset && this.searchInput.dataset.root) ? this.searchInput.dataset.root : '/';
            const normalizedRoot = root.endsWith('/') ? root : root + '/';
            const response = await fetch(`${normalizedRoot}api/search.php?q=${encodeURIComponent(query)}`);
            if (!response.ok) { this.renderError('Search failed. Please try again.'); return; }
            const data = await response.json();

            if (data.status === 'success') {
                this.renderResults(data);
            } else {
                this.renderError(data.message);
            }
        } catch (error) {
            this.renderError('Search failed. Please try again.');
        }
    }

    renderResults(data) {
        const { results, total } = data;
        
        if (total === 0) {
            this.dropdown.innerHTML = `
                <div style="padding: 20px; text-align: center; color: var(--text-secondary);">
                    <p>No results found</p>
                </div>
            `;
            this.dropdown.style.display = 'block';
            return;
        }

        let html = '';

        // Supplies
        if (results.supplies.length > 0) {
            html += '<div style="padding: 12px 0;">';
            html += '<div style="padding: 8px 16px; font-weight: 600; color: var(--text-secondary); font-size: 12px; text-transform: uppercase;">📦 Supplies</div>';
            results.supplies.forEach(item => {
                html += `
                    <a href="${item.url}" style="
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        padding: 12px 16px;
                        color: var(--text-primary);
                        text-decoration: none;
                        border-bottom: 1px solid var(--border-color);
                        transition: all 0.2s;
                    " onmouseover="this.style.background='var(--bg-tertiary)'" onmouseout="this.style.background='transparent'">
                        <span style="font-size: 16px;">📦</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600;">${this.escapeHtml(item.part_name)}</div>
                            <div style="font-size: 12px; color: var(--text-secondary);">
                                Stock: ${item.quantity} | Price: ₱${item.unit_price}
                            </div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        // Services
        if (results.services.length > 0) {
            html += '<div style="padding: 12px 0;">';
            html += '<div style="padding: 8px 16px; font-weight: 600; color: var(--text-secondary); font-size: 12px; text-transform: uppercase;">🔧 Services</div>';
            results.services.forEach(item => {
                html += `
                    <a href="${item.url}" style="
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        padding: 12px 16px;
                        color: var(--text-primary);
                        text-decoration: none;
                        border-bottom: 1px solid var(--border-color);
                        transition: all 0.2s;
                    " onmouseover="this.style.background='var(--bg-tertiary)'" onmouseout="this.style.background='transparent'">
                        <span style="font-size: 16px;">🔧</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600;">${this.escapeHtml(item.service_type)}</div>
                            <div style="font-size: 12px; color: var(--text-secondary);">
                                ₱${item.price}
                            </div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        // Shops
        if (results.shops.length > 0) {
            html += '<div style="padding: 12px 0;">';
            html += '<div style="padding: 8px 16px; font-weight: 600; color: var(--text-secondary); font-size: 12px; text-transform: uppercase;">🏪 Shops</div>';
            results.shops.forEach(item => {
                html += `
                    <a href="${item.url}" style="
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        padding: 12px 16px;
                        color: var(--text-primary);
                        text-decoration: none;
                        border-bottom: 1px solid var(--border-color);
                        transition: all 0.2s;
                    " onmouseover="this.style.background='var(--bg-tertiary)'" onmouseout="this.style.background='transparent'">
                        <span style="font-size: 16px;">🏪</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600;">${this.escapeHtml(item.shop_name)}</div>
                            <div style="font-size: 12px; color: var(--text-secondary);">
                                ${this.escapeHtml(item.location)} • ${this.escapeHtml(item.city)}
                            </div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        this.dropdown.innerHTML = html;
        this.dropdown.style.display = 'block';
    }

    renderError(message) {
        this.dropdown.innerHTML = `
            <div style="padding: 20px; text-align: center; color: #dc3545;">
                <p>${this.escapeHtml(message)}</p>
            </div>
        `;
        this.dropdown.style.display = 'block';
    }

    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
            return (text || '').toString().replace(/[&<>"']/g, m => map[m]);
    }
}


document.addEventListener('DOMContentLoaded', () => {
    new SearchUI();
});
