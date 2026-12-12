<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Currency;
use App\Models\Stationery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriceCheckController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->secure()) {
            return redirect()->away('https://' . $request->getHttpHost() . $request->getRequestUri());
        }

        return view('price-check.index');
    }

    public function certificate()
    {
        return response()->download(
            storage_path('certs/ca/library-local-ca.crt.pem'),
            'library-local-ca.cer',
            ['Content-Type' => 'application/x-x509-ca-cert']
        );
    }

    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);
        $code = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $validated['code']);
        $storedCodeCandidates = array_values(array_unique([$code, ' ' . $code, "\u{00A0}" . $code]));

        $book = Book::query()
            ->whereIn('code', $storedCodeCandidates)
            ->first(['id', 'code', 'title', 'sale_price']);

        if ($book) {
            return response()->json($this->pricePayload(
                $book->code,
                $book->title,
                (float) ($book->sale_price ?? 0)
            ));
        }

        $stationery = Stationery::query()
            ->whereIn('code', $storedCodeCandidates)
            ->first(['id', 'code', 'name', 'sale_price']);

        if ($stationery) {
            return response()->json($this->pricePayload(
                $stationery->code,
                $stationery->name,
                (float) ($stationery->sale_price ?? 0)
            ));
        }

        return response()->json([
            'found' => false,
            'message' => 'No item was found for this code.',
        ], 404);
    }

    private function pricePayload(string $code, string $name, float $salePrice): array
    {
        $exchangeRate = (float) (Currency::query()
            ->whereRaw('UPPER(name) = ?', ['USD'])
            ->value('rate_to_lbp') ?? 0);

        if ($exchangeRate <= 0) {
            $exchangeRate = (float) (DB::table('settings')
                ->where('key', 'usd_to_lbp')
                ->value('value') ?? 90000);
        }

        return [
            'found' => true,
            'code' => $code,
            'name' => $name,
            'sale_price' => $salePrice,
            'sale_price_lbp' => round($salePrice * $exchangeRate, 3),
            'exchange_rate' => $exchangeRate,
        ];
    }
}
