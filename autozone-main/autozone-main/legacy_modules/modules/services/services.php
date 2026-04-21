<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(16));
    }
}

function validate_csrf($token) {
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

if (isset($_POST['save'])) {
    // CSRF check
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Invalid request (CSRF).'];
        header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
        exit();
    }
    $service = sanitize_input($_POST['service'] ?? '');
    $category = sanitize_input($_POST['category'] ?? 'General Service');
    $description = sanitize_input($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $duration = max(15, intval($_POST['duration_minutes'] ?? 60));
    $status = sanitize_input($_POST['status'] ?? 'available');

    $stmt = $conn->prepare("INSERT INTO auto_services(service_type, category, description, price, status, duration_minutes, estimated_duration) VALUES(?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sssdsii", $service, $category, $description, $price, $status, $duration, $duration);
        if ($stmt->execute()) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service added successfully'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error adding service: ' . $stmt->error];
        }
        $stmt->close();
    }
}

if (isset($_POST['update_status'])) {
    // CSRF check
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Invalid request (CSRF).'];
        header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
        exit();
    }
    $service_id = intval($_POST['service_id'] ?? 0);
    $status = sanitize_input($_POST['status'] ?? '');

    $stmt = $conn->prepare("UPDATE auto_services SET status = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $status, $service_id);
        if ($stmt->execute()) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service status updated successfully'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating service: ' . $stmt->error];
        }
        $stmt->close();
    }
}

// Handle delete service (soft-delete by setting status to inactive)
if (isset($_POST['delete_service'])) {
    // CSRF check
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Invalid request (CSRF).'];
        header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
        exit();
    }
    $delete_id = intval($_POST['service_id'] ?? 0);
    if ($delete_id > 0) {
        $dstmt = $conn->prepare("UPDATE auto_services SET status = 'inactive' WHERE id = ?");
        if ($dstmt) {
            $dstmt->bind_param('i', $delete_id);
            if ($dstmt->execute()) {
                $undoLink = "<a href='#' onclick=\"restoreService(" . (int)$delete_id . "); return false;\">Undo</a>";
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service removed. ' . $undoLink];
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to remove service: ' . $dstmt->error];
            }
            $dstmt->close();
        }
    }
    header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
    exit();
}

    // Handle restore service (undo soft-delete)
    if (isset($_POST['restore_service'])) {
        // CSRF check
        if (!validate_csrf($_POST['csrf_token'] ?? '')) {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Invalid request (CSRF).'];
            header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
            exit();
        }
        $restore_id = intval($_POST['service_id'] ?? 0);
        if ($restore_id > 0) {
            $rstmt = $conn->prepare("UPDATE auto_services SET status = 'available' WHERE id = ?");
            if ($rstmt) {
                $rstmt->bind_param('i', $restore_id);
                if ($rstmt->execute()) {
                    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service restored'];
                } else {
                    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to restore service: ' . $rstmt->error];
                }
                $rstmt->close();
            }
        }
        header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
        exit();
    }

$serviceStats = [];
$serviceStatsResult = $conn->query(
    "SELECT s.*, 
            COALESCE(bs.total_bookings, 0) AS total_bookings,
            COALESCE(bs.pending_bookings, 0) AS pending_bookings,
            COALESCE(bs.completed_bookings, 0) AS completed_bookings,
            bs.last_booked_at
     FROM auto_services s
     LEFT JOIN (
         SELECT b.service_id,
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN b.status IN ('pending','approved','scheduled','in_progress') THEN 1 ELSE 0 END) AS pending_bookings,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
                MAX(CONCAT(b.booking_date, ' ', b.booking_time)) AS last_booked_at
         FROM bookings b
         WHERE b.service_id IS NOT NULL
         GROUP BY b.service_id
     ) bs ON bs.service_id = s.id
     ORDER BY s.id DESC"
);
if ($serviceStatsResult) {
    $serviceStats = $serviceStatsResult->fetch_all(MYSQLI_ASSOC);
}

// Prepare shop mapping for services (if shop_services exists)
$serviceShops = [];
$hasShopServices = $conn->query("SHOW TABLES LIKE 'shop_services'");
$shopStmt = null;
if ($hasShopServices && $hasShopServices->num_rows > 0) {
    $shopStmt = $conn->prepare("SELECT s.shop_name FROM shop_services ss JOIN shops s ON s.id = ss.shop_id WHERE ss.service_id = ? AND s.status = 'active'");
    if ($shopStmt) {
        foreach ($serviceStats as $sr) {
            $sid = (int) ($sr['id'] ?? 0);
            $names = [];
            $shopStmt->bind_param('i', $sid);
            $shopStmt->execute();
            $res = $shopStmt->get_result();
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $names[] = $r['shop_name'];
                }
            }
            $serviceShops[$sid] = $names;
        }
        $shopStmt->close();
    }
}

$recentBookings = [];
$recentBookingsResult = $conn->query(
    "SELECT b.id, b.booking_id, b.booking_date, b.booking_time, b.status, b.estimated_cost,
            c.customer_name, sh.shop_name, s.service_type, s.category
     FROM bookings b
     JOIN customers c ON c.id = b.customer_id
     LEFT JOIN shops sh ON sh.id = b.shop_id
     LEFT JOIN auto_services s ON s.id = b.service_id
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 12"
);
if ($recentBookingsResult) {
    $recentBookings = $recentBookingsResult->fetch_all(MYSQLI_ASSOC);
}

$page_title = "Auto Services - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<!-- Main Content -->
<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <!-- Page Content -->
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-tools" style="color:#1a3a5c;"></i> Auto Services Management</h1>
            <p style="color:#64748b; margin-top:8px;">Service catalog and customer booking demand are connected here.</p>
        </div>

        <div class="container">
            <div class="card">
                <h2><i class="fas fa-plus-circle" style="color:#1a3a5c;"></i> Add New Service</h2>
                <form method="post"
                    style="background: #f5f7fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; align-items:start;">
                        <input type="text" name="service" placeholder="Service Type" required
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="text" name="category" placeholder="Category (e.g. Maintenance)" required
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        <textarea name="description" placeholder="Description"
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                        <input type="number" name="price" step="0.01" placeholder="Service Price" required
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        <input type="number" name="duration_minutes" min="15" step="15" value="60" placeholder="Duration (minutes)" required
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        <select name="status" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                            <option value="available">Available</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <button name="save" type="submit" class="btn btn-primary"
                            style="padding: 10px; font-weight: bold;"><i class="fas fa-save"></i> Add Service</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom: 15px;">
                    <h2 style="margin:0;"><i class="fas fa-inbox" style="color:#1a3a5c;"></i> Recent Customer Booking Requests</h2>
                    <a href="<?php echo base_url('admin/bookings'); ?>" class="btn btn-primary" style="text-decoration:none;">Open Booking Queue</a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Booking Ref</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Shop</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Estimated Cost</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $booking): ?>
                                <?php
                                $bookingStatus = strtolower((string) ($booking['status'] ?? 'pending'));
                                $badgeColor = $bookingStatus === 'completed' ? '#16a34a' : (in_array($bookingStatus, ['pending', 'approved', 'scheduled', 'in_progress'], true) ? '#2563eb' : '#dc2626');
                                $bookingRef = !empty($booking['booking_id']) ? $booking['booking_id'] : ('BK-' . (int) $booking['id']);
                                $bookingTransitions = [
                                    'pending' => ['approved', 'cancelled'],
                                    'approved' => ['scheduled', 'in_progress', 'cancelled'],
                                    'scheduled' => ['in_progress', 'cancelled'],
                                    'in_progress' => ['completed', 'no_show'],
                                ];
                                $allowedBookingActions = $bookingTransitions[$bookingStatus] ?? [];
                                ?>
                                <tr id="booking-row-<?php echo (int) $booking['id']; ?>">
                                    <td><strong><?php echo htmlspecialchars((string) $bookingRef); ?></strong></td>
                                    <td><?php echo htmlspecialchars((string) ($booking['customer_name'] ?? 'Customer')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($booking['service_type'] ?? 'Service')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($booking['category'] ?? 'General Service')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($booking['shop_name'] ?? 'Assigned Shop')); ?></td>
                                    <td><?php echo date('M d, Y', strtotime((string) ($booking['booking_date'] ?? 'now'))) . ' ' . date('h:i A', strtotime((string) ($booking['booking_time'] ?? '08:00:00'))); ?></td>
                                    <td><span class="booking-status-pill" id="booking-status-<?php echo (int) $booking['id']; ?>" style="background: <?php echo $badgeColor; ?>; color:white; padding:5px 10px; border-radius: 999px; font-size:12px; font-weight:600;"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $bookingStatus))); ?></span></td>
                                    <td>₱<?php echo number_format((float) ($booking['estimated_cost'] ?? 0), 2); ?></td>
                                    <td>
                                        <?php if (!empty($allowedBookingActions)): ?>
                                            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                                <select id="booking-action-<?php echo (int) $booking['id']; ?>" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; min-width:140px;">
                                                    <option value="">Change status...</option>
                                                    <?php foreach ($allowedBookingActions as $action): ?>
                                                        <option value="<?php echo htmlspecialchars($action); ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $action))); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-primary" style="padding:6px 10px; font-size:12px;" onclick="updateBookingFromServices(<?php echo (int) $booking['id']; ?>, this)">Apply</button>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:#94a3b8; font-size:12px;">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="9" style="text-align:center; color:#999;">No customer booking requests yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2><i class="fas fa-clipboard-list" style="color:#1a3a5c;"></i> Service Catalog and Booking Demand</h2>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Service Type</th>
                            <th>Category</th>
                            <th>Shops</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Duration</th>
                            <th>Total Bookings</th>
                            <th>Open Bookings</th>
                            <th>Completed</th>
                            <th>Last Booked</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        if (!empty($serviceStats)) {
                            foreach ($serviceStats as $row) {
                                $serviceStatus = strtolower((string) ($row['status'] ?? 'available'));
                                $status_color = in_array($serviceStatus, ['available', 'active'], true) ? '#16a34a' : '#6b7280';
                                echo "<tr>";
                                echo "<td>$i</td>";
                                echo "<td><strong>" . htmlspecialchars($row['service_type']) . "</strong></td>";
                                echo "<td>" . htmlspecialchars((string) ($row['category'] ?? 'General Service')) . "</td>";
                                // Shops offering this service (if any)
                                $shopsList = '';
                                $sid = (int) $row['id'];
                                if (isset($serviceShops[$sid]) && is_array($serviceShops[$sid]) && count($serviceShops[$sid]) > 0) {
                                    $shopsList = htmlspecialchars(implode(', ', $serviceShops[$sid]));
                                } else {
                                    $shopsList = '<span style="color:#94a3b8;">All/Unassigned</span>';
                                }
                                echo "<td>" . $shopsList . "</td>";
                                echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                                echo "<td>₱" . number_format($row['price'], 2) . "</td>";
                                echo "<td>" . (int) ($row['duration_minutes'] ?? $row['estimated_duration'] ?? 60) . " min</td>";
                                echo "<td>" . (int) ($row['total_bookings'] ?? 0) . "</td>";
                                echo "<td>" . (int) ($row['pending_bookings'] ?? 0) . "</td>";
                                echo "<td>" . (int) ($row['completed_bookings'] ?? 0) . "</td>";
                                echo "<td>" . (!empty($row['last_booked_at']) ? date('M d, Y h:i A', strtotime((string) $row['last_booked_at'])) : 'Never') . "</td>";
                                echo "<td><span style='background: $status_color; color: white; padding: 5px 10px; border-radius: 5px;'>" . htmlspecialchars(ucfirst($serviceStatus)) . "</span></td>";
                                echo "<td>" . date('M d, Y', strtotime($row['created_at'])) . "</td>";
                                echo "<td>";
                                echo "<form method='post' style='display: inline; margin-right:6px;'>";
                                echo "<input type='hidden' name='service_id' value='" . $row['id'] . "'>";
                                echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token']) . "'>";
                                echo "<select name='status' style='padding: 5px; margin-right:6px;'>";
                                echo "<option value='available' " . ($serviceStatus === 'available' ? 'selected' : '') . ">Available</option>";
                                echo "<option value='active' " . ($serviceStatus === 'active' ? 'selected' : '') . ">Active</option>";
                                echo "<option value='inactive' " . ($serviceStatus === 'inactive' ? 'selected' : '') . ">Inactive</option>";
                                echo "</select>";
                                echo "<button type='submit' name='update_status' class='btn btn-primary' style='padding: 5px 10px; cursor: pointer; font-size: 12px;'>Update</button>";
                                echo "</form>";
                                echo "<a href='" . htmlspecialchars(base_url('admin/bookings')) . "' class='btn btn-primary' style='padding:5px 10px; font-size:12px; text-decoration:none; margin-right:6px;'>View Bookings</a>";
                                // Show Restore for inactive services, otherwise show Delete
                                if ($serviceStatus === 'inactive') {
                                    echo "<form method='post' style='display:inline;' onsubmit=\"return confirm('Restore this service?');\">";
                                    echo "<input type='hidden' name='service_id' value='" . $row['id'] . "'>";
                                    echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token']) . "'>";
                                    echo "<button type='submit' name='restore_service' class='btn btn-success' style='padding:5px 10px; font-size:12px; margin-left:4px;'>Restore</button>";
                                    echo "</form>";
                                } else {
                                    echo "<form method='post' style='display:inline;' onsubmit=\"return confirm('Remove this service?');\">";
                                    echo "<input type='hidden' name='service_id' value='" . $row['id'] . "'>";
                                    echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($_SESSION['csrf_token']) . "'>";
                                    echo "<button type='submit' name='delete_service' class='btn btn-danger' style='padding:5px 10px; font-size:12px; margin-left:4px;'>Delete</button>";
                                    echo "</form>";
                                }
                                echo "</td>";
                                echo "</tr>";
                                $i++;
                            }
                        } else {
                            echo "<tr><td colspan='13' style='text-align: center; color: #999;'>No services recorded</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const servicesBookingStatusApi = '<?php echo base_url('api/booking/update_status.php'); ?>';

    function updateBookingBadge(bookingId, status) {
        const el = document.getElementById(`booking-status-${bookingId}`);
        if (!el) {
            return;
        }

        const normalized = String(status || 'pending').toLowerCase();
        const colors = {
            pending: '#2563eb',
            approved: '#2563eb',
            scheduled: '#2563eb',
            in_progress: '#2563eb',
            completed: '#16a34a',
            cancelled: '#dc2626',
            no_show: '#dc2626'
        };

        el.style.background = colors[normalized] || '#64748b';
        el.textContent = normalized.replace(/_/g, ' ').replace(/\b\w/g, (m) => m.toUpperCase());
    }

    async function updateBookingFromServices(bookingId, button) {
        const select = document.getElementById(`booking-action-${bookingId}`);
        if (!select || !select.value) {
            if (typeof toast !== 'undefined') {
                toast.warning('Select a booking status first.');
            }
            return;
        }

        const newStatus = select.value;
        if (button) {
            button.disabled = true;
        }

        try {
            const response = await fetch(servicesBookingStatusApi, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ booking_id: Number(bookingId), status: newStatus })
            });

            if (!response.ok) {
                const errData = await response.json().catch(() => ({}));
                throw new Error(errData.message || 'Unable to update booking status.');
            }
            const data = await response.json();
            if (!data.ok) {
                throw new Error(data.message || 'Unable to update booking status.');
            }

            updateBookingBadge(bookingId, newStatus);
            select.value = '';

            if (typeof toast !== 'undefined') {
                toast.success('Booking updated to ' + newStatus.replace(/_/g, ' ') + '.');
            }

            setTimeout(() => window.location.reload(), 500);
        } catch (error) {
            if (typeof toast !== 'undefined') {
                toast.error(error.message || 'Unable to update booking status.');
            } else {
                alert(error.message || 'Unable to update booking status.');
            }
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    }

    // Restore service via Ajax (used by Undo link in toast)
    async function restoreService(serviceId) {
        if (!confirm('Restore this service?')) return;
        try {
            const form = new FormData();
            form.append('restore_service', '1');
            form.append('service_id', String(serviceId));
            form.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>');

            const resp = await fetch(window.location.href, { method: 'POST', body: form });
            if (!resp.ok) throw new Error('Restore request failed');
            // Reload to show updated list and toast
            window.location.reload();
        } catch (err) {
            if (typeof toast !== 'undefined') {
                toast.error(err.message || 'Unable to restore service');
            } else {
                alert(err.message || 'Unable to restore service');
            }
        }
    }
</script>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
