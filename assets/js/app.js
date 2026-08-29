document.addEventListener('DOMContentLoaded', function () {

    // Mobile Sidebar Toggle
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (sidebarBackdrop) sidebarBackdrop.classList.add('show');
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'false');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (sidebar && sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', closeSidebar);
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeSidebar);
    }

    // Close mobile sidebar on pressing Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
            closeSidebar();
            if (sidebarToggle) sidebarToggle.focus();
        }
    });

    // Initialize DataTables on all tables with class "datatable"
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.DataTable !== 'undefined') {
        jQuery('.datatable').DataTable({
            responsive: true,
            pageLength: 25,
            language: {
                search: '',
                searchPlaceholder: 'Search records...',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ records',
                zeroRecords: 'No records found',
                emptyTable: 'No data available'
            }
        });
    }

    // Auto-dismiss alerts with class alert-auto-dismiss after 3 seconds
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(function (alertEl) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined') {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                bsAlert.close();
            } else {
                alertEl.style.display = 'none';
            }
        }, 3000);
    });

    // Grade preview on result add/edit page
    const scoreInput = document.getElementById('score-input');
    const gradePreview = document.getElementById('grade-preview');

    if (scoreInput && gradePreview) {
        function getGradeFromScore(score) {
            if (isNaN(score) || scoreInput.value === '') return '--';
            if (score >= 70) return 'A  (4.0)';
            if (score >= 60) return 'B  (3.0)';
            if (score >= 50) return 'C  (2.0)';
            if (score >= 45) return 'D  (1.0)';
            return 'F  (0.0)';
        }
        function updatePreview() {
            const score = parseFloat(scoreInput.value);
            gradePreview.textContent = getGradeFromScore(score);
        }
        scoreInput.addEventListener('input', updatePreview);
        updatePreview(); // run once on page load for edit page
    }

    // Custom Bootstrap Delete Confirmation Modal Handler
    let activeDeleteForm = null;
    const deleteModalEl = document.getElementById('deleteConfirmModal');
    const deleteConfirmBtn = document.getElementById('deleteConfirmBtn');
    const deleteModalBody = document.getElementById('deleteConfirmModalBody');

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form && form.classList.contains('delete-form')) {
            if (form.dataset.confirmed === 'true') {
                // Allow submission once confirmed
                return;
            }
            e.preventDefault();
            activeDeleteForm = form;
            const message = form.getAttribute('data-confirm') || 'Are you sure you want to delete this record? This action cannot be undone.';
            if (deleteModalBody) {
                deleteModalBody.textContent = message;
            }
            if (deleteModalEl && typeof bootstrap !== 'undefined') {
                const modalInstance = bootstrap.Modal.getOrCreateInstance(deleteModalEl);
                modalInstance.show();
            }
        }
    });

    if (deleteConfirmBtn) {
        deleteConfirmBtn.addEventListener('click', function () {
            if (activeDeleteForm) {
                activeDeleteForm.dataset.confirmed = 'true';
                if (deleteModalEl && typeof bootstrap !== 'undefined') {
                    const modalInstance = bootstrap.Modal.getInstance(deleteModalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                }
                activeDeleteForm.submit();
                activeDeleteForm = null;
            }
        });
    }

});
