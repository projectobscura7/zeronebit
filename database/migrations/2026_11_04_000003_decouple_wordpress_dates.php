<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move WordPress timestamps into Laravel's created_at/updated_at, then
     * drop the legacy wp_* columns.
     *
     * Products and pages created by the importer get their original WordPress
     * dates. Rows created in Laravel (AI content) keep their existing dates.
     */
    public function up(): void
    {
        $this->backfill('products');
        $this->backfill('pages');

        $this->dropWordPressColumns('products');
        $this->dropWordPressColumns('pages');
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('wp_id')->nullable()->index();
            $table->timestamp('wp_created_at')->nullable();
            $table->timestamp('wp_modified_at')->nullable();
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('wp_id')->nullable();
            $table->timestamp('wp_created_at')->nullable();
            $table->timestamp('wp_modified_at')->nullable();
        });
    }

    private function backfill(string $table): void
    {
        if (Schema::hasColumn($table, 'wp_created_at')) {
            $updatedExpression = Schema::hasColumn($table, 'wp_modified_at')
                ? 'COALESCE(wp_modified_at, wp_created_at, updated_at)'
                : 'COALESCE(wp_created_at, updated_at)';

            DB::table($table)
                ->whereNotNull('wp_created_at')
                ->update([
                    'created_at' => DB::raw('wp_created_at'),
                    'updated_at' => DB::raw($updatedExpression),
                ]);
        }

        if (Schema::hasColumn($table, 'wp_modified_at') && ! Schema::hasColumn($table, 'wp_created_at')) {
            DB::table($table)
                ->whereNotNull('wp_modified_at')
                ->update(['updated_at' => DB::raw('wp_modified_at')]);
        }
    }

    private function dropWordPressColumns(string $table): void
    {
        $columns = array_values(array_filter(
            ['wp_id', 'wp_created_at', 'wp_modified_at'],
            fn (string $column) => Schema::hasColumn($table, $column)
        ));

        if ($columns === []) {
            return;
        }

        Schema::table($table, function (Blueprint $schema) use ($columns) {
            $schema->dropColumn($columns);
        });
    }
};
