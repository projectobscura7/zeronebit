<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->after('id');
            $table->foreign('parent_id')->references('id')->on('pages')->nullOnDelete();
            $table->boolean('show_in_header')->default(false)->after('status');
            $table->boolean('show_in_footer')->default(false)->after('show_in_header');
            $table->string('navigation_label')->nullable()->after('show_in_footer');
            $table->integer('sort_order')->default(0)->after('navigation_label');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn(['parent_id','show_in_header','show_in_footer','navigation_label','sort_order']);
        });
    }
};
