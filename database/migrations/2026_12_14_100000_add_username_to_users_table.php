<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Anmeldename für den Login (alternativ zur E-Mail).
     * Bestehende Benutzer erhalten den Teil vor dem @ ihrer E-Mail (bei Kollision mit Zähler).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
        });

        $taken = [];

        DB::table('users')->orderBy('id')->select(['id', 'email'])->each(function (object $user) use (&$taken) {
            $base = Str::lower(Str::before($user->email, '@'));
            $username = $base;

            for ($i = 2; in_array($username, $taken, true); $i++) {
                $username = $base.$i;
            }

            $taken[] = $username;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
