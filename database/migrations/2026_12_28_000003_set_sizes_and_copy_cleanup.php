<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. products.set_size: how many physical items one unit of a product contains
 *    (a 3-puzzle set is 3 items), so bundles show their true item count.
 * 2. Removes the placeholder reviews and copy that was not PD's own content.
 *    Text is only replaced where it still matches the old placeholder, so any
 *    edit made in the admin panel is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'set_size')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedSmallInteger('set_size')->default(1)->after('stock_quantity');
            });
        }

        foreach (['PD-PUZ-SET-6' => 3, 'PD-PUZ-SET-12' => 2, 'PD-PUZ-SET-MIX' => 3, 'PD-COL-SET' => 2] as $sku => $size) {
            DB::table('products')->where('sku', $sku)->update(['set_size' => $size]);
        }

        // Placeholder reviews (real ones will be added later)
        DB::table('reviews')->delete();

        $categories = [
            'jigsaw-puzzles' => ['Vibrant, brain-boosting jigsaw puzzles with Easy (6 pieces) and Intermediate (12 pieces) levels designed for young thinkers.', 'Scripture jigsaw puzzles by PD: 6-piece puzzles for ages 3-6 and 12-piece puzzles for children over 6, sold in sets.'],
            'colouring-books' => ['Creative and interactive colouring books designed to unleash imagination, fine motor skills, and artistic expression.', 'The Light Series and Psalm 23 colouring books by PD, sold singly or as a set of 2.'],
            'flashcards' => ['Engaging educational flashcards available in Pocket Size (portable) and Big Size (classroom/home play) for early mastery.', 'Affirmations! cards by PD in a Small size and a Big size.'],
            'storybooks' => ['Captivating, inspiring, and fun illustrated storybooks written by WrittenbyPD for young curious minds.', 'Story books by PD, including Kiki & Labi Learn to Say Thank You!'],
            'childrens-audios' => ['Bedtime story audiobooks and audio series narrated by WrittenbyPD, streaming directly on Spotify.', 'Roars, Scribbles, Bows & Laces: affirmation audios for children by PD, on Spotify.'],
        ];
        foreach ($categories as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('description', $old)->update(['description' => $new]);
        }

        $products = [
            'PD-FC-001' => ['Inspiring biblical affirmation flashcards by Pelumi Dada. Colourful, durable cards with positive declarations and scripture themes to build confidence in young minds. Available in a Small size and a Big size (16 cm x 11.5 cm x 3 cm).', 'Biblical affirmation flashcards by Pelumi Dada, with positive declarations and scripture themes for children. Available in a Small size and a Big size (16 cm x 11.5 cm x 3 cm).'],
            'PD-COL-001' => ['Engaging and inspirational colouring book from the Light Series by Pelumi Dada. Filled with cheerful illustrations celebrating faith, friendship, and childhood creativity on high-grade paper.', 'A colouring book from the Light Series by Pelumi Dada.'],
            'PD-COL-002' => ['Delightful faith-filled colouring book by Pelumi Dada. Walks children through the comforting promises of Psalm 23 with playful, beautifully illustrated scenes to colour.', 'A Psalm 23 colouring book by Pelumi Dada, with scenes from Psalm 23 to colour.'],
            'PD-PUZ-SET-6' => ['All three 6-piece scripture puzzles: Give Thanks (Psalm 107:1), Rejoice Always (Philippians 4:4) and Enduring Love (1 Chronicles 16:34). Thick, durable, child-safe pieces. Best for preschoolers aged 3 to 6. Not suitable for children under 3 (small pieces).', 'All three 6-piece scripture puzzles: Give Thanks (Psalm 107:1), Rejoice Always (Philippians 4:4) and Enduring Love (1 Chronicles 16:34). Best for preschoolers aged 3 to 6. Not suitable for children under 3 (small pieces).'],
            'PD-PUZ-SET-12' => ['Both 12-piece scripture puzzles: Pray Continually (1 Thessalonians 5:16-18) and Strength & Shield (Psalms 28:7). Thick, durable, child-safe pieces. Best for children over 6. Not suitable for children under 3 (small pieces).', 'Both 12-piece scripture puzzles: Pray Continually (1 Thessalonians 5:16-18) and Strength & Shield (Psalms 28:7). Best for children over 6. Not suitable for children under 3 (small pieces).'],
            'PD-STORY-KIKI' => ['Join Kiki and her brother Labi as they discover the joy of saying thank you. A heartwarming story book by Pelumi Dada, with about 10 fun activities on gratitude at the back of the book.', 'Join Kiki and her brother Labi as they discover the joy of saying thank you. A story book by Pelumi Dada, with about 10 fun activities on gratitude at the back of the book.'],
        ];
        foreach ($products as $sku => [$old, $new]) {
            DB::table('products')->where('sku', $sku)->where('description', $old)->update(['description' => $new]);
        }

        // Variant blurbs that were not from the product ("perfect for travel", "group learning")
        foreach (['PD-FC-001-PKT', 'PD-FC-001-BIG'] as $sku) {
            $variant = DB::table('product_variants')->where('sku', $sku)->first();
            if (! $variant) {
                continue;
            }
            $attrs = json_decode($variant->attributes ?? '[]', true) ?: [];
            if (in_array($attrs['description'] ?? null, ['Compact cards, perfect for travel and little hands.', 'Large cards for home and group learning.'], true)) {
                unset($attrs['description']);
                DB::table('product_variants')->where('id', $variant->id)->update(['attributes' => json_encode($attrs)]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'set_size')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('set_size');
            });
        }
    }
};
