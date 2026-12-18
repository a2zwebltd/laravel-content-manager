<?php

use A2ZWeb\ContentManager\Support\Tables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A post's sources (the statutes, rulings and documents it relies on, shown
 * under the post and emitted as schema.org `citation`) and its question and
 * answer block (shown at the end and emitted as an FAQPage). Both are JSON
 * lists, see A2ZWeb\ContentManager\Casts\AsSourceList / AsQuestionList.
 *
 * Each column is checked first, so a run that stopped half way (MariaDB/MySQL
 * apply DDL outside a transaction) finishes on the next one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable(Tables::blogPosts())) {
            return;
        }

        if (! Schema::hasColumn(Tables::blogPosts(), 'sources')) {
            Schema::table(Tables::blogPosts(), function (Blueprint $table): void {
                $table->json('sources')->nullable();
            });
        }

        if (! Schema::hasColumn(Tables::blogPosts(), 'questions')) {
            Schema::table(Tables::blogPosts(), function (Blueprint $table): void {
                $table->json('questions')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['questions', 'sources'] as $column) {
            if (Schema::hasTable(Tables::blogPosts()) && Schema::hasColumn(Tables::blogPosts(), $column)) {
                Schema::table(Tables::blogPosts(), function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
