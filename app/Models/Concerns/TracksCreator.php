<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Mencatat siapa yang membuat sebuah transaksi (audit trail).
 *
 * `created_by` diisi otomatis dari user yang sedang login, sengaja tidak masuk
 * $fillable sehingga tidak bisa dipalsukan lewat input request.
 */
trait TracksCreator
{
    public static function bootTracksCreator(): void
    {
        static::creating(function (Model $model) {
            if ($model->getAttribute('created_by') === null && Auth::id() !== null) {
                $model->setAttribute('created_by', Auth::id());
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
