@php
    $productImages = $product->images;
@endphp

<section class="card" aria-labelledby="product-images-heading">
    <div class="page-header">
        <div>
            <h2 id="product-images-heading">{{ __('catalogue.product_images') }}</h2>
            <p class="muted">{{ __('catalogue.product_image_count', ['count' => $productImages->count()]) }} {{ __('catalogue.product_image_types_note') }}</p>
        </div>
    </div>

    @if($productImages->isNotEmpty())
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px;margin:16px 0">
            @foreach($productImages as $image)
                <article style="border:1px solid #d8dee8;border-radius:10px;padding:10px">
                    <img
                        src="{{ route('media.variant', ['media' => $image, 'variant' => 'medium']) }}"
                        alt="{{ __('catalogue.product_image_alt', ['number' => $loop->iteration, 'name' => $product->localized_name]) }}"
                        loading="lazy"
                        style="width:100%;height:130px;object-fit:contain;background:#f4f6f8;border-radius:6px"
                    >
                    <p style="font-size:12px;margin:8px 0">
                        {{ $image->original_name }}
                        @if($image->is_primary)
                            <span class="badge">{{ __('catalogue.product_image_main') }}</span>
                        @endif
                    </p>
                    @can('update', $product)
                        <div class="actions">
                            @unless($image->is_primary)
                                <button class="button button-secondary button-small" type="button" data-media-primary="{{ $image->getKey() }}">{{ __('catalogue.product_image_set_primary') }}</button>
                            @endunless
                            <button class="button button-danger button-small" type="button" data-media-delete="{{ $image->getKey() }}">{{ __('catalogue.product_image_delete') }}</button>
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>
    @else
        <p class="muted">{{ __('catalogue.product_image_none') }}</p>
    @endif

    @can('update', $product)
        @if($productImages->count() < 10)
            <form data-product-image-upload method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data" style="margin-top:16px">
                @csrf
                <input type="hidden" name="owner_type" value="product">
                <input type="hidden" name="owner_id" value="{{ $product->getKey() }}">
                <input type="hidden" name="category" value="product_image">
                <div class="field">
                    <label for="product-images-files">{{ __('catalogue.product_image_add') }}</label>
                    <input id="product-images-files" type="file" name="files[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required>
                    <small class="muted">{{ __('catalogue.product_image_limits') }}</small>
                </div>
                <button class="button" type="submit">{{ __('catalogue.product_image_upload') }}</button>
                <p data-product-image-feedback class="muted" role="status" aria-live="polite"></p>
            </form>
        @else
            <p class="muted">{{ __('catalogue.product_image_limit_reached') }}</p>
        @endif
    @endcan
</section>

@can('update', $product)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const feedback = document.querySelector('[data-product-image-feedback]');
    const reportError = (message) => {
        if (feedback) feedback.textContent = message;
    };
    const request = async (url, method) => {
        const response = await fetch(url, {
            method,
            headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest'}
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || @json(__('catalogue.product_image_error')));
        }
    };

    const upload = document.querySelector('[data-product-image-upload]');
    upload?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = upload.querySelector('input[type="file"]');
        const files = Array.from(input.files || []);
        if (!files.length) return;

        const submit = upload.querySelector('button[type="submit"]');
        submit.disabled = true;
        reportError(@json(__('catalogue.product_image_uploading')));
        try {
            for (const file of files) {
                const data = new FormData();
                data.append('owner_type', 'product');
                data.append('owner_id', @json((string) $product->getKey()));
                data.append('category', 'product_image');
                data.append('file', file);
                const response = await fetch(upload.action, {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest'},
                    body: data
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || @json(__('catalogue.product_image_upload_failed')));
                }
            }
            window.location.reload();
        } catch (error) {
            reportError(error.message);
            submit.disabled = false;
        }
    });

    document.querySelectorAll('[data-media-primary]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await request(@json(url('/media')).replace(/\/$/, '') + '/' + button.dataset.mediaPrimary + '/primary', 'PUT');
                window.location.reload();
            } catch (error) {
                reportError(error.message);
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-media-delete]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (!window.confirm(@json(__('catalogue.product_image_delete_confirm')))) return;
            button.disabled = true;
            try {
                await request(@json(url('/media')).replace(/\/$/, '') + '/' + button.dataset.mediaDelete, 'DELETE');
                window.location.reload();
            } catch (error) {
                reportError(error.message);
                button.disabled = false;
            }
        });
    });
});
</script>
@endpush
@endcan
