<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends ExtendedModel
{
    use SoftDeletes;

    const RULES = [
        'title' => ['required', 'string', 'max:255'],
        'content' => ['required', 'string'],
        'category_id' => ['required', 'exists:categories,id'],
        'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:5120'],
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }
}
