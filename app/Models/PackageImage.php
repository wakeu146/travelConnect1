<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PackageImage extends Model
{
    protected $fillable = ['package_id', 'path', 'caption', 'is_primary', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function publicUrl(): ?string
    {
        $diskName = config('filesystems.default') === 's3' ? 's3' : 'public';
        $disk = Storage::disk($diskName);

        if (! $disk->exists($this->path)) {
            if ($diskName !== 's3') {
                return null;
            }

            $disk = Storage::disk('public');

            if (! $disk->exists($this->path)) {
                return null;
            }
        }

        $url = $disk->url($this->path);
        $version = $this->updated_at?->format('U.u') ?? crc32($this->path);

        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query(['v' => $version]);
    }

    public function storageDiskName(): string
    {
        $diskName = config('filesystems.default') === 's3' ? 's3' : 'public';

        if (Storage::disk($diskName)->exists($this->path)) {
            return $diskName;
        }

        if ($diskName === 's3' && Storage::disk('public')->exists($this->path)) {
            return 'public';
        }

        return $diskName;
    }
}
