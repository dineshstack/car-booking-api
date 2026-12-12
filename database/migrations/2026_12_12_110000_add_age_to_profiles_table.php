<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('birthday');
        });

        // Profiles created before this column existed get their age from the birthday.
        DB::table('profiles')->update(['age' => DB::raw('TIMESTAMPDIFF(YEAR, birthday, UTC_DATE())')]);

        Schema::table('profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('age');
        });
    }
};
