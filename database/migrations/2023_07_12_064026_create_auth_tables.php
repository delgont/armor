<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAuthTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $p = config('armor.table_prefix', 'armor_');

        if (!Schema::hasTable($p.'permission_groups')) {
            Schema::create($p.'permission_groups', function (Blueprint $table) use($p) {
                $table->id('id');
                $table->uuid('uuid')->nullable()->unique();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->string('registrar')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable($p.'permissions')) {
            Schema::create($p.'permissions', function (Blueprint $table) use($p){
                $table->id('id');
                $table->uuid('uuid')->nullable()->unique();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->integer('order')->nullable();
                $table->unsignedBigInteger('permission_group_id')->nullable();
                $table->timestamps();

                $table->foreign('permission_group_id')->references('id')->on($p.'permission_groups')->onDelete('set null');
            });
        }

        if (!Schema::hasTable($p.'role_groups')) {
            Schema::create($p.'role_groups', function (Blueprint $table) use($p) {
                $table->id('id');
                $table->uuid('uuid')->nullable()->unique();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->string('registrar')->nullable();

                $table->timestamps();
            });
        }

        if (!Schema::hasTable($p.'roles')) {
            Schema::create($p.'roles', function (Blueprint $table) use($p){
                $table->id('id');
                $table->uuid('uuid')->nullable()->unique();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->integer('order')->nullable();
                $table->unsignedBigInteger('role_group_id')->nullable();
                $table->timestamps();
                $table->foreign('role_group_id')->references('id')->on($p.'role_groups')->onDelete('set null');

            });
        }

        if (!Schema::hasTable($p.'model_has_permissions') && Schema::hasTable($p.'permissions')) {
            Schema::create($p.'model_has_permissions', function (Blueprint $table) use($p) {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->timestamps();

                $table->index(['model_type', 'model_id'], 'model_has_roles_model_id_model_type_index');

                $table->foreign('permission_id')
                ->references('id')
                ->on($p.'permissions')
                ->onDelete('cascade');

                $table->primary(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
            });
        }

        if (!Schema::hasTable($p.'model_has_roles') && Schema::hasTable($p.'roles')) {
            Schema::create($p.'model_has_roles', function (Blueprint $table) use($p){
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->timestamps();

                $table->foreign('role_id')
                ->references('id')
                ->on($p.'roles')
                ->onDelete('cascade');

                $table->primary(['role_id', 'model_id', 'model_type'],
                'model_has_roles_role_model_type_primary');
            });
        }
       
        if (!Schema::hasTable($p.'role_has_permissions') && Schema::hasTable($p.'roles')) {
            Schema::create($p.'role_has_permissions', function (Blueprint $table) use($p){
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('permission_id');
                $table->timestamps();

                $table->foreign('role_id')
                ->references('id')
                ->on($p.'roles')
                ->onDelete('cascade');

                $table->foreign('permission_id')
                ->references('id')
                ->on($p.'permissions')
                ->onDelete('cascade');

                $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
            });
        }
       
       
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $p = config('armor.table_prefix', 'armor_');

        Schema::dropIfExists($p.'permission_groups');
        Schema::dropIfExists($p.'permissions');
        Schema::dropIfExists($p.'permission_groups');
        Schema::dropIfExists($p.'model_has_roles');
        Schema::dropIfExists($p.'role_has_permissions');
    }
}
