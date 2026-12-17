<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kept out of `users` so the picture isn't loaded with the signed-in user on every request.
        Schema::create('user_avatars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->mediumText('image'); // base64 JPEG: the same on SQLite, MySQL and Postgres
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_hash', 16)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_hash');
        });

        Schema::dropIfExists('user_avatars');
    }
};
