<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Adventure Bundle is one 6-item bundle: the 6-piece puzzle set (3),
 * the colouring book set (2) and the Small affirmation cards (1).
 * The other three versions are hidden (kept so past orders still resolve).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('bundles')
            ->whereIn('slug', ['the-adventure-bundle-6pc-large', 'the-adventure-bundle-12pc-small', 'the-adventure-bundle-12pc-large'])
            ->update(['is_active' => false]);

        DB::table('bundles')->where('slug', 'the-adventure-bundle-6pc-small')->update([
            'is_active' => true,
            'badge' => '6 Items',
            'description' => 'The Adventure Bundle: the 6-piece jigsaw puzzle set (3 puzzles), the colouring book set (2 books) and the Small Affirmation Cards.',
        ]);
    }

    public function down(): void
    {
        DB::table('bundles')->where('slug', 'like', 'the-adventure-bundle-%')->update(['is_active' => true]);
    }
};
