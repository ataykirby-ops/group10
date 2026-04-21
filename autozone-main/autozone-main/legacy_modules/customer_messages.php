<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_messages.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customerId = (int) $_SESSION['customer_id'];
$orderId = (int) ($_GET['order_id'] ?? 0);
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$shopId = (int) ($_GET['shop_id'] ?? 0);

$page_title = 'Messages - Cavite Auto Supplies';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/customer_sidebar.php';
?>

<div class="main-content">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    <div class="page-content">
        <style>
            .messaging-shell {
                display: grid;
                grid-template-columns: 320px 1fr;
                gap: 16px;
                min-height: 70vh;
            }

            .panel {
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                overflow: hidden;
            }

            .panel-head {
                padding: 14px 16px;
                border-bottom: 1px solid #e2e8f0;
                font-weight: 700;
                color: #0f172a;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .conversation-list {
                max-height: calc(70vh - 64px);
                overflow-y: auto;
            }

            .conversation-item {
                padding: 12px 14px;
                border-bottom: 1px solid #f1f5f9;
                cursor: pointer;
            }

            .conversation-item.active {
                background: #eff6ff;
                border-left: 4px solid #2563eb;
                padding-left: 10px;
            }

            .conversation-item h4 {
                margin: 0;
                font-size: 14px;
                color: #0f172a;
            }

            .conversation-item .meta {
                font-size: 12px;
                color: #64748b;
                margin-top: 4px;
            }

            .messages-wrap {
                display: grid;
                grid-template-rows: auto 1fr auto;
                min-height: 70vh;
            }

            .messages-body {
                padding: 16px;
                overflow-y: auto;
                background: linear-gradient(160deg, #f8fafc 0%, #f1f5f9 100%);
            }

            .message {
                max-width: min(72%, 560px);
                margin-bottom: 10px;
                padding: 10px 12px;
                border-radius: 10px;
                box-shadow: 0 4px 10px rgba(15, 23, 42, 0.05);
                font-size: 14px;
                line-height: 1.45;
            }

            .message.customer {
                margin-left: auto;
                background: #0f766e;
                color: #fff;
            }

            .message.staff,
            .message.system {
                background: #fff;
                color: #0f172a;
                border: 1px solid #e2e8f0;
            }

            .message small {
                display: block;
                margin-top: 6px;
                opacity: 0.8;
                font-size: 11px;
            }

            .composer {
                border-top: 1px solid #e2e8f0;
                padding: 12px;
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 10px;
            }

            .composer textarea {
                width: 100%;
                resize: vertical;
                min-height: 56px;
                max-height: 160px;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                padding: 10px;
                font-family: inherit;
                font-size: 14px;
            }

            .btn-send,
            .btn-open {
                border: none;
                border-radius: 10px;
                padding: 10px 14px;
                background: #1d4ed8;
                color: #fff;
                font-weight: 600;
                cursor: pointer;
            }

            .empty {
                padding: 18px;
                color: #64748b;
                font-size: 14px;
            }

            @media (max-width: 900px) {
                .messaging-shell {
                    grid-template-columns: 1fr;
                }

                .conversation-list {
                    max-height: 220px;
                }

                .messages-wrap {
                    min-height: 56vh;
                }
            }
        </style>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h1 style="margin:0; font-size:28px;">Messages</h1>
            <a href="customer_bookings.php" style="text-decoration:none; color:#1d4ed8; font-weight:600;">Back to Bookings and Orders</a>
        </div>

        <div class="messaging-shell">
            <aside class="panel">
                <div class="panel-head">
                    <span>Your Conversations</span>
                    <button class="btn-open" id="openThreadBtn">Open Thread</button>
                </div>
                <div id="conversationList" class="conversation-list"></div>
            </aside>

            <section class="panel messages-wrap">
                <div class="panel-head">
                    <span id="activeConversationTitle">Select a conversation</span>
                </div>
                <div id="messagesBody" class="messages-body">
                    <div class="empty">Select a conversation to load messages.</div>
                </div>
                <div class="composer">
                    <textarea id="messageInput" placeholder="Type your message for the shop support team..."></textarea>
                    <button class="btn-send" id="sendMessageBtn">Send</button>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
    const messagingApi = {
        listConversations: 'api/messages/conversations.php',
        createConversation: 'api/messages/conversations.php',
        listMessages: 'api/messages/list.php',
        sendMessage: 'api/messages/send.php',
    };

    const initialContext = {
        order_id: <?php echo $orderId; ?>,
        booking_id: <?php echo $bookingId; ?>,
        shop_id: <?php echo $shopId; ?>,
    };

    const customerId = <?php echo $customerId; ?>;
    const csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;

    let conversations = [];
    let activeConversationId = 0;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    function formatDateTime(value) {
        if (!value) return '';
        const date = new Date(value.replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return value;
        return date.toLocaleString();
    }

    async function loadConversations() {
        const res = await fetch(messagingApi.listConversations);
        if (!res.ok) {
            throw new Error('Unable to load conversations');
        }

        const data = await res.json();
        if (!data.ok || !Array.isArray(data.items)) {
            throw new Error(data.message || 'Unable to load conversations');
        }

        conversations = data.items;
        renderConversationList();

        if (!activeConversationId && conversations.length > 0) {
            selectConversation(Number(conversations[0].id || 0));
        }
    }

    function renderConversationList() {
        const list = document.getElementById('conversationList');
        if (!conversations.length) {
            list.innerHTML = '<div class="empty">No conversations yet. Open a thread to message a shop.</div>';
            return;
        }

        list.innerHTML = conversations.map((item) => {
            const id = Number(item.id || 0);
            const activeClass = id === activeConversationId ? ' active' : '';
            const title = item.subject || ('Conversation #' + id);
            const label = item.shop_name || item.order_number || item.booking_id || 'General support';
            const when = item.last_message_at || item.created_at || '';

            return `
                <div class="conversation-item${activeClass}" data-id="${id}">
                    <h4>${escapeHtml(title)}</h4>
                    <div class="meta">${escapeHtml(String(label))}</div>
                    <div class="meta">${escapeHtml(formatDateTime(when))}</div>
                </div>
            `;
        }).join('');

        list.querySelectorAll('.conversation-item').forEach((el) => {
            el.addEventListener('click', () => {
                selectConversation(Number(el.dataset.id || 0));
            });
        });
    }

    async function selectConversation(conversationId) {
        if (!conversationId) return;
        activeConversationId = conversationId;
        renderConversationList();

        const active = conversations.find((item) => Number(item.id || 0) === conversationId);
        document.getElementById('activeConversationTitle').textContent = active?.subject || ('Conversation #' + conversationId);

        const res = await fetch(messagingApi.listMessages + '?conversation_id=' + encodeURIComponent(String(conversationId)));
        if (!res.ok) {
            throw new Error('Unable to load messages');
        }

        const data = await res.json();
        if (!data.ok || !Array.isArray(data.messages)) {
            throw new Error(data.message || 'Unable to load messages');
        }

        renderMessages(data.messages);
    }

    function renderMessages(messages) {
        const body = document.getElementById('messagesBody');
        if (!messages.length) {
            body.innerHTML = '<div class="empty">No messages yet in this conversation.</div>';
            return;
        }

        body.innerHTML = messages.map((message) => {
            const senderType = (message.sender_type || 'system').toLowerCase();
            const bodyText = escapeHtml(String(message.body || ''));
            const created = formatDateTime(message.created_at || '');
            return `
                <div class="message ${senderType}">
                    ${bodyText}
                    <small>${escapeHtml(senderType.toUpperCase())} - ${escapeHtml(created)}</small>
                </div>
            `;
        }).join('');

        body.scrollTop = body.scrollHeight;
    }

    async function createConversationFromContext() {
        if (!initialContext.order_id && !initialContext.booking_id && !initialContext.shop_id) {
            return;
        }

        const payload = {
            order_id: initialContext.order_id || undefined,
            booking_id: initialContext.booking_id || undefined,
            shop_id: initialContext.shop_id || undefined,
            subject: initialContext.order_id ? ('Order support #' + initialContext.order_id) : (initialContext.booking_id ? ('Booking support #' + initialContext.booking_id) : 'Shop support request'),
            message: 'Hello, I need help regarding this request.',
        };

        const res = await fetch(messagingApi.createConversation, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify(payload),
        });

        if (!res.ok) {
            throw new Error('Unable to open conversation');
        }

        const data = await res.json();
        if (!data.ok || !data.conversation) {
            throw new Error(data.message || 'Unable to open conversation');
        }

        activeConversationId = Number(data.conversation.id || 0);
    }

    async function sendMessage() {
        const content = document.getElementById('messageInput').value.trim();
        if (!activeConversationId || !content) {
            return;
        }

        const res = await fetch(messagingApi.sendMessage, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({
                conversation_id: activeConversationId,
                message: content,
            }),
        });

        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            throw new Error(data.message || 'Unable to send message');
        }

        document.getElementById('messageInput').value = '';
        await loadConversations();
        await selectConversation(activeConversationId);
    }

    document.getElementById('sendMessageBtn').addEventListener('click', async () => {
        try {
            await sendMessage();
        } catch (error) {
            alert(error.message || 'Unable to send message.');
        }
    });

    document.getElementById('openThreadBtn').addEventListener('click', async () => {
        try {
            await createConversationFromContext();
            await loadConversations();
            if (activeConversationId) {
                await selectConversation(activeConversationId);
            }
        } catch (error) {
            alert(error.message || 'Unable to open conversation.');
        }
    });

    (async function initMessaging() {
        try {
            if (initialContext.order_id || initialContext.booking_id || initialContext.shop_id) {
                await createConversationFromContext();
            }
            await loadConversations();
            if (activeConversationId) {
                await selectConversation(activeConversationId);
            }
        } catch (error) {
            document.getElementById('conversationList').innerHTML = '<div class="empty">' + escapeHtml(error.message || 'Unable to load messages.') + '</div>';
        }
    })();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
