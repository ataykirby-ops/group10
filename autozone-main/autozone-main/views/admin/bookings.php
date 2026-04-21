<?php
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';

$allStatuses = ['pending','approved','scheduled','in_progress','completed','cancelled','no_show'];
?>

<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <h1><i class="fas fa-calendar-alt" style="color:#1a3a5c;"></i> Bookings Management</h1>
                <p>Manage customer service bookings</p>
            </div>
        </div>

        <!-- Status filter tabs -->
        <div class="filter-tabs" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
            <a href="<?php echo base_url('admin/bookings'); ?>"
               class="filter-tab <?php echo ($statusFilter === '') ? 'active' : ''; ?>">
                All <span class="tab-count"><?php echo array_sum($statusCounts); ?></span>
            </a>
            <?php foreach ($allStatuses as $st): ?>
                <?php $cnt = $statusCounts[$st] ?? 0; if ($cnt === 0 && $statusFilter !== $st) continue; ?>
                <a href="<?php echo base_url('admin/bookings?status=' . $st); ?>"
                   class="filter-tab <?php echo ($statusFilter === $st) ? 'active' : ''; ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $st)); ?>
                    <span class="tab-count"><?php echo $cnt; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Bookings table -->
        <div class="card-section">
            <?php if (!empty($bookings)): ?>
            <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Shop</th>
                        <th>Date &amp; Time</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $bk): ?>
                    <tr id="booking-row-<?php echo (int) $bk['id']; ?>">
                        <td><?php echo (int) $bk['id']; ?></td>
                        <td><?php echo htmlspecialchars($bk['customer_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($bk['service_type'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($bk['shop_name'] ?? '—'); ?></td>
                        <td><?php
                            echo date('M d, Y', strtotime($bk['booking_date'] ?? $bk['created_at']));
                            if (!empty($bk['booking_time'])) {
                                echo ' ' . date('g:i A', strtotime($bk['booking_time']));
                            }
                        ?></td>
                        <td>₱<?php echo number_format($bk['price'] ?? 0, 2); ?></td>
                        <td>
                            <span class="status-badge <?php echo htmlspecialchars(strtolower($bk['status'])); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $bk['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $transitions = [
                                'pending' => ['scheduled','cancelled'],
                                'scheduled' => ['approved','cancelled','no_show'],
                                'approved' => ['in_progress','cancelled','no_show'],
                                'in_progress' => ['completed','cancelled'],
                            ];
                            $allowed = $transitions[strtolower($bk['status'])] ?? [];
                            if (!empty($allowed)):
                            ?>
                            <select
                                class="status-select"
                                data-booking-id="<?php echo (int) $bk['id']; ?>"
                                data-permission="services.manage"
                                data-permission-mode="replace"
                                data-permission-message="You can view bookings, but you need Manage access to change booking status."
                                onchange="updateBookingStatus(this)">
                                <option value="">Change…</option>
                                <?php foreach ($allowed as $opt): ?>
                                <option value="<?php echo $opt; ?>"><?php echo ucfirst(str_replace('_', ' ', $opt)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php else: ?>
                            <span style="color:#9ca3af;font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p><i class="fas fa-calendar-times"></i> No bookings found</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .filter-tabs { margin-bottom: 20px; }
    .filter-tab {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 500;
        text-decoration: none; color: #4b5563; background: #f3f4f6; transition: all .2s;
    }
    .filter-tab:hover { background: #e5e7eb; }
    .filter-tab.active { background: #667eea; color: #fff; }
    .tab-count { background: rgba(0,0,0,.1); padding: 2px 8px; border-radius: 12px; font-size: 11px; }
    .filter-tab.active .tab-count { background: rgba(255,255,255,.25); }

    .card-section { background: #fff; border-radius: 8px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table th { background: #f3f4f6; padding: 12px; text-align: left; font-weight: 600; color: #374151; border-bottom: 2px solid #e5e7eb; font-size: 13px; }
    .data-table td { padding: 12px; border-bottom: 1px solid #e5e7eb; font-size: 13px; }
    .data-table tr:hover { background: #f9fafb; }

    .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
    .status-badge.pending { background: #fef08a; color: #b45309; }
    .status-badge.approved { background: #dbeafe; color: #1e40af; }
    .status-badge.scheduled { background: #e0e7ff; color: #4338ca; }
    .status-badge.in_progress { background: #fef3c7; color: #92400e; }
    .status-badge.completed { background: #d1fae5; color: #065f46; }
    .status-badge.cancelled { background: #fee2e2; color: #991b1b; }
    .status-badge.no_show { background: #f3f4f6; color: #6b7280; }

    .status-select { padding: 4px 8px; border-radius: 4px; border: 1px solid #d1d5db; font-size: 12px; cursor: pointer; }

    .empty-state { text-align: center; padding: 40px 20px; color: #9ca3af; }
</style>

<script>
var csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;

function updateBookingStatus(selectEl) {
    var bookingId = selectEl.getAttribute('data-booking-id');
    var newStatus = selectEl.value;
    if (!newStatus) return;

    if (!confirm('Change booking #' + bookingId + ' to "' + newStatus.replace(/_/g, ' ') + '"?')) {
        selectEl.value = '';
        return;
    }

    fetch('<?php echo base_url("api/booking/update_status"); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({ booking_id: parseInt(bookingId), status: newStatus })
    })
    .then(function(r) { if (!r.ok) { throw new Error('Request failed'); } return r.json(); })
    .then(function(data) {
        if (data.ok) {
            location.reload();
        } else {
            alert(data.message || 'Failed to update booking');
            selectEl.value = '';
        }
    })
    .catch(function() {
        alert('Network error');
        selectEl.value = '';
    });
}
</script>
