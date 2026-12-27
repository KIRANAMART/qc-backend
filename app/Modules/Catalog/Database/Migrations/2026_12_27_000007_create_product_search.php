<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Product search in PostgreSQL (KAN-412): full-text search for the words, pg_trgm for spelling mistakes. The rows are
 * a copy that Application\Search\IndexProducts can always make again. Rules: docs/search.md
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA public');

        // Words without their endings: "tomatoes" and "tomato" give "tomato". Unlike the english text search
        // configuration it keeps words like "all" and "out", because brands use them.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION catalog.search_stems(words text) RETURNS text
            LANGUAGE sql IMMUTABLE PARALLEL SAFE AS $$
                SELECT string_agg(coalesce((ts_lexize('pg_catalog.english_stem', part.word))[1], part.word), ' ' ORDER BY part.position)
                FROM unnest(string_to_array(words, ' ')) WITH ORDINALITY AS part(word, position)
            $$
            SQL);

        // Active products only.
        Schema::create('catalog.product_search', function (Blueprint $table): void {
            $table->foreignUlid('product_id')->primary()->constrained('catalog.products')->cascadeOnDelete();
            // All three as SearchText writes them: small letters, no accents or signs.
            $table->text('name');
            $table->text('brand')->nullable();
            $table->text('name_stems');
            // Name (A), brand (B) and own category (C), each as written and without endings.
            $table->addColumn('tsvector', 'document');
        });
        DB::statement('CREATE INDEX product_search_document_index ON catalog.product_search USING gin (document)');

        // Every word of those products, to find the nearest one to a wrong spelling.
        Schema::create('catalog.search_words', function (Blueprint $table): void {
            $table->foreignUlid('product_id')->constrained('catalog.products')->cascadeOnDelete();
            $table->text('word');
            $table->primary(['product_id', 'word']);
        });
        DB::statement('CREATE INDEX search_words_word_trigram ON catalog.search_words USING gin (word public.gin_trgm_ops)');

        // Hindi and other words customers use: aloo = potato. Filled from config/catalog-search.php.
        Schema::create('catalog.search_synonyms', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('word', 40);
            $table->string('means', 40);
            // Not these: aloo is potato, but not sweet potato.
            $table->string('except', 40)->nullable();
            $table->unique(['word', 'means']);
        });

        // What people search per store and day. No customer, phone number or address of a computer in here.
        Schema::create('catalog.search_counts', function (Blueprint $table): void {
            $table->ulid('store_id');
            $table->date('day');
            $table->string('words', 80);
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('without_result')->default(0);
            $table->primary(['store_id', 'day', 'words']);
            $table->index('day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.search_counts');
        Schema::dropIfExists('catalog.search_synonyms');
        Schema::dropIfExists('catalog.search_words');
        Schema::dropIfExists('catalog.product_search');
        DB::statement('DROP FUNCTION IF EXISTS catalog.search_stems(text)');
        // The extension stays: another module may use it.
    }
};
