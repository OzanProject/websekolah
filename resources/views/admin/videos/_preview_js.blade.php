<script>
$(function () {
    function extractYouTubeId(url) {
        if (!url) return null;
        const match = url.match(/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?.*?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/i);
        return match ? match[1] : null;
    }

    function updatePreview() {
        const id = extractYouTubeId($('#url').val().trim());
        if (id) {
            $('#youtubePreviewFrame')
                .attr('src', 'https://www.youtube-nocookie.com/embed/' + id)
                .removeClass('d-none');
            $('#youtubePreviewPlaceholder').addClass('d-none');
        } else {
            $('#youtubePreviewFrame').attr('src', '').addClass('d-none');
            $('#youtubePreviewPlaceholder').removeClass('d-none');
        }
    }

    $('#url').on('input change', updatePreview);
    updatePreview();
});
</script>
