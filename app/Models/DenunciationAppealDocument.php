<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DenunciationAppealDocument extends Model
{
    public const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/webp' => 'webp',
    ];

    protected $fillable = ['file_name', 'file_path', 'size'];

    protected $hidden = ['file_path'];

    public function appeal(): BelongsTo
    {
        return $this->belongsTo(DenunciationAppeal::class, 'denunciation_appeal_id');
    }
}