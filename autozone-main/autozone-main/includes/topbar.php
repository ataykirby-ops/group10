<?php
/**
 * includes/topbar.php — Top navigation bar.
 *
 * Uses base_url() helper for consistent path resolution.
 */
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../app/Core/helpers.php';
}

$can_poll_notifications = isset($_SESSION['user_id']) && !isset($_SESSION['customer_id']);
?>
<style>
    .topbar-right {
        position: relative;
    }

    .notif-btn {
        border: 1px solid #d1d5db;
        border-radius: 999px;
        background: #fff;
        color: #111827;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
    }

    .notif-badge {
        position: absolute;
        top: -4px;
        right: -2px;
        min-width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #b91c1c;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        line-height: 18px;
        text-align: center;
        display: none;
        padding: 0 5px;
    }

    .notif-badge.show {
        display: block;
    }

    .notif-panel {
        position: absolute;
        top: 52px;
        right: 130px;
        width: min(380px, calc(100vw - 24px));
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.15);
        z-index: 999;
        display: none;
        overflow: hidden;
    }

    .notif-panel.open {
        display: block;
    }

    .notif-panel-header {
        padding: 12px 14px;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
        font-weight: 700;
        font-size: 13px;
        color: #111827;
    }

    .notif-list {
        max-height: 320px;
        overflow-y: auto;
    }

    .notif-item {
        display: block;
        width: 100%;
        text-align: left;
        border: 0;
        background: #fff;
        padding: 12px 14px;
        cursor: pointer;
        border-bottom: 1px solid #f3f4f6;
    }

    .notif-item:hover {
        background: #f9fafb;
    }

    .notif-item.unread {
        background: #eff6ff;
    }

    .notif-item-title {
        font-size: 13px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 4px;
    }

    .notif-item-message {
        font-size: 12px;
        color: #4b5563;
    }

    .notif-item-meta {
        font-size: 11px;
        color: #6b7280;
        margin-top: 6px;
    }

    .notif-empty {
        padding: 20px 14px;
        font-size: 12px;
        color: #6b7280;
        text-align: center;
    }
</style>
<div class="topbar">
    <div class="topbar-left">
        <div class="search-bar">
            <i class="fas fa-search search-icon"></i>
            <input type="text" placeholder="Search system..." data-root="<?php echo htmlspecialchars(base_url()); ?>">
        </div>
    </div>

    <div class="topbar-right">
        <?php if ($can_poll_notifications): ?>
            <button id="notifButton" class="notif-btn" type="button" title="Notifications">
                <i class="fas fa-bell"></i>
                <span id="notifBadge" class="notif-badge">0</span>
            </button>
            <div id="notifPanel" class="notif-panel" role="dialog" aria-label="Notifications">
                <div class="notif-panel-header">Notifications</div>
                <div id="notifList" class="notif-list"></div>
            </div>
        <?php endif; ?>

        <div class="user-profile">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-info">
                <span
                    class="user-name"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Administrator'); ?></span>
                <span
                    class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION['user_role'] ?? 'Admin')); ?></span>
            </div>
        </div>

        <button class="logout-btn-nav" onclick="location.href='<?php echo base_url('modules/logout.php'); ?>'">
            <i class="fas fa-sign-out-alt"></i> Logout
        </button>
    </div>
</div>

<?php if ($can_poll_notifications): ?>
<script>
    (function () {
        const notifEndpoint = (window.APP_BASE_URL || '').replace(/\/$/, '') + '/api/notifications/poll.php';
        const markReadEndpoint = (window.APP_BASE_URL || '').replace(/\/$/, '') + '/api/notifications/mark_read.php';
        const badge = document.getElementById('notifBadge');
        const button = document.getElementById('notifButton');
        const panel = document.getElementById('notifPanel');
        const list = document.getElementById('notifList');
        let newestId = 0;
        const notificationsById = {};

        function renderBadge() {
            const unreadCount = Object.values(notificationsById).filter((item) => !Number(item.is_read || 0)).length;

            if (unreadCount > 0) {
                badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                badge.classList.add('show');
            } else {
                badge.classList.remove('show');
            }
        }

        function timeAgo(timestamp) {
            const dt = new Date(timestamp);
            const diffMs = Date.now() - dt.getTime();
            const diffMin = Math.max(1, Math.floor(diffMs / 60000));
            if (diffMin < 60) {
                return `${diffMin}m ago`;
            }
            const diffH = Math.floor(diffMin / 60);
            if (diffH < 24) {
                return `${diffH}h ago`;
            }
            const diffD = Math.floor(diffH / 24);
            return `${diffD}d ago`;
        }

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value || '';
            return div.innerHTML;
        }

        function sortedNotifications() {
            return Object.values(notificationsById)
                .sort((a, b) => Number(b.id || 0) - Number(a.id || 0))
                .slice(0, 20);
        }

        function renderPanel() {
            const items = sortedNotifications();
            if (items.length === 0) {
                list.innerHTML = '<div class="notif-empty">No notifications yet.</div>';
                return;
            }

            list.innerHTML = items.map((item) => {
                const unread = !Number(item.is_read || 0);
                return `
                    <button class="notif-item ${unread ? 'unread' : ''}" data-id="${Number(item.id || 0)}" type="button">
                        <div class="notif-item-title">${escapeHtml(item.title || 'Notification')}</div>
                        <div class="notif-item-message">${escapeHtml(item.message || '')}</div>
                        <div class="notif-item-meta">${escapeHtml(timeAgo(item.created_at || new Date().toISOString()))}</div>
                    </button>
                `;
            }).join('');
        }

        async function markRead(notificationId) {
            if (!notificationId) {
                return;
            }

            try {
                await fetch(markReadEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notification_id: Number(notificationId) })
                });
            } catch (error) {
                // Keep interaction resilient.
            }
        }

        async function pollNotifications() {
            try {
                const response = await fetch(`${notifEndpoint}?after_id=${newestId}&limit=20`);
                if (!response.ok) { return; }
                const data = await response.json();
                if (!response.ok || !data.ok || !Array.isArray(data.items)) {
                    return;
                }

                data.items.forEach((item) => {
                    const id = Number(item.id || 0);
                    if (id > newestId) {
                        newestId = id;
                    }

                    notificationsById[id] = item;
                });

                renderBadge();
                renderPanel();
            } catch (error) {
                // Keep polling non-blocking.
            }
        }

        button.addEventListener('click', () => {
            panel.classList.toggle('open');
        });

        list.addEventListener('click', async (event) => {
            const target = event.target.closest('.notif-item');
            if (!target) {
                return;
            }

            const notificationId = Number(target.dataset.id || 0);
            if (!notificationId || !notificationsById[notificationId]) {
                return;
            }

            notificationsById[notificationId].is_read = 1;
            renderBadge();
            renderPanel();
            await markRead(notificationId);
        });

        document.addEventListener('click', (event) => {
            if (!panel.classList.contains('open')) {
                return;
            }

            if (panel.contains(event.target) || button.contains(event.target)) {
                return;
            }

            panel.classList.remove('open');
        });

        pollNotifications();
        setInterval(pollNotifications, 15000);
    })();
</script>
<?php endif; ?>