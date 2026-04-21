<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Accounting - Invoices</h1>
            <a href="<?php echo base_url('admin/accounting'); ?>" class="btn btn-secondary">← Accounting Dashboard</a>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <h2 class="section-title">Create Invoice</h2>
            <form method="post" action="<?php echo base_url('modules/accounting_actions.php'); ?>" id="create-invoice-form">
                <input type="hidden" name="action" value="create_invoice">
                <input type="hidden" name="items_json" id="invoice_items_json_hidden">
                <div style="margin-bottom:14px;">
                    <label>Customer</label>
                    <select name="customer_id" class="form-control">
                        <option value="">-- Walk-in / None --</option>
                        <?php while ($c = $customers->fetch_assoc()): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['customer_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label>Items</label>
                    <table style="width:100%;border-collapse:collapse;margin-bottom:8px;" id="invoice-items-table">
                        <thead>
                            <tr style="background:#f5f5f5;">
                                <th style="padding:6px 8px;text-align:left;">Part / Supply</th>
                                <th style="padding:6px 8px;text-align:left;">Description</th>
                                <th style="padding:6px 8px;text-align:left;width:90px;">Qty</th>
                                <th style="padding:6px 8px;text-align:left;width:130px;">Unit Price (&#8369;)</th>
                                <th style="padding:6px 8px;width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="invoice-items-body">
                            <tr class="inv-item-row">
                                <td style="padding:4px 6px;">
                                    <select class="form-control inv-supply">
                                        <option value="">-- Select supply --</option>
                                        <?php foreach ($auto_supplies_list as $sup): ?>
                                            <option value="<?php echo $sup['id']; ?>" data-price="<?php echo $sup['unit_price']; ?>" data-name="<?php echo htmlspecialchars($sup['part_name']); ?>">
                                                <?php echo htmlspecialchars($sup['part_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="padding:4px 6px;"><input type="text" class="form-control inv-desc" placeholder="Description"></td>
                                <td style="padding:4px 6px;"><input type="number" class="form-control inv-qty" min="1" value="1" required></td>
                                <td style="padding:4px 6px;"><input type="number" class="form-control inv-price" min="0" step="0.01" value="0" required></td>
                                <td style="padding:4px 6px;"><button type="button" class="btn btn-sm" style="color:#c00;" onclick="removeInvRow(this)">&#10005;</button></td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addInvRow()">+ Add Item</button>
                </div>
                <div style="margin-bottom:14px;"><label>Due Date</label><input type="date" name="due_date" class="form-control"></div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    style="margin-top:4px;"
                    data-permission="accounting.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view invoices, but you need Manage access to create invoices."
                >Create Invoice</button>
            </form>
            <script>
            function addInvRow() {
                var tbody = document.getElementById('invoice-items-body');
                var first = tbody.querySelector('.inv-item-row');
                var clone = first.cloneNode(true);
                clone.querySelectorAll('select, input').forEach(function(el) {
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                    else if (el.classList.contains('inv-qty')) el.value = 1;
                    else if (el.classList.contains('inv-price')) el.value = 0;
                    else if (el.classList.contains('inv-desc')) el.value = '';
                });
                tbody.appendChild(clone);
            }

            function removeInvRow(btn) {
                var rows = document.querySelectorAll('#invoice-items-body .inv-item-row');
                if (rows.length > 1) btn.closest('tr').remove();
            }

            document.getElementById('invoice-items-body').addEventListener('change', function(e) {
                if (e.target.classList.contains('inv-supply')) {
                    var opt = e.target.selectedOptions[0];
                    var row = e.target.closest('tr');
                    row.querySelector('.inv-price').value = opt ? (opt.getAttribute('data-price') || 0) : 0;
                    var desc = row.querySelector('.inv-desc');
                    if (desc.value === '') desc.value = opt ? (opt.getAttribute('data-name') || '') : '';
                }
            });

            document.getElementById('create-invoice-form').addEventListener('submit', function(e) {
                var rows = document.querySelectorAll('#invoice-items-body .inv-item-row');
                var items = [];
                var valid = true;
                rows.forEach(function(row) {
                    var sid   = row.querySelector('.inv-supply').value;
                    var desc  = row.querySelector('.inv-desc').value.trim();
                    var qty   = parseInt(row.querySelector('.inv-qty').value, 10);
                    var price = parseFloat(row.querySelector('.inv-price').value);
                    if (isNaN(qty) || qty < 1 || isNaN(price) || price < 0) { valid = false; return; }
                    var item = {description: desc || 'Item', quantity: qty, unit_price: price};
                    if (sid) item.supply_id = parseInt(sid, 10);
                    items.push(item);
                });
                if (!valid || items.length === 0) {
                    e.preventDefault();
                    alert('Please fill in all item fields correctly.');
                    return;
                }
                document.getElementById('invoice_items_json_hidden').value = JSON.stringify(items);
            });
            </script>
        </div>

        <div class="card">
            <h2 class="section-title">Existing Invoices</h2>
            <table class="data-table">
                <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Created By</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($row = $invoices->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['invoice_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['customer_name'] ?? 'Walk-in'); ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['creator'] ?? '-'); ?></td>
                            <td>
                                <a href="<?php echo base_url('admin/accounting/invoices/view') . '?id=' . $row['id']; ?>" class="btn btn-sm">View</a>
                                <?php if ($row['status'] !== 'paid'): ?>
                                    <form method="post" action="<?php echo base_url('modules/accounting_actions.php'); ?>" style="display:inline">
                                        <input type="hidden" name="action" value="mark_paid">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-success btn-sm"
                                            data-permission="accounting.manage"
                                            data-permission-mode="replace"
                                            data-permission-message="You can view invoices, but you need Manage access to mark invoices as paid."
                                        >Mark Paid</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
