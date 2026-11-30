document.addEventListener('DOMContentLoaded', function () {
    // 1. Preserve Active Tab across page reloads
    const tabButtons = document.querySelectorAll('#adminTabs button[data-bs-toggle="pill"]');
    const savedTab = localStorage.getItem('evently_admin_tab');

    if (savedTab) {
        const targetBtn = document.querySelector(`#adminTabs button[data-bs-target="${savedTab}"]`);
        if (targetBtn && typeof bootstrap !== 'undefined') {
            new bootstrap.Tab(targetBtn).show();
        }
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function (e) {
            localStorage.setItem('evently_admin_tab', e.target.getAttribute('data-bs-target'));
        });
    });

    // 2. Image Source Toggle (Upload File vs Online URL) in Event Modals
    document.querySelectorAll('.img-source-toggle').forEach(radio => {
        radio.addEventListener('change', function () {
            const prefix = this.dataset.prefix;
            const isUpload = this.value === 'upload';
            const fileBox = document.getElementById(`${prefix}FileBox`);
            const urlBox  = document.getElementById(`${prefix}UrlBox`);

            if (fileBox && urlBox) {
                fileBox.classList.toggle('d-none', !isUpload);
                urlBox.classList.toggle('d-none', isUpload);
            }
        });
    });

    // 3. Populate Edit Event Modal dynamically
    const editEventModalEl = document.getElementById('editEventModal');
    if (editEventModalEl) {
        editEventModalEl.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            document.getElementById('edit_event_id').value          = btn.dataset.id;
            document.getElementById('edit_event_name').value        = btn.dataset.name;
            document.getElementById('edit_event_description').value = btn.dataset.desc;
            document.getElementById('edit_event_date').value        = btn.dataset.date;
            document.getElementById('edit_start_time').value        = btn.dataset.start;
            document.getElementById('edit_end_time').value          = btn.dataset.end;
            document.getElementById('edit_location').value          = btn.dataset.location;
            document.getElementById('edit_event_type').value        = btn.dataset.type;
            document.getElementById('edit_ticket_price').value      = btn.dataset.price;
            document.getElementById('edit_status').value            = btn.dataset.status;
            document.getElementById('edit_hall_manager').value      = btn.dataset.hm || '';
            document.getElementById('edit_current_image').value     = btn.dataset.image;
        });
    }

    // 4. Toggle Role-Specific Fields in Create & Edit User Modals
    function toggleUserRoleFields(prefix, role) {
        const isStudent = (role === 'Student');
        document.querySelectorAll(`.${prefix}-student-field`).forEach(el => {
            el.classList.toggle('d-none', !isStudent);
            el.querySelectorAll('input, select').forEach(inp => inp.required = isStudent);
        });
        document.querySelectorAll(`.${prefix}-nic-field`).forEach(el => {
            el.classList.toggle('d-none', isStudent);
            const nicInp = el.querySelector('input[name="nic_number"]');
            if (nicInp) nicInp.required = !isStudent;
        });
    }

    const createUserRoleSelect = document.getElementById('create_user_role');
    if (createUserRoleSelect) {
        createUserRoleSelect.addEventListener('change', function () {
            toggleUserRoleFields('create', this.value);
        });
        toggleUserRoleFields('create', createUserRoleSelect.value);
    }

    const editUserRoleSelect = document.getElementById('edit_user_role');
    if (editUserRoleSelect) {
        editUserRoleSelect.addEventListener('change', function () {
            toggleUserRoleFields('edit', this.value);
        });
    }

    // 5. Populate Edit User Modal dynamically
    const editUserModalEl = document.getElementById('editUserModal');
    if (editUserModalEl) {
        editUserModalEl.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            const role = btn.dataset.role;
            document.getElementById('edit_user_id').value       = btn.dataset.uid;
            document.getElementById('edit_user_role').value     = role;
            document.getElementById('edit_user_name').value     = btn.dataset.name;
            document.getElementById('edit_user_email').value    = btn.dataset.email;
            document.getElementById('edit_user_contact').value  = btn.dataset.contact || '';
            document.getElementById('edit_user_status').value   = btn.dataset.status;
            document.getElementById('edit_user_reg_no').value   = btn.dataset.reg || '';
            document.getElementById('edit_user_faculty').value  = btn.dataset.faculty || 'Faculty of Computing & IT';
            document.getElementById('edit_user_nic').value      = btn.dataset.nic || '';
            document.getElementById('edit_user_address').value  = btn.dataset.address || '';
            document.getElementById('edit_user_password').value = '';

            toggleUserRoleFields('edit', role);
        });
    }

    // 6. Live Search & Role Filter on Users Table
    const userSearchInput = document.getElementById('userSearchInput');
    const userRoleFilter  = document.getElementById('userRoleFilter');
    const userRows        = document.querySelectorAll('#usersTableBody tr');

    function filterUsersTable() {
        const query = (userSearchInput?.value || '').toLowerCase().trim();
        const role  = userRoleFilter?.value || '';

        userRows.forEach(row => {
            const rowText = row.textContent.toLowerCase();
            const rowRole = row.dataset.role || '';
            const matchesText = rowText.includes(query);
            const matchesRole = (role === '' || rowRole === role);
            row.style.display = (matchesText && matchesRole) ? '' : 'none';
        });
    }

    if (userSearchInput) userSearchInput.addEventListener('input', filterUsersTable);
    if (userRoleFilter)  userRoleFilter.addEventListener('change', filterUsersTable);

    // 7. SweetAlert2 Confirmation for Delete & Critical Actions
    document.querySelectorAll('.swal-action-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const title    = this.dataset.title || 'Are you sure?';
            const text     = this.dataset.text || 'This action cannot be undone.';
            const icon     = this.dataset.icon || 'warning';
            const btnText  = this.dataset.confirmText || 'Yes, Proceed';
            const btnColor = (icon === 'warning' || icon === 'error') ? '#EF4444' : '#4F46E5';

            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: btnColor,
                cancelButtonColor: '#64748B',
                confirmButtonText: btnText,
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
});