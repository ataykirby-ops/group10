<?php include __DIR__ . '/../../includes/topbar.php'; ?>
<div class="main-content">
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-store"></i> Manage Shop Availability</h1>
            <a href="<?php echo basename((string) $_SERVER['PHP_SELF']); ?>" class="btn btn-secondary" style="margin-left:12px;">Back to Inventory</a>
        </div>

        <?php if (isset($_SESSION['toast'])): $t = $_SESSION['toast']; unset($_SESSION['toast']); ?>
            <div class="alert alert-<?php echo $t['type']; ?>"><?php echo $t['message']; ?></div>
        <?php endif; ?>

        <div style="margin-bottom:20px; background:#fff; padding:18px; border-radius:8px; box-shadow:0 2px 6px rgba(16,24,40,0.04);">
            <h3 style="margin-bottom:10px;">Add / Update Mapping</h3>
            <form method="post" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <select name="supply_id" required style="min-width:260px; padding:8px; border:1px solid #e5e7eb; border-radius:6px;">
                    <option value="">Select Part</option>
                    <?php foreach ($all_supplies as $s): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo (isset($preselect_supply) && $preselect_supply === (int)$s['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['part_name']); ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="shop_id" required style="min-width:200px; padding:8px; border:1px solid #e5e7eb; border-radius:6px;">
                    <option value="">Select Shop</option>
                    <?php foreach ($shops as $sh): ?>
                        <option value="<?php echo $sh['id']; ?>"><?php echo htmlspecialchars($sh['shop_name']); ?></option>
                    <?php endforeach; ?>
                </select>

                <input type="number" name="mapping_qty" min="0" value="0" style="width:120px; padding:8px; border:1px solid #e5e7eb; border-radius:6px;" />
                <label style="display:flex; align-items:center; gap:6px; margin-left:6px;"><input type="checkbox" name="is_available" checked /> Available</label>
                <button type="submit" name="save_mapping" class="btn" style="margin-left:6px;">Save</button>
            </form>
        </div>

        <div style="background:#fff; padding:12px 14px; border-radius:8px; box-shadow:0 2px 6px rgba(16,24,40,0.04);">
            <h3 style="margin-bottom:12px;">Existing Mappings</h3>
            <div style="overflow:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead style="background:#f9fafb;">
                    <tr style="text-align:left;">
                        <th style="padding:8px 10px;">#</th>
                        <th style="padding:8px 10px;">Part</th>
                        <th style="padding:8px 10px;">Shop</th>
                        <th style="padding:8px 10px;">Qty</th>
                        <th style="padding:8px 10px;">Available</th>
                        <th style="padding:8px 10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $j = 1; foreach ($mappings as $map): ?>
                        <tr style="border-top:1px solid #eef2f7;">
                            <td style="padding:10px;"><?php echo $j++; ?></td>
                            <td style="padding:10px; max-width:320px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($map['part_name']); ?></td>
                            <td style="padding:10px;"><?php echo htmlspecialchars($map['shop_name']); ?></td>
                            <td style="padding:10px; width:80px;"><?php echo (int) $map['quantity']; ?></td>
                            <td style="padding:10px; width:80px;"><?php echo $map['is_available'] ? 'Yes' : 'No'; ?></td>
                            <td style="padding:10px;">
                                <form method="post" style="display:inline-block; margin-right:8px;">
                                    <input type="hidden" name="mapping_id" value="<?php echo (int) $map['id']; ?>" />
                                    <input type="number" name="mapping_qty" value="<?php echo (int) $map['quantity']; ?>" style="width:90px; display:inline-block; padding:6px; border:1px solid #e5e7eb; border-radius:6px;" />
                                    <label style="display:inline-block; margin-left:6px;"><input type="checkbox" name="is_available" <?php echo $map['is_available'] ? 'checked' : ''; ?> /> </label>
                                    <button type="submit" name="update_mapping" class="btn btn-sm" style="margin-left:8px;">Update</button>
                                </form>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="mapping_id" value="<?php echo (int) $map['id']; ?>" />
                                    <button type="submit" name="delete_mapping" class="btn btn-danger btn-sm" onclick="return confirm('Remove mapping?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
