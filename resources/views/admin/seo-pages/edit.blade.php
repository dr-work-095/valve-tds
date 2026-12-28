<x-layouts.dashboard :page-title="'Edit SEO — '.$seoPage->label" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @if (session('status'))
            <div role="status" class="alert alert-success mb-4">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-4">
                <ul class="alert-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <header class="page-header mb-4">
            <div>
                <h1 class="page-title">{{ $seoPage->label }}</h1>
                <p class="page-subtitle">
                    Path: <a href="{{ url($seoPage->path) }}" target="_blank" rel="noopener" class="text-link font-mono">{{ $seoPage->path }}</a>
                    · Key: <span class="font-mono">{{ $seoPage->page_key }}</span>
                </p>
            </div>
            <div class="panel-toolbar">
                <a href="{{ route('admin.seo-pages.index') }}" class="btn btn-outline-neutral">Back to list</a>
                <a href="{{ url($seoPage->path) }}" target="_blank" rel="noopener" class="btn btn-outline-neutral">Open page</a>
            </div>
        </header>

        <form method="POST" action="{{ route('admin.seo-pages.update', $seoPage) }}" enctype="multipart/form-data" class="panel panel-body form-stack">
            @csrf
            @method('PUT')

            {{-- Live Google search snippet preview --}}
            <section style="border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-muted); padding: 1rem 1.25rem;">
                <p class="kpi-label" style="margin: 0 0 0.5rem;">Google search preview</p>
                <p id="seoPreviewUrl" class="text-xs text-muted" style="margin: 0;">{{ $seoPage->fullCanonicalUrl() }}</p>
                <p id="seoPreviewTitle" style="margin: 0.1875rem 0 0; font-size: 1.0625rem; font-weight: 500; color: #1d4ed8;">{{ $seoPage->meta_title ?: $seoPage->label.' · ValveDesk' }}</p>
                <p id="seoPreviewDesc" class="text-sm text-muted" style="margin: 0.25rem 0 0; max-width: 44rem;">{{ $seoPage->meta_description ?: 'No meta description set yet.' }}</p>
            </section>

            <section>
                <h2 class="section-heading--sm mb-3">Search meta tags</h2>
                <div class="form-stack">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <label for="meta_title" class="form-label">Meta title</label>
                            <span id="metaTitleCount" class="text-xs text-muted">0 / 60 recommended</span>
                        </div>
                        <input id="meta_title" name="meta_title" type="text" maxlength="160" value="{{ old('meta_title', $seoPage->meta_title) }}" class="form-control" placeholder="e.g. Sales Orders · ValveDesk">
                        @error('meta_title')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <label for="meta_description" class="form-label">Meta description</label>
                            <span id="metaDescCount" class="text-xs text-muted">0 / 160 recommended</span>
                        </div>
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="320" class="form-control" placeholder="Short summary shown in Google search results.">{{ old('meta_description', $seoPage->meta_description) }}</textarea>
                        @error('meta_description')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-grid form-grid--3">
                        <div>
                            <label for="robots" class="form-label">Robots directive</label>
                            <select id="robots" name="robots" class="tom-select form-control">
                                @foreach ($robotsOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('robots', $seoPage->robots) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('robots')<p class="form-error mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="canonical_url" class="form-label">Canonical URL (optional)</label>
                            <input id="canonical_url" name="canonical_url" type="url" maxlength="500" value="{{ old('canonical_url', $seoPage->canonical_url) }}" class="form-control" placeholder="{{ $seoPage->fullCanonicalUrl() }}">
                            @error('canonical_url')<p class="form-error mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="meta_keywords" class="form-label">Keywords (optional)</label>
                            <input id="meta_keywords" name="meta_keywords" type="text" maxlength="255" value="{{ old('meta_keywords', $seoPage->meta_keywords) }}" class="form-control" placeholder="valve datasheet, sales orders">
                            @error('meta_keywords')<p class="form-error mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="section-band" style="padding-bottom: 0;">
                <h2 class="section-heading--sm mb-3">Open Graph &amp; social sharing</h2>
                <div class="form-grid form-grid--2">
                    <div>
                        <label for="og_title" class="form-label">OG title (optional)</label>
                        <input id="og_title" name="og_title" type="text" maxlength="160" value="{{ old('og_title', $seoPage->og_title) }}" class="form-control" placeholder="Falls back to meta title">
                        @error('og_title')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="og_image" class="form-label">OG image (1200×630 recommended, max 2 MB)</label>
                        <input id="og_image" name="og_image" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                        @error('og_image')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm-col-span-2">
                        <label for="og_description" class="form-label">OG description (optional)</label>
                        <textarea id="og_description" name="og_description" rows="2" maxlength="320" class="form-control" placeholder="Falls back to meta description">{{ old('og_description', $seoPage->og_description) }}</textarea>
                        @error('og_description')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    </div>
                    @if ($seoPage->og_image_path)
                        <div class="sm-col-span-2" style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
                            <img src="{{ $seoPage->ogImageUrl() }}" alt="Current OG image" style="max-height: 5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                            <label class="form-checkbox-label">
                                <input type="checkbox" name="remove_og_image" value="1">
                                Remove current image
                            </label>
                        </div>
                    @endif
                </div>
            </section>

            <section class="section-band" style="padding-bottom: 0;">
                <h2 class="section-heading--sm mb-3">Structured data (optional)</h2>
                <div>
                    <label for="schema_json" class="form-label">JSON-LD schema</label>
                    <textarea id="schema_json" name="schema_json" rows="4" class="form-control font-mono" placeholder='{"&#64;context": "https://schema.org", "&#64;type": "SoftwareApplication", "name": "ValveDesk"}'>{{ old('schema_json', $seoPage->schema_json) }}</textarea>
                    @error('schema_json')<p class="form-error mt-1">{{ $message }}</p>@enderror
                </div>
            </section>

            <div class="form-actions form-actions--flush">
                <a href="{{ route('admin.seo-pages.index') }}" class="btn btn-outline-neutral">Cancel</a>
                <button type="submit" class="btn btn-primary">Save SEO settings</button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const titleInput = document.getElementById('meta_title');
                const descInput = document.getElementById('meta_description');
                const canonicalInput = document.getElementById('canonical_url');
                const titleCount = document.getElementById('metaTitleCount');
                const descCount = document.getElementById('metaDescCount');
                const previewTitle = document.getElementById('seoPreviewTitle');
                const previewDesc = document.getElementById('seoPreviewDesc');
                const previewUrl = document.getElementById('seoPreviewUrl');
                const defaultUrl = @json($seoPage->fullCanonicalUrl());
                const fallbackTitle = @json($seoPage->label.' · ValveDesk');

                const update = () => {
                    const t = titleInput?.value ?? '';
                    const d = descInput?.value ?? '';
                    const c = canonicalInput?.value?.trim() || defaultUrl;

                    if (titleCount) {
                        titleCount.textContent = `${t.length} / 60 recommended`;
                        titleCount.style.color = t.length > 60 ? 'var(--warning-text)' : '';
                    }
                    if (descCount) {
                        descCount.textContent = `${d.length} / 160 recommended`;
                        descCount.style.color = d.length > 160 ? 'var(--warning-text)' : '';
                    }
                    if (previewTitle) previewTitle.textContent = t.trim() || fallbackTitle;
                    if (previewDesc) previewDesc.textContent = d.trim() || 'No meta description set yet.';
                    if (previewUrl) previewUrl.textContent = c;
                };

                titleInput?.addEventListener('input', update);
                descInput?.addEventListener('input', update);
                canonicalInput?.addEventListener('input', update);
                update();
            });
        </script>
    @endpush
</x-layouts.dashboard>
