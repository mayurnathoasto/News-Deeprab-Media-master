<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client CR #01 follow-up: articles written in Hindi were stored under English
 * (Hindi did not exist as a language), so /hi showed "no data".
 *
 * Moves every article whose TITLE is in Devanagari from English to Hindi, and
 * re-points its category / subcategory / tags to Hindi equivalents (matched by
 * slug, created when missing). Each move is logged in tbl_news_language_moves so
 * down() restores the exact previous language, category, subcategory and tags.
 */
return new class extends Migration
{
    /** Hindi names for the standard category slugs; anything else keeps its English name (editable in admin). */
    private const HINDI_NAMES = [
        'technology' => 'तकनीक',
        'science' => 'विज्ञान',
        'business' => 'व्यापार',
        'religion' => 'धर्म',
        'health' => 'स्वास्थ्य',
        'entertainment' => 'मनोरंजन',
        'sports' => 'खेल',
        'politics' => 'राजनीति',
        'education' => 'शिक्षा',
        'top-news' => 'टॉप न्यूज़',
        'world' => 'दुनिया',
        'state-news' => 'राज्य',
        'trending' => 'ट्रेंडिंग',
    ];

    public function up(): void
    {
        $hiId = DB::table('tbl_languages')->where('code', 'hi')->value('id');
        $enId = DB::table('tbl_languages')->where('code', 'en')->value('id');
        if (!$hiId || !$enId) {
            return; // requires 2026_11_28_100000_add_hindi_language
        }

        if (!Schema::hasTable('tbl_news_language_moves')) {
            Schema::create('tbl_news_language_moves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('news_id')->index();
                $table->integer('from_language_id');
                $table->integer('from_category_id')->nullable();
                $table->integer('from_subcategory_id')->nullable();
                $table->string('from_tag_id', 255)->nullable();
                $table->timestamps();
            });
        }

        DB::table('tbl_news')
            ->where('language_id', $enId)
            ->select('id', 'title', 'category_id', 'subcategory_id', 'tag_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($hiId, $enId) {
                foreach ($rows as $news) {
                    if (!$this->isHindi((string) $news->title)) {
                        continue;
                    }

                    DB::transaction(function () use ($news, $hiId, $enId) {
                        $categoryId = $news->category_id ? $this->hindiCategoryId((int) $news->category_id, $hiId) : $news->category_id;
                        $subcategoryId = ($news->subcategory_id && $categoryId)
                            ? $this->hindiSubcategoryId((int) $news->subcategory_id, (int) $categoryId, $hiId)
                            : $news->subcategory_id;
                        $tagIds = $this->hindiTagIds($news->tag_id, $hiId);

                        DB::table('tbl_news_language_moves')->insert([
                            'news_id' => $news->id,
                            'from_language_id' => $enId,
                            'from_category_id' => $news->category_id,
                            'from_subcategory_id' => $news->subcategory_id,
                            'from_tag_id' => $news->tag_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('tbl_news')->where('id', $news->id)->update([
                            'language_id' => $hiId,
                            'category_id' => $categoryId,
                            'subcategory_id' => $subcategoryId,
                            'tag_id' => $tagIds,
                        ]);
                    });
                }
            });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_news_language_moves')) {
            return;
        }

        foreach (DB::table('tbl_news_language_moves')->orderByDesc('id')->get() as $move) {
            DB::table('tbl_news')->where('id', $move->news_id)->update([
                'language_id' => $move->from_language_id,
                'category_id' => $move->from_category_id,
                'subcategory_id' => $move->from_subcategory_id,
                'tag_id' => $move->from_tag_id,
            ]);
        }

        // Hindi categories/subcategories/tags created here are left in place: they are
        // harmless when empty and editors may already be using them.
        Schema::dropIfExists('tbl_news_language_moves');
    }

    /** Same rule as the website's isDevanagariText(): Devanagari letters >= 30% of Latin letters. */
    private function isHindi(string $text): bool
    {
        $devanagari = preg_match_all('/\p{Devanagari}/u', $text);
        $latin = preg_match_all('/[A-Za-z]/', $text);
        return $devanagari > 0 && $devanagari >= $latin * 0.3;
    }

    private function hindiCategoryId(int $enCategoryId, int $hiId): ?int
    {
        $en = DB::table('tbl_category')->where('id', $enCategoryId)->first();
        if (!$en) {
            return null;
        }

        $existing = DB::table('tbl_category')->where('language_id', $hiId)->where('slug', $en->slug)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $name = self::HINDI_NAMES[$en->slug] ?? $en->category_name;
        return (int) DB::table('tbl_category')->insertGetId([
            'language_id' => $hiId,
            'category_name' => $name,
            'slug' => $en->slug,
            'row_order' => (int) $en->row_order,
            'image' => $en->image,
            'meta_title' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function hindiSubcategoryId(int $enSubcategoryId, int $hiCategoryId, int $hiId): ?int
    {
        $en = DB::table('tbl_subcategory')->where('id', $enSubcategoryId)->first();
        if (!$en) {
            return null;
        }

        $existing = DB::table('tbl_subcategory')
            ->where('language_id', $hiId)
            ->where('category_id', $hiCategoryId)
            ->where('slug', $en->slug)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('tbl_subcategory')->insertGetId([
            'language_id' => $hiId,
            'category_id' => $hiCategoryId,
            'subcategory_name' => self::HINDI_NAMES[$en->slug] ?? $en->subcategory_name,
            'slug' => $en->slug,
            'row_order' => (int) $en->row_order,
            'image' => $en->image ?? '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function hindiTagIds(?string $tagIds, int $hiId): ?string
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $tagIds)));
        if (!$ids) {
            return $tagIds; // no tags: keep the original value (NULL or '') untouched
        }

        $mapped = [];
        foreach (DB::table('tbl_tag')->whereIn('id', $ids)->get() as $tag) {
            $hiTag = DB::table('tbl_tag')->where('language_id', $hiId)->where('slug', $tag->slug)->value('id');
            if (!$hiTag) {
                $hiTag = DB::table('tbl_tag')->insertGetId([
                    'language_id' => $hiId,
                    'tag_name' => self::HINDI_NAMES[$tag->slug] ?? $tag->tag_name,
                    'slug' => $tag->slug,
                    'meta_title' => $tag->meta_title,
                    'meta_description' => $tag->meta_description,
                    'meta_keyword' => $tag->meta_keyword,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $mapped[] = (int) $hiTag;
        }

        return $mapped ? implode(',', $mapped) : null;
    }
};
