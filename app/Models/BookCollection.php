<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookCollection extends Model
{
    protected $fillable = ['code', 'name', 'description'];

    protected $appends = ['sale_price', 'purchase_price', 'quantity'];

    public function items()
    {
        return $this->hasMany(BookCollectionItem::class)->orderBy('id');
    }

    public function books()
    {
        return $this->belongsToMany(Book::class, 'book_collection_items')
            ->withPivot('quantity')->withTimestamps();
    }

    public function invoiceItems()
    {
        return $this->morphMany(InvoiceItem::class, 'item');
    }

    public function getSalePriceAttribute(): float
    {
        return (float) $this->componentBooks()->sum(fn ($item) => $item->quantity * (float) ($item->book?->sale_price ?? 0));
    }

    public function getPurchasePriceAttribute(): float
    {
        return (float) $this->componentBooks()->sum(fn ($item) => $item->quantity * (float) ($item->book?->purchase_price ?? 0));
    }

    public function getQuantityAttribute(): int
    {
        $items = $this->componentBooks();
        return $items->isEmpty() ? 0 : (int) $items->min(fn ($item) => intdiv(max((int) ($item->book?->quantity ?? 0), 0), $item->quantity));
    }

    private function componentBooks()
    {
        return $this->relationLoaded('items') ? $this->items : $this->items()->with('book')->get();
    }
}
