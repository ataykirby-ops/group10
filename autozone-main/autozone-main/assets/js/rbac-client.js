const DEFAULT_SYNC_INTERVAL_MS = 2000;
const DEFAULT_REVISION_INTERVAL_MS = 1200;
const STREAM_RECONNECT_DELAY_MS = 1500;
const RBAC_BOOTSTRAP_ROLES = new Set(['admin', 'owner', 'manager', 'staff']);
const RBAC_DISABLED_CLASS = 'rbac-disabled-control';
const RBAC_HELPER_CLASS = 'rbac-disabled-helper';
const RBAC_SYNC_STORAGE_KEY = 'jc-rbac-sync';
const RBAC_SYNC_EVENT = 'jc-rbac-sync';
const RBAC_SYNC_CHANNEL_NAME = 'jc-rbac-sync-channel';
const RBAC_ACTION_ALIAS_TO_CANONICAL = Object.freeze({
    nav: 'view',
    search: 'view',
    export: 'view',
    print: 'view',
    create: 'manage',
    update: 'manage',
    delete: 'manage',
});

function normalizePermissionKey(key) {
    const raw = String(key || '').trim().toLowerCase();
    if (!raw) {
        return '';
    }
    if (raw === '*') {
        return '*';
    }

    const dot = raw.lastIndexOf('.');
    if (dot < 0) {
        return raw;
    }

    const module = raw.slice(0, dot).trim();
    const action = raw.slice(dot + 1).trim();
    if (!module || !action) {
        return '';
    }

    const canonicalAction = RBAC_ACTION_ALIAS_TO_CANONICAL[action] || action;
    return module + '.' + canonicalAction;
}

class PermissionStore {
    constructor() {
        const role = String(window.APP_SESSION_ROLE || '').toLowerCase();
        this.shouldBootstrap = RBAC_BOOTSTRAP_ROLES.has(role);
        this.isAdminLike = role === 'admin' || role === 'owner';
        this.permissions = new Set();
        this.isOwner = this.isAdminLike;
        this.loading = this.shouldBootstrap;
        this.hasAssignedRoles = false;
        this.permissionRevision = '';
        this.subscribers = new Set();
        this.syncTimer = null;
        this.revisionTimer = null;
        this.revisionRequestInFlight = false;
        this.syncListenersBound = false;
        this.syncChannel = null;
        this.syncStream = null;
        this.syncStreamReconnectTimer = null;
    }

    notify() {
        for (const callback of this.subscribers) {
            try {
                callback(this.getSnapshot());
            } catch (error) {
                // no-op
            }
        }
    }

    subscribe(callback) {
        this.subscribers.add(callback);
        callback(this.getSnapshot());
        return () => this.subscribers.delete(callback);
    }

    getSnapshot() {
        return {
            loading: this.loading,
            isOwner: this.isOwner,
            isRbacActive: this.hasAssignedRoles,
            permissionRevision: this.permissionRevision,
            permissions: new Set(this.permissions),
        };
    }

    applyStatePayload(payload = {}, shouldNotify = true) {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        this.isOwner = this.isAdminLike || !!payload.isOwner;
        this.hasAssignedRoles = !!(payload.isRbacActive ?? payload.hasAssignedRoles);
        this.replacePermissions(payload.permissions ?? payload.effective_permissions ?? []);

        const nextRevision = String(payload.permissionRevision || '').trim();
        if (nextRevision !== '') {
            this.permissionRevision = nextRevision;
        }

        this.loading = false;
        if (shouldNotify) {
            this.notify();
        }
    }

    replacePermissions(keys) {
        const next = new Set();
        if (Array.isArray(keys)) {
            keys.forEach((key) => {
                const normalized = normalizePermissionKey(key);
                if (!normalized) {
                    return;
                }

                next.add(normalized);
                if (normalized === '*') {
                    return;
                }

                const dot = normalized.lastIndexOf('.');
                if (dot < 0) {
                    return;
                }

                const module = normalized.slice(0, dot);
                const action = normalized.slice(dot + 1);
                if (action === 'manage' || action === 'approve') {
                    next.add(module + '.view');
                }
            });
        }

        this.permissions = next;
    }

    hasPermission(key) {
        const normalizedKey = normalizePermissionKey(key);
        if (!normalizedKey) {
            return true;
        }
        if (this.isOwner || this.isAdminLike) {
            return true;
        }
        return this.permissions.has(normalizedKey);
    }

    hasAllPermissions(keys = []) {
        if (this.isOwner || this.isAdminLike) {
            return true;
        }
        return keys.every((key) => {
            const normalizedKey = normalizePermissionKey(key);
            return !normalizedKey || this.permissions.has(normalizedKey);
        });
    }

    hasAnyPermission(keys = []) {
        if (this.isOwner || this.isAdminLike) {
            return true;
        }
        return keys.some((key) => {
            const normalizedKey = normalizePermissionKey(key);
            return !normalizedKey || this.permissions.has(normalizedKey);
        });
    }

    bindSyncListeners() {
        if (this.syncListenersBound || typeof window === 'undefined') {
            return;
        }

        this.syncListenersBound = true;

        if (typeof window.addEventListener === 'function') {
            window.addEventListener('storage', (event) => {
                if (event.key === RBAC_SYNC_STORAGE_KEY && event.newValue) {
                    this.refresh(true);
                }
            });

            window.addEventListener(RBAC_SYNC_EVENT, () => {
                this.refresh(true);
            });

            window.addEventListener('beforeunload', () => {
                this.stopStateStream();
            });
        }

        if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.refresh(true);
                }
            });
        }

        if (typeof BroadcastChannel === 'function') {
            try {
                this.syncChannel = new BroadcastChannel(RBAC_SYNC_CHANNEL_NAME);
                this.syncChannel.addEventListener('message', () => {
                    this.refresh(true);
                });
            } catch (error) {
                this.syncChannel = null;
            }
        }
    }

    broadcastSync(payload = {}) {
        const envelope = Object.assign({}, payload, { happened_at: Date.now() });

        if (this.syncChannel && typeof this.syncChannel.postMessage === 'function') {
            try {
                this.syncChannel.postMessage(envelope);
            } catch (error) {
                // no-op
            }
        }

        if (typeof window !== 'undefined' && window.localStorage) {
            try {
                window.localStorage.setItem(RBAC_SYNC_STORAGE_KEY, JSON.stringify(envelope));
            } catch (error) {
                // no-op
            }
        }
    }

    async refresh(forceNetwork = false) {
        if (!this.shouldBootstrap) {
            this.loading = false;
            this.notify();
            return;
        }

        try {
            const base = (window.APP_BASE_URL || '').replace(/\/$/, '');
            let stateUrl = base + '/api/rbac/state';
            if (forceNetwork) {
                stateUrl += '?_rbac_sync=' + Date.now();
            }

            const res = await fetch(stateUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!res.ok) {
                this.loading = false;
                this.notify();
                return;
            }

            const data = await res.json();
            this.applyStatePayload(data, true);
        } catch (error) {
            this.loading = false;
            this.notify();
        }
    }

    async refreshNow() {
        await this.refresh(true);
    }

    async refreshRevision(forceNetwork = false) {
        if (!this.shouldBootstrap || this.revisionRequestInFlight) {
            return;
        }

        this.revisionRequestInFlight = true;
        try {
            const base = (window.APP_BASE_URL || '').replace(/\/$/, '');
            let revisionUrl = base + '/api/rbac/state_revision';
            const params = [];

            if (this.permissionRevision) {
                params.push('since=' + encodeURIComponent(this.permissionRevision));
            }
            if (forceNetwork) {
                params.push('_rbac_sync=' + Date.now());
            }
            if (params.length > 0) {
                revisionUrl += '?' + params.join('&');
            }

            const res = await fetch(revisionUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!res.ok) {
                return;
            }

            const data = await res.json();
            const nextRevision = String(data.permissionRevision || '').trim();
            if (!nextRevision) {
                return;
            }

            if (!this.permissionRevision) {
                this.permissionRevision = nextRevision;
                return;
            }

            if (nextRevision !== this.permissionRevision || data.changed === true) {
                await this.refresh(true);
            }
        } catch (error) {
            // no-op
        } finally {
            this.revisionRequestInFlight = false;
        }
    }

    startRevisionWatcher() {
        if (!this.shouldBootstrap || this.revisionTimer) {
            return;
        }

        this.revisionTimer = setInterval(() => {
            this.refreshRevision(false);
        }, DEFAULT_REVISION_INTERVAL_MS);
    }

    buildStateStreamUrl() {
        const base = (window.APP_BASE_URL || '').replace(/\/$/, '');
        const params = [];
        if (this.permissionRevision) {
            params.push('since=' + encodeURIComponent(this.permissionRevision));
        }
        params.push('_rbac_stream=' + Date.now());
        return base + '/api/rbac/state_stream?' + params.join('&');
    }

    stopStateStream() {
        if (this.syncStream && typeof this.syncStream.close === 'function') {
            try {
                this.syncStream.close();
            } catch (error) {
                // no-op
            }
        }
        this.syncStream = null;
    }

    scheduleStateStreamReconnect() {
        if (!this.shouldBootstrap || this.syncStreamReconnectTimer) {
            return;
        }

        this.syncStreamReconnectTimer = setTimeout(() => {
            this.syncStreamReconnectTimer = null;
            this.startStateStream();
        }, STREAM_RECONNECT_DELAY_MS);
    }

    startStateStream() {
        if (!this.shouldBootstrap || this.syncStream || typeof EventSource !== 'function') {
            return;
        }

        let stream;
        try {
            stream = new EventSource(this.buildStateStreamUrl(), { withCredentials: true });
        } catch (error) {
            this.scheduleStateStreamReconnect();
            return;
        }

        this.syncStream = stream;

        stream.onmessage = (event) => {
            if (!event || !event.data) {
                return;
            }

            let payload;
            try {
                payload = JSON.parse(event.data);
            } catch (error) {
                return;
            }

            const nextRevision = String(payload.permissionRevision || '').trim();
            const revisionChanged = nextRevision !== '' && nextRevision !== this.permissionRevision;
            if (revisionChanged || payload.changed === true) {
                if (Array.isArray(payload.permissions)) {
                    this.applyStatePayload(payload, true);
                    return;
                }
                this.refresh(true);
            }
        };

        stream.onerror = () => {
            this.stopStateStream();
            this.scheduleStateStreamReconnect();
        };
    }

    consumeMutationPayload(payload = {}) {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        if (payload.session_rbac_state && typeof payload.session_rbac_state === 'object') {
            this.applyStatePayload(payload.session_rbac_state, true);
            return;
        }

        if (payload.current_session_impacted && Array.isArray(payload.effective_permissions)) {
            const derivedHasAssignedRoles = Array.isArray(payload.assigned_roles)
                ? payload.assigned_roles.length > 0
                : this.hasAssignedRoles;
            this.applyStatePayload({
                permissions: payload.effective_permissions,
                hasAssignedRoles: derivedHasAssignedRoles,
            }, true);
        }
    }

    async notifyRoleMutation(payload = {}) {
        this.consumeMutationPayload(payload);
        this.broadcastSync(payload);
        await this.refresh(true);
        await this.refreshRevision(true);
    }

    start() {
        if (!this.shouldBootstrap) {
            this.loading = false;
            this.notify();
            return;
        }

        this.bindSyncListeners();
        this.refresh(true).then(() => {
            this.startStateStream();
            this.startRevisionWatcher();
            this.refreshRevision(true);
        });
        if (this.syncTimer) {
            clearInterval(this.syncTimer);
        }
        this.syncTimer = setInterval(() => this.refresh(), DEFAULT_SYNC_INTERVAL_MS);
    }
}

const permissionStore = new PermissionStore();

function ensureRbacDisableStyles() {
    if (document.getElementById('rbac-disable-style')) {
        return;
    }

    const style = document.createElement('style');
    style.id = 'rbac-disable-style';
    style.textContent = `
        .${RBAC_DISABLED_CLASS} {
            opacity: 0.6 !important;
            cursor: not-allowed !important;
            pointer-events: auto !important;
        }
        .${RBAC_HELPER_CLASS} {
            margin-top: 4px;
            font-size: 12px;
            color: #b45309;
        }
    `;

    document.head.appendChild(style);
}

function clearPermissionDisableState(element) {
    element.classList.remove(RBAC_DISABLED_CLASS);
    element.removeAttribute('aria-disabled');
    element.removeAttribute('title');

    if ('disabled' in element && element.dataset.rbacWasDisabled !== '1') {
        element.disabled = false;
    }
    element.dataset.rbacWasDisabled = '';

    if (element.tagName === 'A' && element.dataset.rbacOriginalHref) {
        element.setAttribute('href', element.dataset.rbacOriginalHref);
    }

    if (element._rbacClickHandler) {
        element.removeEventListener('click', element._rbacClickHandler);
        delete element._rbacClickHandler;
    }

    const helperId = element.dataset.rbacHelperId;
    if (helperId) {
        const helper = document.getElementById(helperId);
        if (helper && helper.parentNode) {
            helper.parentNode.removeChild(helper);
        }
    }
    element.dataset.rbacHelperId = '';
}

function clearPermissionReplaceState(element) {
    const replacementId = element.dataset.rbacReplacementId;
    if (!replacementId) {
        return;
    }

    const replacement = document.getElementById(replacementId);
    if (replacement && replacement.parentNode) {
        if (typeof replacement.parentNode.removeChild === 'function') {
            replacement.parentNode.removeChild(replacement);
        } else if (Array.isArray(replacement.parentNode.children)) {
            replacement.parentNode.children = replacement.parentNode.children.filter((child) => child !== replacement);
        }
    }

    element.dataset.rbacReplacementId = '';
}

function applyDisablePermissionState(element, message) {
    ensureRbacDisableStyles();

    element.style.display = '';
    element.classList.add(RBAC_DISABLED_CLASS);
    element.setAttribute('aria-disabled', 'true');
    element.setAttribute('title', message);

    if ('disabled' in element) {
        if (element.disabled) {
            element.dataset.rbacWasDisabled = '1';
        }
        element.disabled = true;
    }

    if (element.tagName === 'A') {
        if (!element.dataset.rbacOriginalHref) {
            element.dataset.rbacOriginalHref = element.getAttribute('href') || '#';
        }
        element.setAttribute('href', '#');
    }

    if (!element._rbacClickHandler) {
        element._rbacClickHandler = function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (window.console && typeof window.console.info === 'function') {
                window.console.info(message);
            }
            return false;
        };
        element.addEventListener('click', element._rbacClickHandler);
    }

    if (!element.dataset.rbacHelperId) {
        const helper = document.createElement('div');
        const helperId = 'rbac-helper-' + Math.random().toString(36).slice(2, 10);
        helper.id = helperId;
        helper.className = RBAC_HELPER_CLASS;
        helper.textContent = message;
        element.insertAdjacentElement('afterend', helper);
        element.dataset.rbacHelperId = helperId;
    }
}

function applyReplacePermissionState(element, message) {
    ensureRbacDisableStyles();
    clearPermissionDisableState(element);

    element.style.display = 'none';

    if (!element.dataset.rbacReplacementId) {
        const replacement = document.createElement('div');
        const replacementId = 'rbac-replace-' + Math.random().toString(36).slice(2, 10);
        replacement.id = replacementId;
        replacement.className = RBAC_HELPER_CLASS;
        replacement.textContent = message;
        element.insertAdjacentElement('afterend', replacement);
        element.dataset.rbacReplacementId = replacementId;
    }
}

function evaluatePermissionGate(element) {
    const single = element.getAttribute('data-permission');
    const allOf = (element.getAttribute('data-permission-all') || '').split(',').map((v) => v.trim()).filter(Boolean);
    const anyOf = (element.getAttribute('data-permission-any') || '').split(',').map((v) => v.trim()).filter(Boolean);

    let allowed = true;
    if (single) {
        allowed = permissionStore.hasPermission(single);
    }
    if (allowed && allOf.length > 0) {
        allowed = permissionStore.hasAllPermissions(allOf);
    }
    if (allowed && anyOf.length > 0) {
        allowed = permissionStore.hasAnyPermission(anyOf);
    }

    const mode = String(element.getAttribute('data-permission-mode') || 'hide').toLowerCase();
    const denyMessage = String(
        element.getAttribute('data-permission-message') ||
        'You do not have permission for this action.'
    );

    if (allowed) {
        element.style.display = '';
        clearPermissionDisableState(element);
        clearPermissionReplaceState(element);
        return;
    }

    if (mode === 'disable') {
        clearPermissionReplaceState(element);
        applyDisablePermissionState(element, denyMessage);
        return;
    }

    if (mode === 'replace') {
        applyReplacePermissionState(element, denyMessage);
        return;
    }

    clearPermissionDisableState(element);
    clearPermissionReplaceState(element);
    element.style.display = 'none';
}

function applyPermissionGates() {
    const nodes = document.querySelectorAll('[data-permission], [data-permission-all], [data-permission-any]');
    nodes.forEach((node) => evaluatePermissionGate(node));
}

permissionStore.subscribe(() => {
    applyPermissionGates();
});

window.rbacPermissions = {
    store: permissionStore,
    hasPermission: (key) => permissionStore.hasPermission(key),
    hasAllPermissions: (keys) => permissionStore.hasAllPermissions(keys),
    hasAnyPermission: (keys) => permissionStore.hasAnyPermission(keys),
    applyStateSnapshot: (payload) => permissionStore.applyStatePayload(payload, true),
    consumeMutationPayload: (payload) => permissionStore.consumeMutationPayload(payload),
    refreshNow: () => permissionStore.refreshNow(),
    notifyRoleMutation: (payload) => permissionStore.notifyRoleMutation(payload),
    broadcastRoleMutation: (payload) => permissionStore.broadcastSync(payload),
    reapplyGates: () => applyPermissionGates(),
};

document.addEventListener('DOMContentLoaded', () => {
    permissionStore.start();
    applyPermissionGates();
});
