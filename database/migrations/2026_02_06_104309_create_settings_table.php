<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
{
    Schema::create('settings', function (Blueprint $table) {
        $table->id();
        $table->string('key')->unique();
        $table->string('value');
        $table->timestamps();
    });

    // Optional: insert default USD rate
    DB::table('settings')->insert([
        'key' => 'usd_to_lbp',
        'value' => '90000',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

public function down()
{
    Schema::dropIfExists('settings');
}

};
