(function () {
    /* ── Refs ── */
    const BASE = null;
    const checkboxes = Array.from(document.querySelectorAll('.perm-checkbox'));
    const staffGrid = document.getElementById('staffGrid');
    const roleGrid = document.getElementById('roleGrid');
    const jtGrid = document.getElementById('jtGrid');
    const permEditor = document.getElementById('permEditor');
    const permPlaceholder = document.getElementById('permPlaceholder');
    const permRoleName = document.getElementById('permRoleName');
    const permToast = document.getElementById('permToast');
    const saveBtn = document.getElementById('savePermissionsBtn');
    const clearAllBtn = document.getElementById('clearAllPermsBtn');
    const createStaffForm = document.getElementById('createStaffForm');
    const createRoleForm = document.getElementById('createRoleForm');
    const createJTForm = document.getElementById('createJobTitleForm');
    const assignRoleIdSelect = document.getElementById('assignRoleId');
    const auditTimeline = document.getElementById('auditTimeline');
    const auditPager = document.getElementById('auditPager');
    const auditPageInfo = document.getElementById('auditPageInfo');
    const auditPrevBtn = document.getElementById('auditPrevBtn');
    const auditNextBtn = document.getElementById('auditNextBtn');
    const staffJobTitleSelect = document.getElementById('staffJobTitle');
    const staffJobTitleLabelInput = document.getElementById('staffJobTitleLabel');
    const staffTitleRoleChecklist = document.getElementById('staffTitleRoleChecklist');
    const staffManualRolesSelect = document.getElementById('staffManualRoles');
    const openAddStaffBtn = document.getElementById('openAddStaffBtn');
    const openCreateRoleBtn = document.getElementById('openCreateRoleBtn');
    const openAddJTBtn = document.getElementById('openAddJobTitleBtn');
    const createStaffToast = document.getElementById('createStaffToast');
    const createRoleToast = document.getElementById('createRoleToast');
    const createJobTitleToast = document.getElementById('createJobTitleToast');
    const jobTitleModalTitle = document.getElementById('jobTitleModalTitle');
    const saveJobTitleBtn = document.getElementById('saveJobTitleBtn');
    const jtIdInput = document.getElementById('jtId');
    const jtApplyToExisting = document.getElementById('jtApplyToExisting');
    const jtRoleCheckboxes = Array.from(document.querySelectorAll('input[name="role_ids[]"]'));

    let activeRoleId = '';
    let activeRoleName = '';
    let lastRequestId = 0;
    let pendingDeleteStaffId = null;
    let pendingAssignStaffId = null;
    let auditLimit = 10;
    let auditOffset = 0;
    let auditTotal = 0;

    /* ── Roles data for lookups ── */
    const rolesData = null;
    const jobTitlesData = null;
    function getRoleNameById(id) {
        const r = rolesData.find(function(r) { return r.id === String(id); });
        return r ? r.name : '';
    }
    function getRoleIdByName(name) {
        const n = String(name).trim().toLowerCase();
        const r = rolesData.find(function(r) { return r.name.toLowerCase() === n; });
        return r ? r.id : '';
    }

    /* ── Utilities ── */
    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    function labelFromKey(key) {
        return String(key||'').split(/[._]/).filter(Boolean).map(function(p) { return p.charAt(0).toUpperCase()+p.slice(1); }).join(' ');
    }
    function toast(el, msg, type) {
        el.textContent = msg;
        el.className = 'ac-toast show ' + (type || 'info');
        clearTimeout(el._tid);
        if (type !== 'error') { el._tid = setTimeout(function() { el.className = 'ac-toast'; }, 4000); }
    }
    function uniqueStrings(values) {
        return Array.from(new Set((values || []).map(function(value) {
            return String(value || '').trim();
        }).filter(Boolean)));
    }
    function normalizeRoleNames(values) {
        return uniqueStrings((values || []).map(function(value) {
            if (value && typeof value === 'object') {
                return value.name || '';
            }
            return value;
        }));
    }
    function getSelectedValues(select) {
        if (!select) return [];
        return Array.from(select.options).filter(function(option) {
            return option.selected;
        }).map(function(option) {
            return String(option.value || '');
        }).filter(Boolean);
    }
    function setSelectedValues(select, values) {
        if (!select) return;
        var allowed = new Set(uniqueStrings(values));
        Array.from(select.options).forEach(function(option) {
            option.selected = allowed.has(String(option.value || ''));
        });
    }
    function setCheckedRoleIds(inputs, roleIds) {
        var allowed = new Set(uniqueStrings(roleIds));
        (inputs || []).forEach(function(input) {
            input.checked = allowed.has(String(input.value || ''));
        });
    }
    function getCheckedRoleIds(container) {
        if (!container) return [];
        return uniqueStrings(Array.from(container.querySelectorAll('input[type="checkbox"]:checked')).map(function(input) {
            return String(input.value || '');
        }));
    }
    function getJobTitleById(id) {
        var normalized = String(id || '');
        if (normalized === '') return null;
        return jobTitlesData.find(function(jobTitle) {
            return String(jobTitle.id) === normalized;
        }) || null;
    }
    function getRenderableJobTitleRoles(jobTitle) {
        if (!jobTitle) return [];
        if (Array.isArray(jobTitle.roles) && jobTitle.roles.length > 0) {
            return jobTitle.roles.map(function(role) {
                return {
                    id: String(role.id || ''),
                    name: String(role.name || getRoleNameById(role.id)),
                };
            }).filter(function(role) {
                return role.id !== '' && role.name !== '';
            });
        }
        return uniqueStrings(jobTitle.role_ids || []).map(function(roleId) {
            return {
                id: roleId,
                name: getRoleNameById(roleId),
            };
        }).filter(function(role) {
            return role.name !== '';
        });
    }
    function renderTitleRoleChecklist(jobTitle) {
        if (!staffTitleRoleChecklist) return;
        if (!jobTitle) {
            staffTitleRoleChecklist.innerHTML = '<span class="ac-pill ac-pill-gray">Choose a job title to preload roles</span>';
            return;
        }
        var roles = getRenderableJobTitleRoles(jobTitle);
        if (roles.length === 0) {
            staffTitleRoleChecklist.innerHTML = '<span class="ac-pill ac-pill-gray">This title does not have linked roles yet</span>';
            return;
        }
        staffTitleRoleChecklist.innerHTML = roles.map(function(role) {
            return '<label class="ac-check-chip">' +
                '<input type="checkbox" value="' + esc(role.id) + '" checked>' +
                '<span>' + esc(role.name) + '</span>' +
            '</label>';
        }).join('');
    }
    function syncStaffJobTitleState() {
        var jobTitle = getJobTitleById(staffJobTitleSelect ? staffJobTitleSelect.value : '');
        var titleRoleIds = uniqueStrings(jobTitle ? (jobTitle.role_ids || []) : []);
        if (staffJobTitleLabelInput) {
            staffJobTitleLabelInput.value = jobTitle ? String(jobTitle.title || '') : '';
        }
        renderTitleRoleChecklist(jobTitle);
        if (staffManualRolesSelect && titleRoleIds.length > 0) {
            setSelectedValues(staffManualRolesSelect, getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
                return titleRoleIds.indexOf(roleId) === -1;
            }));
        }
    }
    function renderRoleBadgeSection(staffId, label, className, roleNames) {
        if (roleNames.length === 0) return '';
        return '<div class="ac-role-source-label">' + esc(label) + '</div>' + roleNames.map(function(roleName) {
            return '<span class="ac-role-badge ' + className + '">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '">&times;</span>' +
            '</span>';
        }).join('');
    }
    function updateStaffRolesBadges(staffId, payload) {
        var container = staffGrid ? staffGrid.querySelector('.ac-staff-roles[data-staff-id="' + staffId + '"]') : null;
        if (!container) return;
        var titleRoleNames = [];
        var manualRoleNames = [];
        var assignedRoleNames = [];
        if (Array.isArray(payload)) {
            assignedRoleNames = normalizeRoleNames(payload);
        } else if (payload && typeof payload === 'object') {
            titleRoleNames = normalizeRoleNames(payload.title_role_names || payload.title_roles || []);
            manualRoleNames = normalizeRoleNames(payload.manual_role_names || payload.manual_roles || []);
            if (Array.isArray(payload.assigned_roles)) {
                assignedRoleNames = normalizeRoleNames(payload.assigned_roles);
            } else if (typeof payload.assigned_roles === 'string') {
                assignedRoleNames = uniqueStrings(payload.assigned_roles.split(','));
            } else {
                assignedRoleNames = uniqueStrings([].concat(titleRoleNames, manualRoleNames));
            }
        }
        if (titleRoleNames.length === 0 && manualRoleNames.length === 0 && assignedRoleNames.length === 0) {
            container.innerHTML = '<span class="ac-pill ac-pill-gray" style="font-style:italic;">No role assigned</span>';
            return;
        }
        if (titleRoleNames.length > 0 || manualRoleNames.length > 0) {
            container.innerHTML =
                renderRoleBadgeSection(staffId, 'Title-derived', 'ac-role-badge--derived', titleRoleNames) +
                renderRoleBadgeSection(staffId, 'Manual role', 'ac-role-badge--manual', manualRoleNames);
            return;
        }
        assignedRoleNames.sort();
        container.innerHTML = assignedRoleNames.map(function(roleName) {
            return '<span class="ac-role-badge">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '">&times;</span>' +
            '</span>';
        }).join('');
    }
    function resetJobTitleForm() {
        if (!createJTForm) return;
        createJTForm.reset();
        if (jtIdInput) {
            jtIdInput.value = '';
        }
        setCheckedRoleIds(jtRoleCheckboxes, []);
        if (jobTitleModalTitle) {
            jobTitleModalTitle.textContent = 'Add Job Title';
        }
        if (saveJobTitleBtn) {
            saveJobTitleBtn.innerHTML = '<i class="fas fa-plus"></i> Save Title';
        }
        if (jtApplyToExisting) {
            jtApplyToExisting.checked = false;
            jtApplyToExisting.disabled = true;
        }
        if (createJobTitleToast) {
            createJobTitleToast.className = 'ac-toast';
            createJobTitleToast.textContent = '';
        }
    }
    function populateJobTitleForm(jobTitle) {
        resetJobTitleForm();
        if (!jobTitle || !createJTForm) return;
        if (jtIdInput) {
            jtIdInput.value = String(jobTitle.id || '');
        }
        createJTForm.elements.title.value = String(jobTitle.title || '');
        createJTForm.elements.description.value = String(jobTitle.description || '');
        setCheckedRoleIds(jtRoleCheckboxes, jobTitle.role_ids || []);
        if (jobTitleModalTitle) {
            jobTitleModalTitle.textContent = 'Edit Job Title';
        }
        if (saveJobTitleBtn) {
            saveJobTitleBtn.innerHTML = '<i class="fas fa-save"></i> Save Title';
        }
        if (jtApplyToExisting) {
            jtApplyToExisting.disabled = false;
        }
    }

    /* ── Tabs ── */
    document.querySelectorAll('.ac-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.ac-tab').forEach(function(t) { t.classList.remove('active'); t.setAttribute('aria-selected','false'); });
            document.querySelectorAll('.ac-panel').forEach(function(p) { p.classList.remove('active'); });
            tab.classList.add('active');
            tab.setAttribute('aria-selected','true');
            var panel = document.getElementById('panel-' + tab.dataset.tab);
            if (panel) panel.classList.add('active');
        });
    });

    /* ── Modal helpers ── */
    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.add('open'); m.setAttribute('aria-hidden','false'); }
    }
    function closeModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.remove('open'); m.setAttribute('aria-hidden','true'); }
    }
    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() { closeModal(btn.dataset.closeModal); });
    });
    document.querySelectorAll('.ac-modal').forEach(function(m) {
        m.addEventListener('click', function(e) { if (e.target === m) closeModal(m.id); });
    });

    /* ── API helper ── */
    async function api(url, opts) {
        var res = await fetch(BASE + url, opts);
        var data;
        try { data = await res.json(); } catch(e) { data = {}; }
        if (!res.ok) throw new Error(data.message || 'Request failed.');
        return data;
    }

    /* ── Job Title → auto-suggest role ── */
    if (staffJobTitleSelect) {
        staffJobTitleSelect.addEventListener('change', syncStaffJobTitleState);
    }
    if (staffManualRolesSelect) {
        staffManualRolesSelect.addEventListener('change', function() {
            var blockedRoleIds = new Set(getCheckedRoleIds(staffTitleRoleChecklist));
            setSelectedValues(staffManualRolesSelect, getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
                return !blockedRoleIds.has(roleId);
            }));
        });
    }

    /* ── Add Staff ── */
    if (openAddStaffBtn && createStaffForm) {
        openAddStaffBtn.addEventListener('click', function() {
            createStaffForm.reset();
            if (createStaffToast) {
                createStaffToast.className = 'ac-toast';
                createStaffToast.textContent = '';
            }
            setSelectedValues(staffManualRolesSelect, []);
            syncStaffJobTitleState();
            openModal('addStaffModal');
        });
    }
    createStaffForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData(createStaffForm);
        var titleRoleIds = getCheckedRoleIds(staffTitleRoleChecklist);
        var manualRoleIds = getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
            return titleRoleIds.indexOf(roleId) === -1;
        });
        toast(createStaffToast, 'Creating account...', 'info');
        try {
            var data = await api('api/rbac/create_staff', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    first_name: fd.get('first_name'),
                    last_name: fd.get('last_name'),
                    email: fd.get('email'),
                    password: fd.get('password'),
                    job_title_id: fd.get('job_title_id'),
                    job_title: fd.get('job_title'),
                    system_role: fd.get('system_role'),
                    title_role_ids: titleRoleIds,
                    manual_role_ids: manualRoleIds,
                    notes: fd.get('notes')
                })
            });
            toast(createStaffToast, 'Created ' + data.staff.full_name + '. Reloading...', 'success');
            setTimeout(function() { location.reload(); }, 600);
        } catch(err) {
            toast(createStaffToast, err.message, 'error');
        }
    });

    /* ── Create Role ── */
    if (openCreateRoleBtn && createRoleForm) {
        openCreateRoleBtn.addEventListener('click', function() {
            createRoleForm.reset();
            if (createRoleToast) {
                createRoleToast.className = 'ac-toast';
                createRoleToast.textContent = '';
            }
            openModal('createRoleModal');
        });
    }
    createRoleForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData(createRoleForm);
        toast(createRoleToast, 'Creating role...', 'info');
        try {
            var data = await api('api/rbac/create_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: fd.get('name'), description: fd.get('description'), copy_from_role_id: fd.get('copy_from_role_id') })
            });
            toast(createRoleToast, 'Created role: ' + data.role.name + '. Reloading...', 'success');
            setTimeout(function() { location.reload(); }, 600);
        } catch(err) {
            toast(createRoleToast, err.message, 'error');
        }
    });

    /* ── Assign Role (inline from staff card) ── */
    staffGrid.addEventListener('click', function(e) {
        var btn = e.target.closest('.assign-role-btn');
        if (btn) {
            pendingAssignStaffId = Number(btn.dataset.staffId);
            document.getElementById('assignModalSubtitle').textContent = 'Assigning role to ' + btn.dataset.staffName;
            assignRoleIdSelect.value = '';
            var t = document.getElementById('assignRoleToast'); t.className = 'ac-toast';
            openModal('assignRoleModal');
            return;
        }
        var del = e.target.closest('.delete-staff-btn');
        if (del) {
            pendingDeleteStaffId = Number(del.dataset.staffId);
            document.getElementById('deleteStaffMessage').textContent = 'You are about to permanently delete ' + del.dataset.staffName + '. This cannot be undone.';
            document.getElementById('deleteStaffPassword').value = '';
            var dt = document.getElementById('deleteStaffToast'); dt.className = 'ac-toast';
            openModal('deleteStaffModal');
            return;
        }
        var rx = e.target.closest('.remove-role-x');
        if (rx) {
            revokeRoleInline(Number(rx.dataset.staffId), rx.dataset.roleName);
        }
    });

    document.getElementById('confirmAssignRoleBtn').addEventListener('click', async function() {
        if (!pendingAssignStaffId || !assignRoleIdSelect.value) return;
        var toastEl = document.getElementById('assignRoleToast');
        toast(toastEl, 'Assigning...', 'info');
        try {
            var data = await api('api/rbac/assign_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: pendingAssignStaffId, role_id: assignRoleIdSelect.value })
            });
            if (data.created_assignment === false) {
                toast(toastEl, 'Role is already assigned.', 'info');
                return;
            }
            toast(toastEl, 'Role assigned!', 'success');
            updateStaffRolesBadges(pendingAssignStaffId, data);
            setTimeout(function() { closeModal('assignRoleModal'); }, 400);
        } catch(err) { toast(toastEl, err.message, 'error'); }
    });

    async function revokeRoleInline(staffId, roleName) {
        var roleId = getRoleIdByName(roleName);
        if (!roleId) return;
        try {
            var data = await api('api/rbac/remove_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: staffId, role_id: roleId })
            });
            updateStaffRolesBadges(staffId, data);
        } catch(err) { /* silent */ }
    }

    function updateStaffRolesBadges(staffId, payload) {
        var container = staffGrid ? staffGrid.querySelector('.ac-staff-roles[data-staff-id="' + staffId + '"]') : null;
        if (!container) return;
        var titleRoleNames = [];
        var manualRoleNames = [];
        var assignedRoleNames = [];
        if (Array.isArray(payload)) {
            assignedRoleNames = normalizeRoleNames(payload);
        } else if (payload && typeof payload === 'object') {
            titleRoleNames = normalizeRoleNames(payload.title_role_names || payload.title_roles || []);
            manualRoleNames = normalizeRoleNames(payload.manual_role_names || payload.manual_roles || []);
            if (Array.isArray(payload.assigned_roles)) {
                assignedRoleNames = normalizeRoleNames(payload.assigned_roles);
            } else if (typeof payload.assigned_roles === 'string') {
                assignedRoleNames = uniqueStrings(payload.assigned_roles.split(','));
            } else {
                assignedRoleNames = uniqueStrings([].concat(titleRoleNames, manualRoleNames));
            }
        }
        if (titleRoleNames.length === 0 && manualRoleNames.length === 0 && assignedRoleNames.length === 0) {
            container.innerHTML = '<span class="ac-pill ac-pill-gray" style="font-style:italic;">No role assigned</span>';
            return;
        }
        if (titleRoleNames.length > 0 || manualRoleNames.length > 0) {
            container.innerHTML =
                renderRoleBadgeSection(staffId, 'Title-derived', 'ac-role-badge--derived', titleRoleNames) +
                renderRoleBadgeSection(staffId, 'Manual role', 'ac-role-badge--manual', manualRoleNames);
            return;
        }
        assignedRoleNames.sort();
        container.innerHTML = assignedRoleNames.map(function(roleName) {
            return '<span class="ac-role-badge">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '">&times;</span></span>';
        }).join('');
    }

    /* ── Delete Staff ── */
    document.getElementById('confirmDeleteStaffBtn').addEventListener('click', async function() {
        if (!pendingDeleteStaffId) return;
        var pw = document.getElementById('deleteStaffPassword').value;
        var toastEl = document.getElementById('deleteStaffToast');
        if (!pw) { toast(toastEl, 'Password is required.', 'error'); return; }
        toast(toastEl, 'Deleting...', 'info');
        try {
            await api('api/rbac/delete_staff', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: pendingDeleteStaffId, admin_password: pw })
            });
            var card = staffGrid.querySelector('.ac-staff-card[data-staff-id="' + pendingDeleteStaffId + '"]');
            if (card) card.remove();
            closeModal('deleteStaffModal');
            if (!staffGrid.querySelector('.ac-staff-card')) {
                staffGrid.innerHTML = '<div class="ac-staff-empty">No staff accounts yet. Click <strong>Add Staff</strong> to create one.</div>';
            }
        } catch(err) { toast(toastEl, err.message, 'error'); }
    });

    /* ── Role Selection → Permissions ── */
    roleGrid.addEventListener('click', function(e) {
        var card = e.target.closest('.ac-role-card');
        if (!card) return;
        roleGrid.querySelectorAll('.ac-role-card').forEach(function(c) { c.classList.remove('selected'); });
        card.classList.add('selected');
        activeRoleId = card.dataset.roleId;
        activeRoleName = card.dataset.roleName;
        loadRolePermissions(activeRoleId);
        /* Auto switch to permissions tab */
        document.querySelector('.ac-tab[data-tab="permissions"]').click();
    });

    async function loadRolePermissions(roleId) {
        if (!roleId) {
            permEditor.style.display = 'none';
            permPlaceholder.style.display = '';
            return;
        }
        var reqId = ++lastRequestId;
        permPlaceholder.style.display = 'none';
        permEditor.style.display = '';
        permRoleName.textContent = activeRoleName;
        checkboxes.forEach(function(cb) { cb.checked = false; });
        try {
            var data = await api('api/rbac/role_permissions?role_id=' + encodeURIComponent(roleId));
            if (reqId !== lastRequestId) return;
            var keys = new Set(data.role.permissions || []);
            checkboxes.forEach(function(cb) { cb.checked = keys.has(cb.value); });
        } catch(err) {
            toast(permToast, err.message, 'error');
        }
    }

    saveBtn.addEventListener('click', async function() {
        if (!activeRoleId) return;
        var permissions = checkboxes.filter(function(cb) { return cb.checked; }).map(function(cb) { return cb.value; });
        toast(permToast, 'Saving permissions...', 'info');
        try {
            await api('api/rbac/update_role_permissions', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ role_id: activeRoleId, permissions: permissions })
            });
            toast(permToast, 'Permissions saved successfully.', 'success');
        } catch(err) { toast(permToast, err.message, 'error'); }
    });

    clearAllBtn.addEventListener('click', function() {
        checkboxes.forEach(function(cb) { cb.checked = false; });
        toast(permToast, 'All permissions cleared. Click Save Changes to apply.', 'info');
    });

    /* ── Activity / Audit Log ── */
    function formatAuditAction(action) {
        var map = {
            'role_permissions.updated': 'Permissions Updated',
            'user_role.assigned': 'Role Assigned',
            'user_role.removed': 'Role Removed',
            'user_role.revoked': 'Role Revoked',
            'role.created': 'Role Created',
            'role.updated': 'Role Updated',
            'role.deleted': 'Role Deleted',
            'staff.created': 'Staff Created',
            'staff.deleted': 'Staff Deleted',
            'job_title.created': 'Job Title Created',
            'job_title.updated': 'Job Title Updated',
            'job_title.synced': 'Job Title Synced'
        };
        return map[action] || labelFromKey(action);
    }
    function getAuditTone(action) {
        var a = String(action||'').toLowerCase();
        if (a.includes('created')) return 'created';
        if (a.includes('updated') || a.includes('synced')) return 'updated';
        if (a.includes('assigned')) return 'assigned';
        if (a.includes('removed')||a.includes('revoked')||a.includes('deleted')) return 'removed';
        return 'default';
    }
    function formatAuditDetail(item) {
        var d = item.details && typeof item.details === 'object' ? item.details : null;
        if (!d) return '';
        if (item.action === 'role_permissions.updated') return 'Updated ' + (d.count||0) + ' permissions';
        if (item.action === 'user_role.assigned' || item.action === 'user_role.removed') {
            var rn = d.role_id ? getRoleNameById(d.role_id) : '';
            return rn ? 'Role: ' + rn : '';
        }
        if (item.action === 'role.created') return d.name ? 'New role: ' + d.name : '';
        if (item.action === 'staff.created') return d.email ? 'Email: ' + d.email : '';
        if (item.action === 'staff.deleted') return d.full_name ? d.full_name : '';
        if (item.action === 'job_title.synced') return 'Synced ' + (d.synced_staff_count || 0) + ' staff';
        return Object.keys(d).slice(0,3).map(function(k) {
            var v = d[k]; if (Array.isArray(v)) v = v.length + ' items';
            else if (v && typeof v === 'object') v = JSON.stringify(v);
            return labelFromKey(k) + ': ' + v;
        }).join(' | ');
    }
    function formatTime(v) {
        if (!v) return '';
        var p = new Date(String(v).replace(' ','T'));
        return isNaN(p.getTime()) ? String(v) : p.toLocaleString();
    }

    async function loadAudit() {
        auditTimeline.innerHTML = '<div class="ac-timeline-empty">Loading...</div>';
        try {
            var data = await api('api/rbac/audit_log?limit=' + auditLimit + '&offset=' + auditOffset);
            auditTotal = Number(data.total) || 0;
            if (!Array.isArray(data.items) || data.items.length === 0) {
                auditTimeline.innerHTML = '<div class="ac-timeline-empty">No activity recorded yet.</div>';
                auditPager.style.display = 'none';
                return;
            }
            auditTimeline.innerHTML = data.items.map(function(item) {
                var tone = getAuditTone(item.action);
                var action = formatAuditAction(item.action);
                var detail = formatAuditDetail(item);
                var time = formatTime(item.created_at);
                return '<div class="ac-timeline-item">' +
                    '<div class="ac-timeline-dot ' + tone + '"></div>' +
                    '<div class="ac-timeline-body">' +
                        '<div class="ac-timeline-action">' + esc(action) + '</div>' +
                        (detail ? '<div class="ac-timeline-detail">' + esc(detail) + '</div>' : '') +
                        '<div class="ac-timeline-time">' + esc(time) + '</div>' +
                    '</div></div>';
            }).join('');
            auditPager.style.display = '';
            var start = auditOffset + 1;
            var end = Math.min(auditOffset + data.items.length, auditTotal);
            auditPageInfo.textContent = 'Showing ' + start + '-' + end + ' of ' + auditTotal;
            auditPrevBtn.disabled = auditOffset <= 0;
            auditNextBtn.disabled = auditOffset + data.items.length >= auditTotal;
        } catch(err) {
            auditTimeline.innerHTML = '<div class="ac-timeline-empty">' + esc(err.message) + '</div>';
        }
    }
    document.getElementById('refreshAuditBtn').addEventListener('click', function() { auditOffset = 0; loadAudit(); });
    auditPrevBtn.addEventListener('click', function() { auditOffset = Math.max(0, auditOffset - auditLimit); loadAudit(); });
    auditNextBtn.addEventListener('click', function() { if (auditOffset + auditLimit < auditTotal) { auditOffset += auditLimit; loadAudit(); } });
    loadAudit();

    /* ── Job Title Creation ── */
    if (openAddJTBtn) {
        openAddJTBtn.addEventListener('click', function() {
            resetJobTitleForm();
            openModal('addJobTitleModal');
        });
    }
    if (jtGrid) {
        jtGrid.addEventListener('click', async function(e) {
            var editBtn = e.target.closest('.edit-job-title-btn');
            if (editBtn) {
                populateJobTitleForm(getJobTitleById(editBtn.dataset.jobTitleId));
                openModal('addJobTitleModal');
                return;
            }
            var syncBtn = e.target.closest('.sync-job-title-btn');
            if (!syncBtn) {
                return;
            }
            var jobTitle = getJobTitleById(syncBtn.dataset.jobTitleId);
            if (!jobTitle) {
                return;
            }
            var originalText = syncBtn.innerHTML;
            syncBtn.disabled = true;
            syncBtn.innerHTML = 'Syncing...';
            try {
                var syncResult = await api('api/rbac/sync_job_title', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ job_title_id: jobTitle.id })
                });
                syncBtn.innerHTML = 'Synced ' + ((syncResult.sync && syncResult.sync.synced_staff_count) || 0);
                setTimeout(function() { location.reload(); }, 700);
            } catch(err) {
                syncBtn.disabled = false;
                syncBtn.innerHTML = originalText;
                window.alert(err.message);
            }
        });
    }
    if (createJTForm) {
        createJTForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            var fd = new FormData(createJTForm);
            var jobTitleId = String(fd.get('job_title_id') || '').trim();
            var roleIds = uniqueStrings(jtRoleCheckboxes.filter(function(input) {
                return input.checked;
            }).map(function(input) {
                return String(input.value || '');
            }));
            var isEditing = jobTitleId !== '';
            toast(createJobTitleToast, isEditing ? 'Saving job title...' : 'Creating job title...', 'info');
            try {
                var data = await api(isEditing ? 'api/rbac/update_job_title' : 'api/rbac/create_job_title', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        job_title_id: jobTitleId,
                        title: fd.get('title'),
                        description: fd.get('description'),
                        role_ids: roleIds,
                        apply_to_existing_staff: isEditing && jtApplyToExisting ? jtApplyToExisting.checked : false
                    })
                });
                var message = (isEditing ? 'Saved ' : 'Created ') + data.job_title.title;
                if (data.sync && data.sync.synced_staff_count) {
                    message += ' and synced ' + data.sync.synced_staff_count + ' staff';
                }
                toast(createJobTitleToast, message + '. Reloading...', 'success');
                setTimeout(function() { location.reload(); }, 700);
            } catch(err) {
                toast(createJobTitleToast, err.message, 'error');
            }
        });
    }
    syncStaffJobTitleState();
    resetJobTitleForm();
})();