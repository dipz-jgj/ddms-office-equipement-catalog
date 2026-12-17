<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasUnsupportedStatus = DB::table('equipments')
            ->whereNotNull('status')
            ->whereNotIn('status', ['active', 'inactive'])
            ->exists();

        if ($hasUnsupportedStatus) {
            throw new \RuntimeException('Equipment status contains values other than active or inactive. Resolve them before migrating.');
        }

        DB::table('equipments')->where('status', 'active')->update(['status' => true]);
        DB::table('equipments')->where('status', 'inactive')->update(['status' => false]);

        Schema::table('equipments', function (Blueprint $table): void {
            $table->boolean('status')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('equipments')->whereNull('status')->exists()) {
            throw new \RuntimeException('Cannot restore required string status while equipment rows have no status value.');
        }

        Schema::table('equipments', function (Blueprint $table): void {
            $table->string('status', 20)->nullable(false)->change();
        });

        DB::table('equipments')->where('status', true)->update(['status' => 'active']);
        DB::table('equipments')->where('status', false)->update(['status' => 'inactive']);
    }
};