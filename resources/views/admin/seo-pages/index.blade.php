<x-layouts.dashboard :page-title="'SEO pages'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container--compact">
        @if (session('status'))
            <div role="status" class="alert alert-success mb-4">{{ session('status') }}</div>
        @endif

        <header class="page-header mb-4">
            <div>
                <h1 class="page-title">SEO pages</h1>
                <p class="page-subtitle">Manage meta tags, Open Graph sharing, robots, and sitemap settings for public guest pages.</p>
            </div>
            <div class="panel-toolbar">
                <a href="{{ route('seo.robots') }}" target="_blank" rel="noopener" class="btn btn-outline-neutral">robots.txt</a>
                <a href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener" class="btn btn-outline-neutral">sitemap.xml</a>
            </div>
        </header>

        <section class="panel table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Page</th>
                        <th>URL path</th>
                        <th>Meta title</th>
                        <th>Robots</th>
                        <th>Updated</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seoPages as $seoPage)
                        <tr>
                            <td class="font-medium">{{ $seoPage->label }}</td>
                            <td>
                                <a href="{{ url($seoPage->path) }}" target="_blank" rel="noopener" class="text-link font-mono text-xs">{{ $seoPage->path }}</a>
                            </td>
                            <td>
                                @if (filled($seoPage->meta_title))
                                    <span>{{ \Illuminate\Support\Str::limit($seoPage->meta_title, 52) }}</span>
                                @else
                                    <span class="text-muted">Using default</span>
                                @endif
                            </td>
                            <td>
                                <span @class(['badge', 'badge-emerald' => $seoPage->isIndexable(), 'badge-amber' => ! $seoPage->isIndexable()])>
                                    {{ $seoPage->robots }}
                                </span>
                            </td>
                            <td class="text-xs text-muted">
                                {{ $seoPage->updated_at?->format('d M Y') ?? '—' }}
                                @if ($seoPage->updatedByAdmin)
                                    · {{ $seoPage->updatedByAdmin->name }}
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.seo-pages.edit', $seoPage) }}" class="btn btn-outline-neutral btn-sm">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="report-cell-empty">No SEO pages found. Run <code>php artisan db:seed --class=SeoPageSeeder</code>.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-layouts.dashboard>
