<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends ExtendedModel
{
    use SoftDeletes;

    const RULES = [
        'name' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
    ];

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
