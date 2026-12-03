<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DenunciationAppealDocument extends Model
{
    protected $fillable = ['file_name', 'file_path', 'size'];

    protected $hidden = ['file_path'];
}