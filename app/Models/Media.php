<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'title',
        'type',
        'genre',
        'release_year',
        'rating',
        'creator',
        'status',
    ];

    protected $casts = [
        'release_year' => 'integer',
        'rating' => 'float',
    ];

    /**
     * Relasi many-to-many: Satu media dapat dimasukkan ke dalam koleksi oleh banyak pengguna.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')
                    ->withTimestamps();
    }
}
