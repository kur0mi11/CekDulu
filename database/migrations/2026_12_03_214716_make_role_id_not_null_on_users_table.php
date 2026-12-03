<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasNullRoles = DB::table('users')->whereNull('role_id')->exists();

        if ($hasNullRoles) {
            $userRoleId = DB::table('roles')->where('name', 'User')->value('id');

            if (! $userRoleId) {
                $now = now();
                $userRoleId = DB::table('roles')->insertGetId([
                    'name' => 'User',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('users')
                ->whereNull('role_id')
                ->update(['role_id' => $userRoleId]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable()->change();
        });
    }
};