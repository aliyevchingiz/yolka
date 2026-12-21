<?php

namespace App\Models;

use Database\Factories\SnowballFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Qartopu: qonaq telefonundan Şaxta babaya atır, yolka ekranı onu göstərir.
 */
#[Fillable(['photo_id'])]
class Snowball extends Model
{
    /** @use HasFactory<SnowballFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Photo, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }
}
