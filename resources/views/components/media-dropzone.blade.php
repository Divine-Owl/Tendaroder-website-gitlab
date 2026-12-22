@props([
    'id' => 'media_upload',
    'name' => 'media',
    'multiple' => false,
    'maxFiles' => 20,
    'maxMb' => 5,
    'required' => false,
    'currentUrl' => null,
    'currentAlt' => '',
    'labelId' => 'Unggah foto (seret & lepas atau klik)',
    'labelEn' => 'Upload photo (drag & drop or click)',
    'hintId' => null,
    'hintEn' => null,
])

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $defaultHintId = $multiple
        ? "Format JPG atau WebP (PNG tidak didukung). Maksimal {$maxFiles} foto, {$maxMb} MB per berkas."
        : "Format JPG atau WebP (PNG tidak didukung). Maksimal {$maxMb} MB.";
    $defaultHintEn = $multiple
        ? "JPG or WebP only (PNG is not supported). Up to {$maxFiles} photos, {$maxMb} MB each."
        : "JPG or WebP only (PNG is not supported). Up to {$maxMb} MB.";
    $resolvedHint = $isEn ? ($hintEn ?? $defaultHintEn) : ($hintId ?? $defaultHintId);
    $resolvedLabel = $isEn ? $labelEn : $labelId;
    $errorKey = rtrim($name, '[]');
@endphp

<div
    class="media-dropzone-root"
    data-media-dropzone
    data-multiple="{{ $multiple ? 'true' : 'false' }}"
    data-max-files="{{ (int) $maxFiles }}"
    data-max-bytes="{{ (int) $maxMb * 1024 * 1024 }}"
    data-locale="{{ $locale }}"
>
    <div
        data-drop-area
        role="button"
        tabindex="0"
        aria-controls="{{ $id }}"
        class="mt-2 flex flex-col items-center justify-center border-2 border-dashed border-hairline bg-paper/60 px-4 py-6 text-center transition-colors hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink cursor-pointer"
    >
        <p class="text-[13px] font-medium uppercase tracking-[0.14em] text-ink">
            {{ $resolvedLabel }}
        </p>
        <p class="mt-1 text-xs text-ink-70">
            {{ $isEn ? 'Drop JPG or WebP files here, or click to browse' : 'Seret berkas JPG atau WebP ke sini, atau klik untuk memilih' }}
        </p>
        <input
            id="{{ $id }}"
            type="file"
            name="{{ $name }}"
            accept="image/jpeg,image/webp,.jpg,.jpeg,.webp"
            @if ($multiple) multiple @endif
            @if ($required) required @endif
            aria-invalid="{{ $errors->has($errorKey) || $errors->has($errorKey.'.*') ? 'true' : 'false' }}"
            aria-describedby="{{ $id }}-hint {{ $id }}-client-error"
            data-file-input
            class="sr-only"
        />
    </div>

    <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-ink-70">{{ $resolvedHint }}</p>
    <p id="{{ $id }}-client-error" data-client-error role="alert" class="mt-1.5 hidden text-sm text-rust"></p>

    @if ($currentUrl && ! $multiple)
        <div data-existing-preview class="mt-3">
            <p class="text-[11px] uppercase tracking-[0.14em] text-ink-70">{{ $isEn ? 'Current photo' : 'Foto saat ini' }}</p>
            <figure class="mt-1 relative flex h-40 w-full max-w-sm items-center justify-center overflow-hidden border border-hairline bg-paper">
                <img src="{{ $currentUrl }}" alt="{{ $currentAlt }}" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover" />
            </figure>
        </div>
    @endif

    <div data-preview-grid class="mt-3 hidden grid-cols-2 gap-3 sm:grid-cols-3"></div>
</div>

@once
<script>
(function () {
    var ALLOWED_TYPES = ['image/jpeg', 'image/webp'];
    var ALLOWED_EXT = /\.(jpe?g|webp)$/i;
    var objectUrls = new Set();

    window.addEventListener('beforeunload', function () {
        objectUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
        objectUrls.clear();
    });

    function initDropzone(root) {
        if (root.dataset.dzBound === '1') return;
        root.dataset.dzBound = '1';

        var area = root.querySelector('[data-drop-area]');
        var input = root.querySelector('[data-file-input]');
        var grid = root.querySelector('[data-preview-grid]');
        var errEl = root.querySelector('[data-client-error]');
        var existing = root.querySelector('[data-existing-preview]');
        var isMultiple = root.dataset.multiple === 'true';
        var maxFiles = parseInt(root.dataset.maxFiles || '20', 10);
        var maxBytes = parseInt(root.dataset.maxBytes || String(5 * 1024 * 1024), 10);
        var isEn = root.dataset.locale === 'en';
        var staged = [];

        function showError(msg) {
            if (!errEl) return;
            if (!msg) {
                errEl.textContent = '';
                errEl.classList.add('hidden');
            } else {
                errEl.textContent = msg;
                errEl.classList.remove('hidden');
            }
        }

        function syncInput() {
            if (typeof DataTransfer === 'undefined') return;
            var dt = new DataTransfer();
            staged.forEach(function (file) { dt.items.add(file); });
            input.files = dt.files;
        }

        function renderPreviews() {
            if (!grid) return;
            grid.querySelectorAll('img[data-blob-url]').forEach(function (img) {
                var u = img.getAttribute('data-blob-url');
                if (u) { URL.revokeObjectURL(u); objectUrls.delete(u); }
            });
            grid.innerHTML = '';

            if (staged.length === 0) {
                grid.classList.add('hidden');
                grid.classList.remove('grid');
                if (existing) existing.classList.remove('hidden');
                return;
            }

            if (existing) existing.classList.add('hidden');
            grid.classList.remove('hidden');
            grid.classList.add('grid');

            staged.forEach(function (file, idx) {
                var url = URL.createObjectURL(file);
                objectUrls.add(url);

                var card = document.createElement('div');
                card.className = 'relative flex flex-col overflow-hidden border border-hairline bg-paper';

                var frame = document.createElement('div');
                frame.className = 'relative h-28 w-full bg-paper';

                var img = document.createElement('img');
                img.src = url;
                img.alt = file.name;
                img.setAttribute('data-blob-url', url);
                img.loading = 'lazy';
                img.decoding = 'async';
                img.className = 'h-full w-full object-cover';
                frame.appendChild(img);

                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.textContent = isEn ? 'Remove' : 'Hapus';
                removeBtn.className = 'absolute top-1 right-1 bg-ink/85 px-2 py-0.5 text-[11px] uppercase tracking-[0.1em] text-ivory hover:bg-rust';
                removeBtn.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    staged.splice(idx, 1);
                    syncInput();
                    renderPreviews();
                });
                frame.appendChild(removeBtn);

                var meta = document.createElement('div');
                meta.className = 'truncate px-2 py-1 text-xs text-ink-70';
                meta.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';

                card.appendChild(frame);
                card.appendChild(meta);
                grid.appendChild(card);
            });
        }

        function ingest(fileList) {
            showError('');
            var errors = [];
            var accepted = [];

            Array.prototype.forEach.call(fileList || [], function (file) {
                var mimeOk = ALLOWED_TYPES.indexOf(file.type) !== -1;
                var extOk = ALLOWED_EXT.test(file.name);
                if (/\.png$/i.test(file.name) || file.type === 'image/png') {
                    errors.push(isEn
                        ? (file.name + ': PNG is not supported (file too large). Please use JPG or WebP.')
                        : (file.name + ': Format PNG tidak didukung (ukuran terlalu besar). Gunakan JPG atau WebP.'));
                    return;
                }
                if (!mimeOk && !extOk) {
                    errors.push(isEn
                        ? (file.name + ': Only JPG and WebP images are allowed.')
                        : (file.name + ': Hanya gambar JPG dan WebP yang didukung.'));
                    return;
                }
                if (file.size > maxBytes) {
                    var mb = Math.round(maxBytes / 1024 / 1024);
                    errors.push(isEn
                        ? (file.name + ': Exceeds maximum size of ' + mb + ' MB.')
                        : (file.name + ': Melebihi batas ukuran maksimal ' + mb + ' MB.'));
                    return;
                }
                accepted.push(file);
            });

            if (isMultiple) {
                staged = staged.concat(accepted).slice(0, maxFiles);
                if (accepted.length + (staged.length - accepted.length) > maxFiles) {
                    errors.push(isEn
                        ? ('Maximum ' + maxFiles + ' photos per upload.')
                        : ('Maksimal ' + maxFiles + ' foto per unggahan.'));
                }
            } else if (accepted.length > 0) {
                staged = [accepted[0]];
            }

            if (errors.length > 0) {
                showError(errors.join(' '));
            }
            syncInput();
            renderPreviews();
        }

        area.addEventListener('click', function () { input.click(); });
        area.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter' || ev.key === ' ') {
                ev.preventDefault();
                input.click();
            }
        });

        ['dragenter', 'dragover'].forEach(function (evt) {
            area.addEventListener(evt, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                area.classList.add('border-ink', 'bg-paper');
            });
        });

        ['dragleave', 'drop'].forEach(function (evt) {
            area.addEventListener(evt, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                area.classList.remove('border-ink', 'bg-paper');
            });
        });

        area.addEventListener('drop', function (ev) {
            if (ev.dataTransfer && ev.dataTransfer.files) {
                ingest(ev.dataTransfer.files);
            }
        });

        input.addEventListener('change', function () {
            if (input.files && input.files.length > 0) {
                ingest(input.files);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-media-dropzone]').forEach(initDropzone);
    });
    document.querySelectorAll('[data-media-dropzone]').forEach(initDropzone);
})();
</script>
@endonce
