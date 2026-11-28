<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hindi editors need the same categories as English ones in Create News
 * (categories are stored per language). Creates a Hindi counterpart for every
 * English category/subcategory that does not have one yet (matched by slug),
 * with a Hindi name for the standard slugs. Existing Hindi rows are untouched,
 * so names edited in the admin panel are kept. Safe to run repeatedly.
 */
return new class extends Migration
{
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
        'health-plus' => 'हेल्थ+',
        'beauty' => 'ब्यूटी',
        'food' => 'खान-पान',
        'style' => 'स्टाइल',
        'relationships' => 'रिश्ते',
        'parenting' => 'पेरेंटिंग',
        'lifestyle' => 'लाइफस्टाइल',
        'national' => 'देश',
        'crime' => 'अपराध',
        'auto' => 'ऑटो',
        'astrology' => 'राशिफल',
        'jobs' => 'नौकरी',
        'opinion' => 'विचार',
    ];

    public function up(): void
    {
        $enId = DB::table('tbl_languages')->where('code', 'en')->value('id');
        $hiId = DB::table('tbl_languages')->where('code', 'hi')->value('id');
        if (!$enId || !$hiId) {
            return;
        }

        foreach (DB::table('tbl_category')->where('language_id', $enId)->orderBy('row_order')->orderBy('id')->get() as $en) {
            $hiCategoryId = DB::table('tbl_category')->where('language_id', $hiId)->where('slug', $en->slug)->value('id');

            if (!$hiCategoryId) {
                $name = self::HINDI_NAMES[$en->slug] ?? $en->category_name;
                $hiCategoryId = DB::table('tbl_category')->insertGetId([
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

            $subcategories = DB::table('tbl_subcategory')->where('category_id', $en->id)->orderBy('row_order')->orderBy('id')->get();
            foreach ($subcategories as $sub) {
                $exists = DB::table('tbl_subcategory')
                    ->where('language_id', $hiId)
                    ->where('category_id', $hiCategoryId)
                    ->where('slug', $sub->slug)
                    ->exists();
                if ($exists) {
                    continue;
                }

                DB::table('tbl_subcategory')->insert([
                    'language_id' => $hiId,
                    'category_id' => $hiCategoryId,
                    'subcategory_name' => self::HINDI_NAMES[$sub->slug] ?? $sub->subcategory_name,
                    'slug' => $sub->slug,
                    'row_order' => (int) $sub->row_order,
                    'image' => $sub->image ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: Hindi categories may already hold Hindi articles.
    }
};
