<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkripsiFile extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'judul',
        'bidang_ilmu',
        'latar_belakang',
        'rumusan_masalah',
        'tujuan_penelitian',
        'metode_penelitian',
        'populasi_sampel',
        'file_path',
        'file_name',
        'file_size',
        'status',
        'completed_at'
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the skripsi file.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include completed files.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include files for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
