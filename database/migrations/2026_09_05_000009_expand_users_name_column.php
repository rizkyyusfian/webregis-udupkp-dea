<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 357)->nullable()->change();
        });
    }

    public function down(): void
    {
        $lengthExpression = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? 'CHAR_LENGTH(name) > 255'
            : 'LENGTH(name) > 255';

        if (DB::table('users')->whereRaw($lengthExpression)->exists()) {
            throw new RuntimeException('Rollback dibatalkan karena terdapat nama pengguna yang melebihi 255 karakter.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 255)->nullable()->change();
        });
    }
};
