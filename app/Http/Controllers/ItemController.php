<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Stationery;

class ItemController extends Controller
{
    public function getByCode($code)
    {
        $book = Book::where('code', $code)->first();
        if($book) {
            return response()->json([
                'category' => 'Book',
                'name' => $book->title,
                'price' => $book->sale_price,
                'id' => $book->id
            ]);
        }

        $stationery = Stationery::where('code', $code)->first();
        if($stationery) {
            return response()->json([
                'category' => 'Stationery',
                'name' => $stationery->name,
                'price' => $stationery->sale_price,
                'id' => $stationery->id
            ]);
        }

        return response()->json(null);
    }
}
