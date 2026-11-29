<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Schema::getForeignKeys('audit_logs') as $key) {
            if ($key['columns'] === ['unit_id']) {
                Schema::table('audit_logs', fn (Blueprint $t) => $t->dropForeign(['unit_id']));
            }
        }
    }

    public function down(): void
    { /* Audit history deliberately remains independent of deleted unit rows. */
    }
};
