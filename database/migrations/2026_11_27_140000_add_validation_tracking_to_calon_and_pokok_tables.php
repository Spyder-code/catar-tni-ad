<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('calon', function (Blueprint $table) {
            $table->unsignedBigInteger('validated_by')->nullable()->index();
            $table->timestamp('validated_at')->nullable()->index();
        });

        Schema::table('pokok', function (Blueprint $table) {
            $table->unsignedBigInteger('validated_by')->nullable()->index();
            $table->timestamp('validated_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('calon', function (Blueprint $table) {
            $table->dropColumn(['validated_by', 'validated_at']);
        });

        Schema::table('pokok', function (Blueprint $table) {
            $table->dropColumn(['validated_by', 'validated_at']);
        });
    }
};
