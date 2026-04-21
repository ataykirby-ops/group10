<?php
?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-search" style="color:#1a3a5c;"></i> Search Auto Supply Parts</h1>
            <div style="margin-left: auto;">
                <a href="" onclick="history.back();return false;" class="btn"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>

        <div class="card" style="padding:20px;">
            <div style="display:flex; gap:12px; align-items:center; margin-bottom:16px;">
                <input id="parts-search" type="search" placeholder="Search parts by name, category, or SKU" style="flex:1; padding:10px; font-size:16px;">
                <button id="clear-search" class="btn btn-secondary">Clear</button>
            </div>

            <div id="results-count" style="margin-bottom:12px; color:var(--text-muted);"></div>

            <div id="results-list">
                <table id="results-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Part Name</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Type at least 2 characters to search</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('parts-search');
    const resultsTableBody = document.querySelector('#results-table tbody');
    const resultsCount = document.getElementById('results-count');
    const clearBtn = document.getElementById('clear-search');

    let lastQuery = '';

    function formatPrice(p) {
        return '₱' + parseFloat(p).toFixed(2);
    }

    async function doSearch(q) {
        if (!q || q.length < 2) {
            resultsTableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Type at least 2 characters to search</td></tr>';
            resultsCount.textContent = '';
            return;
        }

        try {
            const base = (window.APP_BASE_URL || '').replace(/\/$/, '');
            const resp = await fetch(`${base}/api/search.php?q=${encodeURIComponent(q)}&type=supplies`);
            if (!resp.ok) { resultsTableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Search error</td></tr>'; return; }
            const data = await resp.json();
            if (data.status !== 'success') {
                resultsTableBody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">${data.message || 'Search error'}</td></tr>`;
                resultsCount.textContent = '';
                return;
            }

            const items = data.results.supplies || [];
            resultsCount.textContent = items.length + ' result' + (items.length !== 1 ? 's' : '');

            if (items.length === 0) {
                resultsTableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">No matching parts found</td></tr>';
                return;
            }

            let html = '';
            items.forEach((it, idx) => {
                html += `<tr>
                    <td>${idx + 1}</td>
                    <td>${escapeHtml(it.part_name)}</td>
                    <td>${escapeHtml(it.category || '')}</td>
                    <td>${it.quantity}</td>
                    <td>${formatPrice(it.unit_price)}</td>
                    <td><a class="btn btn-sm" href="${it.url}">View</a></td>
                </tr>`;
            });

            resultsTableBody.innerHTML = html;
        } catch (err) {
            resultsTableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#dc3545;">Search failed</td></tr>';
            resultsCount.textContent = '';
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/[&<>\"']/g, function(m) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m]; });
    }

    let debounceTimer;
    searchInput.addEventListener('input', (e) => {
        const q = e.target.value.trim();
        lastQuery = q;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => doSearch(q), 250);
    });

    clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        resultsTableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Type at least 2 characters to search</td></tr>';
        resultsCount.textContent = '';
    });
</script>
