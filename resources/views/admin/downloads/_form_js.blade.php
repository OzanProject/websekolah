<script>
$(function () {
    const isEdit = {{ ($isEdit ?? false) ? 'true' : 'false' }};
    const MAX_BYTES = 20 * 1024 * 1024;
    let slugManuallyEdited = isEdit || $('#slug').val().trim() !== '';

    function toSlug(text) {
        return text
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    $('#slug').on('input', function () {
        slugManuallyEdited = $(this).val().trim() !== '';
    });

    if (!isEdit) {
        $('#title').on('input', function () {
            if (!slugManuallyEdited) {
                $('#slug').val(toSlug($(this).val()));
            }
        });
    } else {
        $('#btnUnlockSlug').on('click', function () {
            const $slug = $('#slug');
            const isReadonly = $slug.prop('readonly');
            $slug.prop('readonly', !isReadonly);
            if (isReadonly) {
                $slug.focus();
                $(this).html('<i class="fas fa-unlock mr-1"></i> Kunci');
            } else {
                $(this).html('<i class="fas fa-lock mr-1"></i> Ubah URL');
            }
        });
    }

    $('#file').on('change', function () {
        const file = this.files && this.files[0];
        const $label = $(this).next('.custom-file-label');
        const $box = $('#filePreviewBox');

        if (!file) {
            $label.text('Pilih berkas...');
            $box.addClass('d-none').empty();
            return;
        }

        if (file.size > MAX_BYTES) {
            this.value = '';
            $label.text('Pilih berkas...');
            $box.addClass('d-none').empty();
            Swal.fire('File Terlalu Besar', 'Ukuran file melebihi batas maksimal 20 MB.', 'error');
            return;
        }

        const sizeText = file.size >= 1048576
            ? (file.size / 1048576).toFixed(2) + ' MB'
            : (file.size / 1024).toFixed(1) + ' KB';

        $label.text(file.name);
        $box.removeClass('d-none').empty();
        $('<div>').addClass('font-weight-bold text-truncate').text(file.name).appendTo($box);
        $('<div>').addClass('text-muted').text('Ukuran: ' + sizeText).appendTo($box);
    });
});
</script>
