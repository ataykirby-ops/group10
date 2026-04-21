<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-boxes" style="color:#1a3a5c;"></i> Auto Supplies Management</h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button class="btn <?php echo $view === 'local' ? '' : 'btn-secondary'; ?>"
                    onclick="switchView('local')"><i class="fas fa-clipboard-list"></i> Local Inventory</button>
                <button class="btn <?php echo $view === 'kgcar' ? '' : 'btn-secondary'; ?>"
                    onclick="switchView('kgcar')"><i class="fas fa-store"></i> Direct Ordering</button>
                <a href="<?php echo base_url('views/supplies/search_list.php'); ?>" class="btn btn-outline" style="margin-left:8px;"><i class="fas fa-search"></i> Search Parts</a>
            </div>
        </div>

        <?php if (isset($toast)): ?>
            <div class="alert <?php echo 'alert-' . $toast['type']; ?>">
                <?php echo $toast['message']; ?>
            </div>
        <?php endif; ?>

        <div id="local-view" class="card" style="display: <?php echo $view === 'local' ? 'block' : 'none'; ?>">
            <h2 style="margin-bottom: 20px; color: var(--accent-color); font-family: 'Oswald', sans-serif;"><i class="fas fa-clipboard-list"></i> Local
                Inventory</h2>

            <form method="post" enctype="multipart/form-data"
                style="margin-bottom: 30px; background-color: var(--primary-dark); padding: 20px; border-radius: 2px; border: 1px solid var(--border-color);">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                    <input type="text" name="part" placeholder="Part Name" required>
                    <input type="number" name="qty" placeholder="Quantity" required>
                    <input type="number" name="min" placeholder="Min Stock" required>
                    <input type="number" name="price" step="0.01" placeholder="Unit Price" required>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input type="file" name="photo" accept="image/*" style="padding:6px;" />
                    </div>
                    <button name="save" type="submit" class="btn"><i class="fas fa-save"></i> Add Item</button>
                </div>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>#</th>
                        <th>Part Name</th>
                        <th>Shops</th>
                        <th>Action</th>
                        <th>Quantity</th>
                        <th>Min Stock</th>
                        <th>Unit Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    if (!empty($supplies)) {
                        foreach ($supplies as $row) {
                            $is_low = $row['quantity'] <= $row['min_stock'];
                            $status_color = $is_low ? 'var(--warning-color)' : 'var(--success-color)';
                            $status_text = $is_low ? '<i class="fas fa-exclamation-triangle"></i> Low Stock' : '<i class="fas fa-check-circle"></i> OK';
                            ?>
                            <tr>
                                <td style="width:72px;">
                                    <?php if (!empty($row['image_path'])): ?>
                                        <img src="/<?php echo htmlspecialchars($row['image_path']); ?>" alt="" style="height:48px; width:48px; object-fit:cover; border-radius:4px; border:1px solid var(--border-color);" />
                                    <?php else: ?>
                                        <div style="height:48px; width:48px; background:var(--primary-dark); border-radius:4px; display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:12px; border:1px solid var(--border-color);">No</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $i; ?>
                                </td>
                                <td style="font-weight: 500; font-family: Roboto; color: var(--text-main); width:120px;">
                                    <?php echo htmlspecialchars($row['part_name']); ?>
                                </td>
                                <td style="max-width:220px; color:var(--text-muted);">
                                    <?php echo !empty($row['shops']) ? htmlspecialchars($row['shops']) : '<span style="color:var(--text-muted);">—</span>'; ?>
                                </td>
                                <td style="width:160px; display:flex; gap:6px; align-items:center;">
                                    <a href="<?php echo basename((string) $_SERVER['PHP_SELF']); ?>?action=manage_mappings&supply_id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-outline" style="white-space:nowrap;">Manage Shops</a>
                                    <form method="post" onsubmit="return confirm('Remove this part from inventory?');" style="display:inline; margin-left:6px;">
                                        <input type="hidden" name="item_id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="submit" name="delete_item" class="btn btn-sm" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                                <td>
                                    <?php echo $row['quantity']; ?>
                                </td>
                                <td>
                                    <?php echo $row['min_stock']; ?>
                                </td>
                                <td>₱
                                    <?php echo number_format($row['unit_price'], 2); ?>
                                </td>
                                <td style="color: <?php echo $status_color; ?>; font-weight: bold;">
                                    <?php echo $status_text; ?>
                                </td>
                            </tr>
                            <?php
                            $i++;
                        }
                    } else {
                        echo "<tr><td colspan='9' style='text-align: center; color: var(--text-muted);'>No items in inventory</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div id="kgcar-view" class="card" style="display: <?php echo $view === 'kgcar' ? 'block' : 'none'; ?>">
            <h2 style="margin-bottom: 10px; color: var(--accent-color); font-family: 'Oswald', sans-serif;"><i class="fas fa-store"></i> Direct
                Ordering</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px;">Integrated partner products, ready to restock
                directly from this system</p>

            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock Available</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kgcar_products as $product): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($product['name']); ?>
                            </td>
                            <td><span
                                    style="background: var(--primary-dark); color: var(--text-muted); padding: 5px 10px; border-radius: 20px; font-size: 12px; border: 1px solid var(--border-color);">
                                    <?php echo $product['category']; ?>
                                </span>
                            </td>
                            <td><strong style="color: var(--accent-color);">₱
                                    <?php echo number_format($product['price'], 2); ?>
                                </strong>
                            </td>
                            <td>
                                <?php echo $product['stock']; ?> units
                            </td>
                            <td>
                                <form method="post" style="display: flex; gap: 5px;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="number" name="order_qty" min="1" max="<?php echo $product['stock']; ?>"
                                        value="1" style="width: 70px;">
                                    <button type="submit" name="order_from_kgcar" class="btn btn-sm"><i class="fas fa-box"></i> Restock</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function switchView(view) {
        document.getElementById('local-view').style.display = view === 'local' ? 'block' : 'none';
        document.getElementById('kgcar-view').style.display = view === 'kgcar' ? 'block' : 'none';

        const url = new URL(window.location);
        url.searchParams.set('view', view);
        window.history.pushState({}, '', url);
    }
</script>
