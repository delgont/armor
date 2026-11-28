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
        $p = config('armor.table_prefix', 'armor_');

        Schema::create($p.'audit_logs', function (Blueprint $table) use($p) {
            $table->id();
            
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type')->nullable();

            $table->string('action');
            $table->text('message')->nullable();
            $table->text('message_html')->nullable();
            
            $table->json('before_change')->nullable();
            $table->json('after_change')->nullable();

            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method', 10)->nullable();

            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            $table->unsignedBigInteger('action_id')->nullable();

            $table->timestamp('performed_at')->useCurrent();

            $table->foreign('action_id')
            ->references('id')
            ->on($p.'system_actions')
            ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $p = config('armor.table_prefix', 'armor_');

        Schema::dropIfExists($p.'audit_logs');
    }
};
