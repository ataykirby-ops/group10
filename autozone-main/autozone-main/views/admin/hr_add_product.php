<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($page_title ?? 'HR - Add Product'); ?></h1>
            <a href="<?php echo base_url('admin/hr/products'); ?>" class="btn btn-secondary">← Back to Products</a>
        </div>

        <div class="card">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" action="<?php echo base_url('admin/hr/products/create'); ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label>Product Name</label>
                        <input name="name" required class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>
                    <div>
                        <label>Price</label>
                        <input name="price" required type="number" step="0.01" class="form-control" value="<?php echo htmlspecialchars($_POST['price'] ?? '0.00'); ?>">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label>Image (optional)</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top:12px;" data-permission="hr.manage">Create Product</button>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
