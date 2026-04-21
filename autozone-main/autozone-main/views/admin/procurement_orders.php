<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Procurement - Purchase Orders</h1>
            <a href="<?php echo base_url('admin/procurement'); ?>" class="btn btn-secondary">← Procurement Dashboard</a>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <h2 class="section-title">Create Purchase Order</h2>
            <form method="post" action="<?php echo base_url('modules/procurement_actions.php'); ?>" id="create-po-form">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="items_json" id="items_json_hidden">
                <div style="margin-bottom:14px;">
                    <label>Supplier</label>
                    <select name="supplier_id" required class="form-control">
                        <?php while ($s = $suppliers->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['supplier_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Items</label>
                    <table style="width:100%;border-collapse:collapse;margin-bottom:8px;" id="po-items-table">
                        <thead>
                            <tr style="background:#f5f5f5;">
                                <th style="padding:6px 8px;text-align:left;">Part / Supply</th>
                                <th style="padding:6px 8px;text-align:left;width:100px;">Qty</th>
                                <th style="padding:6px 8px;text-align:left;width:130px;">Unit Price (₱)</th>
                                <th style="padding:6px 8px;width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="po-items-body">
                            <tr class="po-item-row">
                                <td style="padding:4px 6px;">
                                    <select class="form-control item-supply" required>
                                        <option value="">-- Select supply --</option>
                                        <?php foreach ($auto_supplies_list as $sup): ?>
                                            <option value="<?php echo $sup['id']; ?>" data-price="<?php echo $sup['unit_price']; ?>">
                                                <?php echo htmlspecialchars($sup['part_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="padding:4px 6px;"><input type="number" class="form-control item-qty" min="1" value="1" required></td>
                                <td style="padding:4px 6px;"><input type="number" class="form-control item-price" min="0" step="0.01" value="0" required></td>
                                <td style="padding:4px 6px;"><button type="button" class="btn btn-sm" style="color:#c00;" onclick="removePORow(this)">✕</button></td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addPORow()">+ Add Item</button>
                </div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    style="margin-top:14px;"
                    data-permission="procurement.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view procurement orders, but you need Manage access to create purchase orders."
                >Create PO</button>
            </form>
            <script>
            var suppliesData = <?php echo json_encode($auto_supplies_list); ?>;

            function addPORow() {
                var tbody = document.getElementById('po-items-body');
                var first = tbody.querySelector('.po-item-row');
                var clone = first.cloneNode(true);
                clone.querySelectorAll('select, input').forEach(function(el) {
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                    else if (el.classList.contains('item-qty')) el.value = 1;
                    else if (el.classList.contains('item-price')) el.value = 0;
                });
                tbody.appendChild(clone);
            }

            function removePORow(btn) {
                var rows = document.querySelectorAll('#po-items-body .po-item-row');
                if (rows.length > 1) btn.closest('tr').remove();
            }

            document.getElementById('po-items-body').addEventListener('change', function(e) {
                if (e.target.classList.contains('item-supply')) {
                    var opt = e.target.selectedOptions[0];
                    var price = opt ? (opt.getAttribute('data-price') || 0) : 0;
                    e.target.closest('tr').querySelector('.item-price').value = price;
                }
            });

            document.getElementById('create-po-form').addEventListener('submit', function(e) {
                var rows = document.querySelectorAll('#po-items-body .po-item-row');
                var items = [];
                var valid = true;
                rows.forEach(function(row) {
                    var sid = row.querySelector('.item-supply').value;
                    var qty = parseInt(row.querySelector('.item-qty').value, 10);
                    var price = parseFloat(row.querySelector('.item-price').value);
                    if (!sid || isNaN(qty) || qty < 1 || isNaN(price) || price < 0) { valid = false; return; }
                    items.push({supply_id: parseInt(sid, 10), quantity: qty, unit_price: price});
                });
                if (!valid || items.length === 0) {
                    e.preventDefault();
                    alert('Please fill in all item fields correctly.');
                    return;
                }
                document.getElementById('items_json_hidden').value = JSON.stringify(items);
            });
            </script>
        </div>

        <div class="card">
            <h2 class="section-title">Existing Orders</h2>
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Supplier</th><th>Total</th><th>Status</th><th>Created By</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($row = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['creator'] ?? '-'); ?></td>
                            <td>
                                <a href="<?php echo base_url('admin/procurement/orders/view') . '?id=' . $row['id']; ?>" class="btn btn-sm">View</a>
                                <?php if (in_array($row['status'], ['draft', 'pending'])): ?>
                                    <form method="post" action="<?php echo base_url('modules/procurement_actions.php'); ?>" style="display:inline">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-success btn-sm"
                                            data-permission="procurement.approve"
                                            data-permission-mode="replace"
                                            data-permission-message="You can view procurement orders, but you need Approve access to approve this order."
                                        >Approve</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($row['status'] === 'approved'): ?>
                                    <form method="post" action="<?php echo base_url('modules/procurement_actions.php'); ?>" style="display:inline">
                                        <input type="hidden" name="action" value="receive">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-primary btn-sm"
                                            data-permission="procurement.manage"
                                            data-permission-mode="replace"
                                            data-permission-message="You can view procurement orders, but you need Manage access to mark orders as received."
                                        >Mark Received</button>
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
