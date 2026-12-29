<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds paragraph breaks and bullet lists to product descriptions, and changes
 * the Kiki & Labi description to "Join Kiki and Labi". A description is only
 * changed if it still has the old text, so edits made in the admin are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (self::texts() as $sku => [$old, $new]) {
            DB::table('products')->where('sku', $sku)->where('description', $old)->update(['description' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::texts() as $sku => [$old, $new]) {
            DB::table('products')->where('sku', $sku)->where('description', $new)->update(['description' => $old, 'updated_at' => now()]);
        }
    }

    public static function texts(): array
    {
        return [
            'PD-PUZ-SET-6' => [
                'All three 6-piece scripture puzzles: Give Thanks (Psalm 107:1), Rejoice Always (Philippians 4:4) and Enduring Love (1 Chronicles 16:34). Best for preschoolers aged 3 to 6. Not suitable for children under 3 (small pieces).',
                "All three 6-piece scripture puzzles:\n- Give Thanks (Psalm 107:1)\n- Rejoice Always (Philippians 4:4)\n- Enduring Love (1 Chronicles 16:34)\n\nBest for preschoolers aged 3 to 6.\n\nNot suitable for children under 3 (small pieces).",
            ],
            'PD-PUZ-SET-12' => [
                'Both 12-piece scripture puzzles: Pray Continually (1 Thessalonians 5:16-18) and Strength & Shield (Psalms 28:7). Best for children over 6. Not suitable for children under 3 (small pieces).',
                "Both 12-piece scripture puzzles:\n- Pray Continually (1 Thessalonians 5:16-18)\n- Strength & Shield (Psalms 28:7)\n\nBest for children over 6.\n\nNot suitable for children under 3 (small pieces).",
            ],
            'PD-PUZ-SET-MIX' => [
                'A mix of levels: two 6-piece puzzles and one 12-piece puzzle from our scripture puzzle range. Tell us your preferred designs in the order notes at checkout. Not suitable for children under 3 (small pieces).',
                "A mix of levels: two 6-piece puzzles and one 12-piece puzzle from our scripture puzzle range.\n\nTell us your preferred designs in the order notes at checkout.\n\nNot suitable for children under 3 (small pieces).",
            ],
            'PD-FC-001' => [
                'Biblical affirmation flashcards by Pelumi Dada, with positive declarations and scripture themes for children. Available in a Small size and a Big size (16 cm x 11.5 cm x 3 cm).',
                "Biblical affirmation flashcards by Pelumi Dada, with positive declarations and scripture themes for children.\n\nAvailable in two sizes:\n- Small\n- Big (16 cm x 11.5 cm x 3 cm)",
            ],
            'PD-COL-SET' => [
                'Both colouring books by Pelumi Dada together at a special price: the Light Series Colouring Book and the Psalm 23 Colouring Book.',
                "Both colouring books by Pelumi Dada together at a special price:\n- Light Series Colouring Book\n- Psalm 23 Colouring Book",
            ],
            'PD-STORY-KIKI' => [
                'Join Kiki and her brother Labi as they discover the joy of saying thank you. A story book by Pelumi Dada, with about 10 fun activities on gratitude at the back of the book.',
                "Join Kiki and Labi as they discover the joy of saying thank you.\n\nA story book by Pelumi Dada, with about 10 fun activities on gratitude at the back of the book.",
            ],
        ];
    }
};
