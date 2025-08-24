<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bab2Data extends Model
{
    use HasFactory;

    protected $table = 'bab2_data';

    protected $fillable = [
        'user_id',
        'skripsi_id',
        'uploaded_file_path',
        'konsep_utama',
        'teori_pendukung',
        'penelitian_terdahulu',
        'gap_penelitian',
        'kerangka_teori',
        'hipotesis',
        'kata_kunci'
    ];

    protected $casts = [
        'kata_kunci' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the user that owns the Bab2Data
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the skripsi file that this Bab2Data belongs to
     */
    public function skripsiFile(): BelongsTo
    {
        return $this->belongsTo(SkripsiFile::class, 'skripsi_id');
    }

    /**
     * Scope to get data for specific user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get formatted kata kunci as string
     */
    public function getFormattedKataKunciAttribute()
    {
        if (is_array($this->kata_kunci)) {
            return implode(', ', $this->kata_kunci);
        }
        return $this->kata_kunci;
    }

    /**
     * Check if all required fields are filled
     */
    public function isComplete()
    {
        $requiredFields = [
            'konsep_utama',
            'teori_pendukung',
            'penelitian_terdahulu',
            'gap_penelitian',
            'kerangka_teori'
        ];

        foreach ($requiredFields as $field) {
            if (empty($this->$field)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get completion percentage
     */
    public function getCompletionPercentage()
    {
        $fields = [
            'konsep_utama',
            'teori_pendukung',
            'penelitian_terdahulu',
            'gap_penelitian',
            'kerangka_teori',
            'hipotesis'
        ];

        $filledFields = 0;
        foreach ($fields as $field) {
            if (!empty($this->$field)) {
                $filledFields++;
            }
        }

        return round(($filledFields / count($fields)) * 100);
    }
}