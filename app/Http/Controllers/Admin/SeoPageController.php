<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSeoPageRequest;
use App\Models\SeoPage;
use App\Support\SeoManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SeoPageController extends Controller
{
    public function index(): View
    {
        abort_unless(auth('admin')->user()?->isSuperAdmin(), 403);

        $seoPages = SeoPage::query()
            ->with('updatedByAdmin:id,name')
            ->orderBy('path')
            ->get();

        return view('admin.seo-pages.index', [
            'seoPages' => $seoPages,
        ]);
    }

    public function edit(SeoPage $seoPage): View
    {
        abort_unless(auth('admin')->user()?->isSuperAdmin(), 403);

        return view('admin.seo-pages.edit', [
            'seoPage' => $seoPage,
            'robotsOptions' => SeoPage::ROBOTS_OPTIONS,
        ]);
    }

    public function update(UpdateSeoPageRequest $request, SeoPage $seoPage): RedirectResponse
    {
        $validated = $request->validated();

        $data = [
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'robots' => $validated['robots'],
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'schema_json' => filled($validated['schema_json'] ?? null) ? trim((string) $validated['schema_json']) : null,
            'updated_by_admin_id' => auth('admin')->id(),
        ];

        if ($request->boolean('remove_og_image') && $seoPage->og_image_path) {
            Storage::disk('public')->delete($seoPage->og_image_path);
            $data['og_image_path'] = null;
        }

        if ($request->hasFile('og_image')) {
            if ($seoPage->og_image_path) {
                Storage::disk('public')->delete($seoPage->og_image_path);
            }
            $data['og_image_path'] = $request->file('og_image')->store('seo', 'public');
        }

        $seoPage->update($data);
        SeoManager::forgetCache();

        return redirect()
            ->route('admin.seo-pages.edit', $seoPage)
            ->with('status', "SEO settings updated for {$seoPage->label}.");
    }
}
