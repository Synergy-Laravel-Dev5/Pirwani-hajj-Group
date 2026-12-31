<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('visa_types') && !Schema::hasColumn('visa_types', 'b2c_rate_pkr')) {
            Schema::table('visa_types', function (Blueprint $table) {
                $table->decimal('b2c_rate_pkr', 12, 2)->default(0)->after('b2b_rate_pkr');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('visa_types') && Schema::hasColumn('visa_types', 'b2c_rate_pkr')) {
            Schema::table('visa_types', function (Blueprint $table) {
                $table->dropColumn('b2c_rate_pkr');
            });
        }
    }
};
