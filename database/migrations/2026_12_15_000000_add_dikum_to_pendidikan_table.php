<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pendidikan', 'dikum')) {
            Schema::table('pendidikan', function (Blueprint $table) {
                $table->string('dikum')->nullable()->after('sma');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pendidikan', 'dikum')) {
            Schema::table('pendidikan', function (Blueprint $table) {
                $table->dropColumn('dikum');
            });
        }
    }
};
