@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route($routeName . '.async') }}";
    const baseApiUrl = "{{ $baseApiUrl }}";
    const shortLabel = "{{ $shortLabel }}";

    function loadDocAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : {
                search: $('#docSearchInput').val() || '',
                project_id: $('#docProjectFilter').val() || '',
                sort: $('#docSortFilter').val() || 'newest',
                per_page: $('#docPerPage').val() || 10
            },
            '#asyncDocContainer'
        );
    }

    $('#docFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadDocAsync();
    });

    $('#btnResetDocFilter').on('click', function () {
        $('#docFilterForm')[0].reset();
        loadDocAsync();
    });

    $(document).on('click', '#asyncDocContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadDocAsync(href);
    });

    $(document).on('click', '.btn-edit-doc-item', function () {
        const btn = $(this);
        $('#editDocForm').attr('action', baseApiUrl + '/' + btn.data('id'));
        $('#editDocProjectId').val(btn.data('project-id') || '');
        $('#editDocTitle').val(btn.data('title') || '');
        $('#editDocVersion').val(btn.data('version') || '');
        $('#editDocStatus').val(btn.data('status') || 'Published');
        $('#editDocNotes').val(btn.data('notes') || '');
    });

    function loadTemplateSelect($select) {
        const docType = $select.data('doc-type') || '';
        $.get("{{ route('workspace.documentation.templates') }}", { doc_type: docType }, function (res) {
            const list = Array.isArray(res?.data) ? res.data : [];
            let html = '<option value="">-- Kosong / Tanpa Template --</option>';
            list.forEach(function (tpl) {
                const defTag = tpl.is_default ? ' (Default)' : '';
                html += `<option value="${tpl.id}">${tpl.template_code ? tpl.template_code + ' — ' : ''}${tpl.title}${defTag}</option>`;
            });
            $select.html(html);
        });
    }

    $('#uploadDocModal').on('shown.bs.modal', function () {
        const $sel = $(this).find('.doc-template-select');
        if ($sel.length && !$sel.data('loaded')) {
            $sel.data('loaded', true);
            loadTemplateSelect($sel);
        }
    });

    function submitMultipartForm(formSelector, modalId, defaultMsg) {
        $(formSelector).on('submit', function (e) {
            e.preventDefault();
            const formEl = this;
            const formData = new FormData(formEl);
            const $btn = $(formEl).find('button[type="submit"]').first();
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: $(formEl).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById(modalId)).hide();
                    formEl.reset();
                    loadDocAsync();
                    if (window.showAppToast) window.showAppToast(res.message || defaultMsg, 'success');
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || ('Gagal menyimpan dokumen ' + shortLabel + '.');
                    if (window.showAppToast) window.showAppToast(msg, 'error');
                },
                complete: function () {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });
    }

    submitMultipartForm('#uploadDocForm', 'uploadDocModal', 'Dokumen ' + shortLabel + ' berhasil diunggah.');
    submitMultipartForm('#editDocForm', 'editDocModal', 'Dokumen ' + shortLabel + ' berhasil diperbarui.');

    AppApi.bindCrud({
        onReload: function () { loadDocAsync(); }
    });

    loadDocAsync();
});
</script>
@endpush
