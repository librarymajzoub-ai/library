<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Currency;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        Currency::updateOrCreate(['name'=>'LBP'], ['rate_to_lbp'=>1]);
        Currency::updateOrCreate(['name'=>'USD'], ['rate_to_lbp'=>40000]); // example
    }
}
