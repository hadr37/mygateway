<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Media is now an uploaded file on the local disk instead of a URL.
     */
    public function up(): void
    {
        foreach (['messages', 'broadcasts', 'autoreplies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('url', 'media_path');
            });
        }

        Schema::table('autoreplies', function (Blueprint $table) {
            $table->string('filename')->nullable()->after('media_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('autoreplies', function (Blueprint $table) {
            $table->dropColumn('filename');
        });

        foreach (['messages', 'broadcasts', 'autoreplies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('media_path', 'url');
            });
        }
    }
};
