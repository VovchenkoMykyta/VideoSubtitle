<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserVideo extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'file_path',
        'user_id',
        'subtitles_file',
        'preview_file',
        'subtitle_text',
        'video_subtitles'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
