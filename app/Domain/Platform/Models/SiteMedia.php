<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $ulid
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property string|null $alt
 * @property Carbon $created_at
 */
final class SiteMedia extends Model
{
    use HasPublicUlid;

    protected $table = 'site_media';

    protected $guarded = ['id', 'ulid'];

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
