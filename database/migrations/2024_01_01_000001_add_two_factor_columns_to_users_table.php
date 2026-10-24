<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        foreach (['admin_users', 'customers'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                if (!Schema::hasColumn($tbl, 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable();
                }
                if (!Schema::hasColumn($tbl, 'two_factor_enabled')) {
                    $table->boolean('two_factor_enabled')->default(false);
                }
                if (!Schema::hasColumn($tbl, 'two_factor_type')) {
                    $table->string('two_factor_type')->nullable();
                }
                if (!Schema::hasColumn($tbl, 'two_factor_verified_at')) {
                    $table->timestamp('two_factor_verified_at')->nullable();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('admin_users', 'two_factor_enabled')) {
            Schema::table('admin_users', function (Blueprint $table) {
                $table->dropColumn(['two_factor_secret', 'two_factor_enabled', 'two_factor_type', 'two_factor_verified_at']);
            });
        }

        if (Schema::hasColumn('users', 'two_factor_enabled')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['two_factor_secret', 'two_factor_enabled', 'two_factor_type', 'two_factor_verified_at']);
            });
        }

        if (Schema::hasColumn('customers', 'two_factor_enabled')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn(['two_factor_secret', 'two_factor_enabled', 'two_factor_type', 'two_factor_verified_at']);
            });
        }
    }
};
