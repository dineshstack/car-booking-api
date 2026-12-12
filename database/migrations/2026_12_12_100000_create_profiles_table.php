<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            // Unique makes it one profile per user. Restrict, not cascade: a cascade would
            // remove the row inside MySQL and leave the person's photo behind on disk.
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            // Contact email, separate from the login email in users. 254 is the longest valid address.
            $table->string('email', 254)->unique();
            // E.164: "+" and up to 15 digits. A number type would lose the "+" and leading zeros.
            $table->string('phone', 16);
            // Age is calculated from this and never stored, because a stored age goes out of date.
            $table->date('birthday');
            $table->string('gender', 20);
            $table->char('nationality', 2); // ISO 3166-1 alpha-2, such as AE
            $table->string('profile_picture_path')->nullable(); // the file itself is on a storage disk
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
