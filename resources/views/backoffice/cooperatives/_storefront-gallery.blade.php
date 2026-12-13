@if ($cooperative->exists)
<section class="card" style="margin-top:18px;padding:20px" data-cooperative-gallery data-owner-id="{{ $cooperative->getKey() }}" data-upload-url="{{ route('media.store') }}">
    <h2>{{ __('storefront.coop_gallery_title') }}</h2>
    <p>{{ __('storefront.coop_gallery_help') }}</p>
    <div style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
        <label style="flex:1;min-width:220px">{{ __('storefront.coop_gallery_file') }}
            <input type="file" accept="image/jpeg,image/png,image/webp" data-gallery-file>
        </label>
        <button type="button" class="button" data-gallery-upload>{{ __('storefront.coop_gallery_upload') }}</button>
    </div>
    <p role="status" aria-live="polite" data-gallery-feedback></p>
    @if ($cooperative->photos->isNotEmpty())
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin-top:16px">
            @foreach ($cooperative->photos as $photo)
                <figure style="margin:0">
                    <img src="{{ route('media.variant', ['media' => $photo, 'variant' => 'medium']) }}" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:8px">
                    @if ($loop->first)<figcaption>{{ __('storefront.coop_gallery_cover') }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    @endif
</section>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const gallery = document.querySelector('[data-cooperative-gallery]');
    if (!gallery) return;
    const fileInput = gallery.querySelector('[data-gallery-file]');
    const button = gallery.querySelector('[data-gallery-upload]');
    const feedback = gallery.querySelector('[data-gallery-feedback]');
    button?.addEventListener('click', async () => {
        const file = fileInput?.files?.[0];
        if (!file) {
            feedback.textContent = @json(__('storefront.coop_gallery_file_required'));
            return;
        }
        const body = new FormData();
        body.append('owner_type', 'cooperative');
        body.append('owner_id', gallery.dataset.ownerId);
        body.append('category', 'cooperative_photo');
        body.append('file', file);
        button.disabled = true;
        feedback.textContent = @json(__('storefront.coop_gallery_uploading'));
        try {
            const response = await fetch(gallery.dataset.uploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                credentials: 'same-origin',
                body
            });
            const payload = await response.json();
            if (!response.ok) {
                const errors = Object.values(payload.errors || {}).flat();
                throw new Error(payload.message || errors.join(' ') || @json(__('storefront.coop_gallery_error')));
            }
            window.location.reload();
        } catch (error) {
            feedback.textContent = error.message;
            button.disabled = false;
        }
    });
});
</script>
@endpush
@endif
