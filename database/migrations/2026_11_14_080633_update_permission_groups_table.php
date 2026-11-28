<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $p = config('armor.table_prefix', 'armor_');

        if (Schema::hasColumn($p.'permission_groups', 'parent_id')) {
            return;
        }

        Schema::table($p.'permission_groups', function (Blueprint $table) use($p){
            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained($p.'permission_groups')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        $p = config('armor.table_prefix', 'armor_');

        Schema::table($p.'permission_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};