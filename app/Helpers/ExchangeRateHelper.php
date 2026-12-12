<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class ExchangeRateHelper
{
    public static function usdToLbp($amount)
    {
        $rate = DB::table('settings')->where('key','usd_to_lbp')->value('value');
        return $amount * (float)$rate;
    }

    public static function lbpToUsd($amount)
    {
        $rate = DB::table('settings')->where('key','usd_to_lbp')->value('value');
        return $amount / (float)$rate;
    }
}
