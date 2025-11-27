<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Flickr Speedrunner</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
        <style>
            :root {
                font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                color: #0f172a;
                background-color: #f8fafc;
            }
            body {
                margin: 0;
                min-height: 100vh;
                background: radial-gradient(circle at top, #eef2ff 0, #f8fafc 45%, #f1f5f9 100%);
            }
            .page {
                max-width: 1200px;
                margin: 0 auto;
                padding: 2.5rem 1.5rem 3rem;
            }
            h1 {
                font-size: clamp(2rem, 4vw, 3.2rem);
                margin-bottom: .5rem;
            }
            p.lead {
                color: #475569;
                margin-top: 0;
                margin-bottom: 2rem;
            }
            .panel {
                background: #fff;
                border-radius: 1.25rem;
                padding: 1.75rem;
                box-shadow: 0 25px 45px rgba(15, 23, 42, 0.08);
                margin-bottom: 2rem;
            }
            label {
                font-size: .9rem;
                font-weight: 600;
                color: #0f172a;
                display: block;
                margin-bottom: .35rem;
            }
            select {
                width: 100%;
                border-radius: .85rem;
                border: 1px solid #cbd5f5;
                padding: .85rem 1rem;
                font-size: 1rem;
                background: #fff;
                color: #0f172a;
                box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.08);
            }
            select:disabled {
                opacity: .65;
                cursor: not-allowed;
            }
            .controls {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 1.5rem;
                margin-bottom: 1.5rem;
            }
            .status {
                min-height: 1.2rem;
                font-size: .9rem;
                color: #475569;
            }
            .status[data-variant="error"] {
                color: #b91c1c;
            }
            .status[data-variant="success"] {
                color: #0f766e;
            }
            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
                gap: 1.25rem;
            }
            .photo-card {
                background: #fff;
                border-radius: 1rem;
                box-shadow: 0 10px 20px rgba(15, 23, 42, 0.1);
                overflow: hidden;
                cursor: pointer;
                transition: transform 150ms ease, box-shadow 150ms ease;
                border: 1px solid rgba(148, 163, 184, 0.2);
                position: relative;
            }
            .photo-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 18px 32px rgba(15, 23, 42, 0.15);
            }
            .photo-card img {
                width: 100%;
                height: 150px;
                object-fit: cover;
                display: block;
                display: block;
            }
            .photo-card__overlay {
                position: absolute;
                inset: 0;
                background: rgba(15, 23, 42, 0.65);
                color: #fff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 600;
                letter-spacing: 0.02em;
                opacity: 0;
                pointer-events: none;
                transition: opacity 150ms ease;
            }
            .photo-card__overlay.is-visible {
                opacity: 1;
            }
            .empty-state {
                border: 2px dashed #c7d2fe;
                border-radius: 1.25rem;
                padding: 2.5rem;
                text-align: center;
                color: #475569;
                background: #f8fafc;
            }
            .empty-state strong {
                display: block;
                font-size: 1.1rem;
                margin-bottom: .35rem;
                color: #0f172a;
            }
            .pagination {
                margin-top: 1.5rem;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                flex-wrap: wrap;
            }
            .pagination button {
                border: 0;
                border-radius: 999px;
                padding: .55rem 1.4rem;
                font-weight: 600;
                font-size: .95rem;
                cursor: pointer;
                background: #1d4ed8;
                color: #fff;
                box-shadow: 0 12px 24px rgba(37, 99, 235, 0.25);
                transition: transform 120ms ease, box-shadow 120ms ease;
            }
            .pagination button:disabled {
                cursor: not-allowed;
                opacity: .55;
                box-shadow: none;
            }
            .pagination button:not(:disabled):hover {
                transform: translateY(-1px);
                box-shadow: 0 16px 28px rgba(37, 99, 235, 0.25);
            }
            .pagination__info {
                display: flex;
                flex-direction: column;
                gap: .15rem;
                text-align: center;
                min-width: 150px;
            }
            .pagination__info strong {
                font-size: 1rem;
            }
            .pagination__info span {
                font-size: .85rem;
                color: #475569;
            }
        </style>
    </head>
    <body>
        <div class="page">
            <header>
                <h1>BBCode Speedrunner</h1>
                <p class="lead">
                    Connect to Flickr, pick an album, and copy perfectly sized BBCode embeds in a single click.
                </p>
            </header>

            <section class="panel">
                <div class="controls">
                    <div>
                        <label for="photosetSelect">Album</label>
                        <select id="photosetSelect" disabled>
                            <option value="">Loading albums…</option>
                        </select>
                    </div>
                    <div>
                        <label for="sizeSelect">Embed size</label>
                        <select id="sizeSelect">
                            @foreach ($sizes as $size)
                                <option value="{{ $size['value'] }}">{{ $size['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="status" id="status"></div>
            </section>

            <section class="panel">
                <div id="photosGrid" class="grid" aria-live="polite"></div>
                <div id="emptyState" class="empty-state" hidden>
                    <strong>No photos to show (yet).</strong>
                    <span>Choose an album to load thumbnails and start copying BBCode embeds.</span>
                </div>
                <div class="pagination" id="pagination" hidden>
                    <button type="button" id="prevPage">← Previous</button>
                    <div class="pagination__info">
                        <strong id="pageInfo">Page 1 of 1</strong>
                        <span id="pageTotals">Showing 0–0 of 0</span>
                    </div>
                    <button type="button" id="nextPage">Next →</button>
                </div>
            </section>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const photosetSelect = document.getElementById('photosetSelect');
                const sizeSelect = document.getElementById('sizeSelect');
                const statusEl = document.getElementById('status');
                const grid = document.getElementById('photosGrid');
                const emptyState = document.getElementById('emptyState');
                const paginationEl = document.getElementById('pagination');
                const prevPageBtn = document.getElementById('prevPage');
                const nextPageBtn = document.getElementById('nextPage');
                const pageInfo = document.getElementById('pageInfo');
                const pageTotals = document.getElementById('pageTotals');
                const sizeOptions = @json($sizes);
                const routes = {
                    photosets: '{{ route('flickr.photosets') }}',
                    photos: (id) => '{{ url('/flickr/photosets') }}/' + encodeURIComponent(id) + '/photos',
                };

                const state = {
                    photosets: [],
                    photos: [],
                    selectedPhotoset: null,
                    pagination: {
                        page: 1,
                        pages: 1,
                        per_page: 100,
                        total: 0,
                    },
                    perPage: 100,
                };

                const preferOrder = ['large', 'medium', 'small', 'thumbnail'];

                function setStatus(message, variant = 'info') {
                    statusEl.textContent = message || '';
                    statusEl.dataset.variant = variant;
                }

                function toggleLoading(isLoading) {
                    photosetSelect.disabled = isLoading || !state.photosets.length;
                    if (isLoading) {
                        setStatus('Talking to Flickr…');
                    }
                }

                function renderPhotosets() {
                    photosetSelect.innerHTML = '<option value="">Choose an album…</option>';
                    state.photosets.forEach((set) => {
                        const option = document.createElement('option');
                        option.value = set.id;
                        option.textContent = `${set.title} (${set.photo_count})`;
                        photosetSelect.appendChild(option);
                    });
                    photosetSelect.disabled = state.photosets.length === 0;
                }

                function renderPhotos() {
                    grid.innerHTML = '';
                    if (!state.photos.length) {
                        emptyState.hidden = false;
                        paginationEl.hidden = true;
                        return;
                    }
                    emptyState.hidden = true;
                    paginationEl.hidden = state.pagination.pages <= 1 && (state.pagination.total <= state.photos.length);

                    state.photos.forEach((photo) => {
                        const card = document.createElement('article');
                        card.className = 'photo-card';
                        card.setAttribute('tabindex', '0');
                        card.dataset.photoId = photo.id;

                        const img = document.createElement('img');
                        img.src = photo.thumbnail_url || photo.sizes.small || photo.sizes.medium || '';
                        img.alt = photo.title || 'Flickr photo';

                        const overlay = document.createElement('div');
                        overlay.className = 'photo-card__overlay';
                        overlay.textContent = 'Copied!';

                        card.appendChild(img);
                        card.appendChild(overlay);

                        card.addEventListener('click', () => copyPhoto(photo, card));
                        card.addEventListener('keypress', (event) => {
                            if (event.key === 'Enter' || event.key === ' ') {
                                event.preventDefault();
                                copyPhoto(photo, card);
                            }
                        });

                        grid.appendChild(card);
                    });
                }

                function renderPaginationControls() {
                    const { page, pages, per_page, total } = state.pagination;
                    if (!state.photos.length || (!total && pages <= 1)) {
                        paginationEl.hidden = true;
                        return;
                    }
                    paginationEl.hidden = false;
                    const totalPages = Math.max(pages, 1);
                    pageInfo.textContent = `Page ${Math.min(page, totalPages)} of ${totalPages}`;

                    const start = total ? ((page - 1) * per_page) + 1 : state.photos.length ? 1 : 0;
                    const end = total
                        ? Math.min(start + state.photos.length - 1, total)
                        : state.photos.length;
                    const formattedStart = total ? start : (state.photos.length ? 1 : 0);
                    const formattedEnd = total ? end : state.photos.length;

                    if (state.photos.length) {
                        const totalText = total
                            ? `Showing ${formattedStart}–${formattedEnd} of ${total}`
                            : `Showing ${state.photos.length} photos`;
                        pageTotals.textContent = totalText;
                    } else {
                        pageTotals.textContent = '';
                    }

                    prevPageBtn.disabled = page <= 1;
                    nextPageBtn.disabled = totalPages <= page;
                }

                function resolveEmbedUrl(photo, requestedSize) {
                    if (photo.sizes[requestedSize]) {
                        return photo.sizes[requestedSize];
                    }
                    for (const key of preferOrder) {
                        if (photo.sizes[key]) {
                            return photo.sizes[key];
                        }
                    }
                    return null;
                }

                const overlayTimers = new WeakMap();

                function showCopiedOverlay(card, message = 'Copied!') {
                    if (!card) {
                        return;
                    }
                    const overlay = card.querySelector('.photo-card__overlay');
                    if (!overlay) {
                        return;
                    }
                    overlay.textContent = message;
                    overlay.classList.add('is-visible');

                    if (overlayTimers.has(card)) {
                        clearTimeout(overlayTimers.get(card));
                    }

                    overlayTimers.set(card, setTimeout(() => {
                        overlay.classList.remove('is-visible');
                        overlayTimers.delete(card);
                    }, 1400));
                }

                async function copyPhoto(photo, card = null) {
                    const embedSize = sizeSelect.value || sizeOptions[0]?.value || 'medium';
                    const imageUrl = resolveEmbedUrl(photo, embedSize);
                    if (!imageUrl) {
                        setStatus('Could not determine an image URL for that size.', 'error');
                        return;
                    }
                    const snippet = `[url=${photo.page_url}][img]${imageUrl}[/img][/url]`;

                    try {
                        await navigator.clipboard.writeText(snippet);
                        showCopiedOverlay(card);
                    } catch (error) {
                        console.error(error);
                        if (window.prompt) {
                            window.prompt('Copy this BBCode:', snippet);
                            setStatus('Clipboard permissions blocked; used manual copy.', 'error');
                        } else {
                            setStatus('Clipboard permissions blocked. Try copying manually.', 'error');
                        }
                        showCopiedOverlay(card, 'Copy via prompt');
                    }
                }

                async function loadPhotos(page = 1) {
                    if (!state.selectedPhotoset) {
                        return;
                    }

                    prevPageBtn.disabled = true;
                    nextPageBtn.disabled = true;
                    toggleLoading(true);

                    try {
                        const url = `${routes.photos(state.selectedPhotoset)}?page=${page}`;
                        const response = await fetch(url);
                        if (!response.ok) {
                            throw new Error('Unable to fetch photos.');
                        }
                        const data = await response.json();
                        state.photos = data.photos || [];
                        state.pagination = data.pagination || {
                            page,
                            pages: 1,
                            per_page: state.perPage,
                            total: state.photos.length,
                        };
                        renderPhotos();
                        renderPaginationControls();
                        const totalPages = Math.max(state.pagination.pages, 1);
                        setStatus(`Loaded page ${state.pagination.page} of ${totalPages}.`);
                    } catch (error) {
                        console.error(error);
                        setStatus('Failed to load photos for that album.', 'error');
                    } finally {
                        toggleLoading(false);
                    }
                }

                photosetSelect.addEventListener('change', (event) => {
                    const chosen = event.target.value;
                    if (!chosen) {
                        state.photos = [];
                        state.selectedPhotoset = null;
                        state.pagination = {
                            page: 1,
                            pages: 1,
                            per_page: state.perPage,
                            total: 0,
                        };
                        renderPhotos();
                        renderPaginationControls();
                        setStatus('Pick an album to load photos.');
                        return;
                    }

                    state.selectedPhotoset = chosen;
                    state.pagination = {
                        page: 1,
                        pages: 1,
                        per_page: state.perPage,
                        total: 0,
                    };
                    loadPhotos(1);
                });

                async function bootstrap() {
                    toggleLoading(true);
                    setStatus('Loading albums…');

                    try {
                        const response = await fetch(routes.photosets);
                        if (!response.ok) {
                            throw new Error('Unable to fetch albums.');
                        }
                        const data = await response.json();
                        state.photosets = data.photosets || [];
                        renderPhotosets();
                        if (!state.photosets.length) {
                            setStatus('No albums were returned by Flickr.', 'error');
                            emptyState.hidden = false;
                        } else {
                            setStatus('Select an album to begin.');
                        }
                    } catch (error) {
                        console.error(error);
                        setStatus('Could not load albums from Flickr.', 'error');
                        photosetSelect.disabled = true;
                    } finally {
                        toggleLoading(false);
                    }
                }

                bootstrap();
                renderPhotos();
                renderPaginationControls();

                prevPageBtn.addEventListener('click', () => {
                    const nextPage = Math.max(1, state.pagination.page - 1);
                    if (nextPage !== state.pagination.page) {
                        loadPhotos(nextPage);
                    }
                });

                nextPageBtn.addEventListener('click', () => {
                    const totalPages = Math.max(state.pagination.pages, 1);
                    const nextPage = Math.min(totalPages, state.pagination.page + 1);
                    if (nextPage !== state.pagination.page) {
                        loadPhotos(nextPage);
                    }
                });
            });
        </script>
    </body>
</html>
