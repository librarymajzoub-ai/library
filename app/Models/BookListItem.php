<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookListItem extends Model
{
    protected $fillable = [
        'book_list_id',
        'book_id',
        'quantity',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'sort_order' => 'integer',
    ];

    public function list()
    {
        return $this->belongsTo(BookList::class, 'book_list_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
