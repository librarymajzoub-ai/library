<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookList extends Model
{
    protected $fillable = [
        'book_school_id',
        'book_class_id',
        'name',
    ];

    public function school()
    {
        return $this->belongsTo(BookSchool::class, 'book_school_id');
    }

    public function bookClass()
    {
        return $this->belongsTo(BookClass::class, 'book_class_id');
    }

    public function items()
    {
        return $this->hasMany(BookListItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function books()
    {
        return $this->belongsToMany(Book::class, 'book_list_items')
            ->withPivot(['quantity', 'sort_order'])
            ->orderByPivot('sort_order')
            ->orderByPivot('id');
    }
}
