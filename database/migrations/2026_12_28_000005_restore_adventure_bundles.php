<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Undo 2026_12_28_000004: all four Adventure Bundle versions are offered again,
 * with their original badges and descriptions.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('bundles')->where('slug', 'like', 'the-adventure-bundle-%')->update(['is_active' => true]);

        DB::table('bundles')->where('slug', 'the-adventure-bundle-6pc-small')->where('badge', '6 Items')->update([
            'badge' => '6-Piece Puzzles + Small Cards',
            'description' => 'The Adventure Bundle with three 6-piece puzzles, both colouring books and the Small Affirmation Cards.',
        ]);
    }

    public function down(): void
    {
        // Nothing to undo: this only restores the earlier state.
    }
};
