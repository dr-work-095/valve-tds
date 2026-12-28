<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SeoPage extends Model
{
    public const ROBOTS_OPTIONS = [
        'index,follow' => 'Index & Follow (default)',
        'noindex,follow' => 'No Index, Follow',
        'index,nofollow' => 'Index, No Follow',
        'noindex,nofollow' => 'No Index & No Follow',
    ];

    protected $connection = 'central';

    protected $fillable = [
        'page_key',
        'label',
        'path',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'robots',
        'og_title',
        'og_description',
        'og_image_path',
        'schema_json',
        'updated_by_admin_id',
    ];

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    public function ogImageUrl(): ?string
    {
        if (! $this->og_image_path) {
            return null;
        }

        return Storage::disk('public')->url($this->og_image_path);
    }

    public function isIndexable(): bool
    {
        return str_starts_with(strtolower((string) $this->robots), 'index');
    }

    public function fullCanonicalUrl(): string
    {
        if (filled($this->canonical_url)) {
            return (string) $this->canonical_url;
        }

        $base = rtrim((string) config('app.url'), '/');
        $path = '/'.ltrim((string) $this->path, '/');

        return $path === '/' ? $base : $base.$path;
    }
}
