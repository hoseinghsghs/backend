<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ستون ممکن است در برخی محیط‌ها از قبل وجود داشته باشد.
        if (! Schema::hasColumn('inventory', 'quarantined_quantity')) {
            Schema::table('inventory', function (Blueprint $table) {
                $table->unsignedInteger('quarantined_quantity')->default(0)->after('reserved_quantity');
            });
        }
    }

    public function down(): void
    {
        // این ستون بخشی از مدل فعلی انبار است؛ rollback نباید داده موجود را حذف کند.
    }
};
