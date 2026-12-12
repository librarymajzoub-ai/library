<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookCollectionItem extends Model
{
    protected $fillable = ['book_collection_id', 'book_id', 'quantity'];
    protected $casts = ['quantity' => 'integer'];
    public function collection() { return $this->belongsTo(BookCollection::class, 'book_collection_id'); }
    public function book() { return $this->belongsTo(Book::class); }
}
