<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client CR #08 / #09: "World" and "State-Wise News" navigation tabs.
 *
 * Creates the backing categories for English and Hindi so editors can file
 * stories under them. Slugs are shared across languages ("world", "state-news",
 * "uttar-pradesh", ...); the news API resolves slugs per language.
 * Idempotent: existing rows (matched by language + slug) are left untouched, so
 * anything the editorial team renames or reorders in the admin panel is kept.
 */
return new class extends Migration
{
    private const WORLD = ['slug' => 'world', 'en' => 'World News', 'hi' => 'दुनिया'];

    private const STATE_NEWS = ['slug' => 'state-news', 'en' => 'State News', 'hi' => 'राज्य'];

    private const STATES = [
        ['slug' => 'uttar-pradesh',    'en' => 'Uttar Pradesh',    'hi' => 'उत्तर प्रदेश'],
        ['slug' => 'bihar',            'en' => 'Bihar',            'hi' => 'बिहार'],
        ['slug' => 'haryana',          'en' => 'Haryana',          'hi' => 'हरियाणा'],
        ['slug' => 'uttarakhand',      'en' => 'Uttarakhand',      'hi' => 'उत्तराखंड'],
        ['slug' => 'delhi',            'en' => 'Delhi',            'hi' => 'दिल्ली'],
        ['slug' => 'madhya-pradesh',   'en' => 'Madhya Pradesh',   'hi' => 'मध्य प्रदेश'],
        ['slug' => 'rajasthan',        'en' => 'Rajasthan',        'hi' => 'राजस्थान'],
        ['slug' => 'jharkhand',        'en' => 'Jharkhand',        'hi' => 'झारखंड'],
        ['slug' => 'chhattisgarh',     'en' => 'Chhattisgarh',     'hi' => 'छत्तीसगढ़'],
        ['slug' => 'punjab',           'en' => 'Punjab',           'hi' => 'पंजाब'],
        ['slug' => 'himachal-pradesh', 'en' => 'Himachal Pradesh', 'hi' => 'हिमाचल प्रदेश'],
    ];

    public function up(): void
    {
        $languages = DB::table('tbl_languages')->whereIn('code', ['en', 'hi'])->pluck('id', 'code');

        foreach ($languages as $code => $languageId) {
            $nextOrder = (int) DB::table('tbl_category')->where('language_id', $languageId)->max('row_order') + 1;

            $this->ensureCategory($languageId, self::WORLD['slug'], self::WORLD[$code], $nextOrder++);
            $stateId = $this->ensureCategory($languageId, self::STATE_NEWS['slug'], self::STATE_NEWS[$code], $nextOrder++);

            foreach (self::STATES as $index => $state) {
                $exists = DB::table('tbl_subcategory')
                    ->where('language_id', $languageId)
                    ->where('category_id', $stateId)
                    ->where('slug', $state['slug'])
                    ->exists();

                if (!$exists) {
                    DB::table('tbl_subcategory')->insert([
                        'language_id' => $languageId,
                        'category_id' => $stateId,
                        'subcategory_name' => $state[$code],
                        'slug' => $state['slug'],
                        'row_order' => $index + 1,
                        'image' => '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function ensureCategory(int $languageId, string $slug, string $name, int $rowOrder): int
    {
        $id = DB::table('tbl_category')->where('language_id', $languageId)->where('slug', $slug)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('tbl_category')->insertGetId([
            'language_id' => $languageId,
            'category_name' => $name,
            'slug' => $slug,
            'row_order' => $rowOrder,
            'image' => null,
            'meta_title' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Remove only categories/subcategories that have no news attached.
        $slugs = [self::WORLD['slug'], self::STATE_NEWS['slug']];
        $stateSlugs = array_column(self::STATES, 'slug');

        $stateCategoryIds = DB::table('tbl_category')->where('slug', self::STATE_NEWS['slug'])->pluck('id');
        DB::table('tbl_subcategory')
            ->whereIn('category_id', $stateCategoryIds)
            ->whereIn('slug', $stateSlugs)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('tbl_news')->whereColumn('tbl_news.subcategory_id', 'tbl_subcategory.id');
            })
            ->delete();

        DB::table('tbl_category')
            ->whereIn('slug', $slugs)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('tbl_news')->whereColumn('tbl_news.category_id', 'tbl_category.id');
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('tbl_subcategory')->whereColumn('tbl_subcategory.category_id', 'tbl_category.id');
            })
            ->delete();
    }
};
