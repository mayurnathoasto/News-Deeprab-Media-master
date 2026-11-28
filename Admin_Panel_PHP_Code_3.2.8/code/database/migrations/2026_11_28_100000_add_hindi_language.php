<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client CR #05: make Hindi selectable in Create News (alongside English (US)).
 * Articles are stored per language_id, so without a Hindi row every Hindi
 * article was saved and served as English.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('tbl_languages')->where('code', 'hi')->exists();

        if ($exists) {
            DB::table('tbl_languages')->where('code', 'hi')->update([
                'status' => 1,
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table('tbl_languages')->insert([
            'language' => 'Hindi',
            'display_name' => 'हिन्दी',
            'code' => 'hi',
            'status' => 1,
            'isRTL' => 0,
            'image' => null,
            'app_file' => 'hi_app.json',
            'web_file' => 'hi_web.json',
            'panel_file' => 'hi.json',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Only remove the row if no content has been attached to it yet.
        $id = DB::table('tbl_languages')->where('code', 'hi')->value('id');
        if ($id && !DB::table('tbl_news')->where('language_id', $id)->exists()) {
            DB::table('tbl_languages')->where('id', $id)->delete();
        }
    }
};
