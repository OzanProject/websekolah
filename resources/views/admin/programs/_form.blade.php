@php
    $selectedIcon = old('icon', $currentIcon ?? ($program->icon ?? ''));
    $iconSvgs = [];
    foreach ($iconOptions as $slug => $label) {
        try {
            $iconSvgs[$slug] = \Illuminate\Support\Facades\Blade::render(
                '<x-dynamic-component :component="$comp" style="width:22px;height:22px;" />',
                ['comp' => \App\Support\IconHelper::lucide($slug)]
            );
        } catch (\Throwable $e) {
            $iconSvgs[$slug] = '<i class="fas fa-star"></i>';
        }
    }
@endphp

<div class="form-group">
    <label for="title_id">Judul Program <span class="text-danger">*</span></label>
    <input
        type="text"
        name="title[id]"
        class="form-control @error('title.id') is-invalid @enderror"
        id="title_id"
        value="{{ old('title.id', isset($program) ? $program->getTranslation('title', 'id', false) : '') }}"
        placeholder="Masukkan judul program unggulan"
        required
    >
    @error('title.id')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="description_id">Deskripsi <span class="text-danger">*</span></label>
    <textarea
        name="description[id]"
        class="form-control @error('description.id') is-invalid @enderror"
        id="description_id"
        rows="4"
        placeholder="Masukkan deskripsi singkat program unggulan"
        required
    >{{ old('description.id', isset($program) ? $program->getTranslation('description', 'id', false) : '') }}</textarea>
    @error('description.id')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <label for="icon">Pilih Ikon (Lucide)</label>
    <div class="d-flex align-items-center" style="gap: 12px;">
        <div
            id="iconPreviewBox"
            class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-primary flex-shrink-0"
            style="width: 42px; height: 42px;"
            title="Pratinjau Ikon"
        >
            @if($selectedIcon && isset($iconSvgs[$selectedIcon]))
                {!! $iconSvgs[$selectedIcon] !!}
            @else
                <i class="fas fa-minus text-muted"></i>
            @endif
        </div>
        <select name="icon" class="form-control @error('icon') is-invalid @enderror" id="icon">
            <option value="">-- Tanpa Ikon --</option>
            @foreach($iconOptions as $slug => $label)
                <option value="{{ $slug }}" {{ $selectedIcon === $slug ? 'selected' : '' }}>
                    {{ $label }} ({{ $slug }})
                </option>
            @endforeach
        </select>
    </div>
    @error('icon')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

@push('js')
<script>
    $(document).ready(function () {
        const iconSvgs = {{ \Illuminate\Support\Js::from($iconSvgs) }};
        $('#icon').on('change', function () {
            const val = $(this).val();
            if (val && iconSvgs[val]) {
                $('#iconPreviewBox').html(iconSvgs[val]);
            } else {
                $('#iconPreviewBox').html('<i class="fas fa-minus text-muted"></i>');
            }
        });
    });
</script>
@endpush
