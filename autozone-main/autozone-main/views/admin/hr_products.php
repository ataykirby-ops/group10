<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>HR - Products</h1>
            <a href="<?php echo base_url('admin/hr'); ?>" class="btn btn-secondary">← HR Dashboard</a>
            <a href="<?php echo base_url('admin/hr/products/add'); ?>" class="btn btn-primary" style="margin-left:8px;">Add Product</a>
        </div>

        <div class="card">
            <h2 class="section-title">Products</h2>
            <table class="data-table">
                <thead><tr><th>Image</th><th>Name</th><th>Description</th><th>Price</th></tr></thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td style="width:80px;">
                                <?php if (!empty($p['image_path'])): ?>
                                    <img src="<?php echo base_url($p['image_path']); ?>" style="max-width:72px; max-height:72px; object-fit:cover;">
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $p['description']); ?></td>
                            <td><?php echo htmlspecialchars(number_format((float) $p['price'], 2)); ?></td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-sm btn-secondary" href="<?php echo base_url('admin/hr/products/edit?id=' . $p['id']); ?>">Edit</a>
                                <form method="post" action="<?php echo base_url('admin/hr/products/delete'); ?>" style="display:inline-block; margin-left:6px;" onsubmit="return confirm('Delete product?');">
                                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
