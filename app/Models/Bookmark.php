<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Bookmark extends ExtendedModel
{
    use SoftDeletes;

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
