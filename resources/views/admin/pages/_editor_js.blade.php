<script>
    tinymce.init({
        selector: '#content',
        height: 440,
        plugins: 'advlist autolink lists link image charmap preview anchor pagebreak code media table',
        toolbar_mode: 'floating',
        toolbar: 'undo redo | blocks | bold italic underline forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table | removeformat | code',
        menubar: 'file edit view insert format tools table',
        image_title: true,
        images_upload_url: '{{ route("admin.upload.tinymce") }}',
        automatic_uploads: true,
        relative_urls: false,
        remove_script_host: false,
        file_picker_types: 'image media file',
        file_picker_callback: function (cb, value, meta) {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            if (meta.filetype === 'image') {
                input.setAttribute('accept', 'image/*');
            } else if (meta.filetype === 'media') {
                input.setAttribute('accept', 'video/*,audio/*');
            } else {
                input.setAttribute('accept', '*/*');
            }
            input.onchange = function () {
                const file = this.files[0];
                if (!file) return;
                const formData = new FormData();
                formData.append('file', file);
                formData.append('_token', '{{ csrf_token() }}');
                fetch('{{ route("admin.upload.tinymce") }}', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.location) {
                            cb(data.location, { title: file.name });
                        } else {
                            Swal.fire('Upload Gagal', data.error || 'Gagal mengunggah berkas.', 'error');
                        }
                    })
                    .catch(() => {
                        Swal.fire('Upload Gagal', 'Terjadi kesalahan saat mengunggah berkas.', 'error');
                    });
            };
            input.click();
        },
    });

    $(function () {
        const isEdit = {{ ($isEdit ?? false) ? 'true' : 'false' }};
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
    });
</script>
