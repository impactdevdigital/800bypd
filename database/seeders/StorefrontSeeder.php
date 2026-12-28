<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Bundle;
use App\Models\BundleItem;
use App\Models\Setting;
use App\Models\Coupon;
use App\Models\Review;

class StorefrontSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Super Admin Account Seeding
        // Only set the password when the admin account is first created, so a
        // redeploy never resets a password that was changed on the live site.
        $admin = User::firstOrNew(['email' => 'admin@800bypd.com']);
        if (! $admin->exists) {
            $admin->password = Hash::make('AdminPassword2026!');
        }
        $admin->fill(['name' => $admin->name ?: 'Main Admin', 'role' => 'admin', 'phone' => $admin->phone ?: '08164254442'])->save();

        // The catalogue below is starter data for a brand-new shop only. Once products
        // exist, they are managed from the admin panel and this seeder must never
        // overwrite them (it used to reset prices and products on every restart).
        if (Product::query()->exists()) {
            $this->command?->info('Products already exist: skipping catalogue seeding.');
            return;
        }

        // 1. Checkout Settings: Minimum Order Quantity (Default: 3 items)
        Setting::set('checkout_min_order_quantity', 3, 'checkout', 'integer');

        // 2. The Four Main Product Categories
        $puzzles = Category::updateOrCreate(
            ['slug' => 'jigsaw-puzzles'],
            [
                'name' => 'Jigsaw Puzzles',
                'description' => 'Vibrant, brain-boosting jigsaw puzzles with Easy (6 pieces) and Intermediate (12 pieces) levels designed for young thinkers.'
            ]
        );

        $colouring = Category::updateOrCreate(
            ['slug' => 'colouring-books'],
            [
                'name' => 'Colouring Books',
                'description' => 'Creative and interactive colouring books designed to unleash imagination, fine motor skills, and artistic expression.'
            ]
        );

        $flashcards = Category::updateOrCreate(
            ['slug' => 'flashcards'],
            [
                'name' => 'Flashcards',
                'description' => 'Engaging educational flashcards available in Pocket Size (portable) and Big Size (classroom/home play) for early mastery.'
            ]
        );

        $storyBooks = Category::updateOrCreate(
            ['slug' => 'storybooks'],
            [
                'name' => 'Storybooks',
                'description' => 'Captivating, inspiring, and fun illustrated storybooks written by WrittenbyPD for young curious minds.'
            ]
        );

        // Keep audio category for audio companion listeners
        $audios = Category::updateOrCreate(
            ['slug' => 'childrens-audios'],
            [
                'name' => 'Audios',
                'description' => 'Bedtime story audiobooks and audio series narrated by WrittenbyPD, streaming directly on Spotify.'
            ]
        );

        // Helper function to sync product images (only seeds if product has no images yet to protect user uploads)
        $syncImages = function (Product $product, array $imagePaths) {
            if ($product->images()->exists()) {
                return;
            }
            foreach ($imagePaths as $index => $path) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $path,
                    'is_primary' => ($index === 0),
                    'sort_order' => $index,
                ]);
            }
        };

        // 3. Products: AFFIRMATION CARDS (Flashcards category)
        $fc1 = Product::updateOrCreate(
            ['sku' => 'PD-FC-001'],
            [
                'category_id' => $flashcards->id,
                'name' => 'Affirmations! Flashcards',
                'slug' => 'affirmations-flashcards',
                'price' => 4000.00,
                'stock_quantity' => 100,
                'description' => 'Inspiring biblical affirmation flashcards by Pelumi Dada. Colourful, durable cards with positive declarations and scripture themes to build confidence in young minds. Available in a Small size and a Big size (16 cm x 11.5 cm x 3 cm).',
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($fc1, ['products/affirmations_flashcards_cover.jpg']);

        $fc1_v1 = ProductVariant::updateOrCreate(
            ['sku' => 'PD-FC-001-PKT'],
            [
                'product_id' => $fc1->id,
                'name' => 'Small Size',
                'price' => 4000.00,
                'stock' => 50,
                'attributes' => ['size' => 'Small Size', 'description' => 'Compact cards, perfect for travel and little hands.'],
            ]
        );

        $fc1_v2 = ProductVariant::updateOrCreate(
            ['sku' => 'PD-FC-001-BIG'],
            [
                'product_id' => $fc1->id,
                'name' => 'Big Size (16 x 11.5 x 3 cm)',
                'price' => 5500.00,
                'stock' => 50,
                'attributes' => ['size' => 'Big Size', 'dimensions' => '16 cm x 11.5 cm x 3 cm', 'description' => 'Large cards for home and group learning.'],
            ]
        );

        // Flashcards 2: Everyday Words & Numbers Flashcards (unchanged)
        $fc2 = Product::updateOrCreate(
            ['sku' => 'PD-FC-002'],
            [
                'category_id' => $flashcards->id,
                'name' => 'Everyday Words & Numbers Flashcards',
                'slug' => 'everyday-words-and-numbers-flashcards',
                'price' => 3500.00,
                'stock_quantity' => 80,
                'description' => 'Educational flashcards covering everyday vocabulary, numbers, and basic phonics. Available in convenient Pocket Size for on-the-go learning and Big Size for tabletop interactive play.',
                'is_featured' => false,
                'is_active' => true,
            ]
        );
        $syncImages($fc2, ['products/everyday_words_flashcards.svg']);

        ProductVariant::updateOrCreate(
            ['sku' => 'PD-FC-002-PKT'],
            ['product_id' => $fc2->id, 'name' => 'Pocket Size', 'price' => 3500.00, 'stock' => 40, 'attributes' => ['size' => 'Pocket Size']]
        );
        ProductVariant::updateOrCreate(
            ['sku' => 'PD-FC-002-BIG'],
            ['product_id' => $fc2->id, 'name' => 'Big Size', 'price' => 5500.00, 'stock' => 40, 'attributes' => ['size' => 'Big Size']]
        );

        // 4. Products: COLOURING BOOKS (3K each, 5.5K for the set of both)
        $col1 = Product::updateOrCreate(
            ['sku' => 'PD-COL-001'],
            [
                'category_id' => $colouring->id,
                'name' => 'Light Series Colouring Book',
                'slug' => 'light-series-colouring-book',
                'price' => 3000.00,
                'stock_quantity' => 60,
                'description' => 'Engaging and inspirational colouring book from the Light Series by Pelumi Dada. Filled with cheerful illustrations celebrating faith, friendship, and childhood creativity on high-grade paper.',
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($col1, ['products/light_series_colouring_book_cover.jpg']);

        $col2 = Product::updateOrCreate(
            ['sku' => 'PD-COL-002'],
            [
                'category_id' => $colouring->id,
                'name' => 'Psalm 23 Colouring Book',
                'slug' => 'psalm-23-colouring-book',
                'price' => 3000.00,
                'stock_quantity' => 60,
                'description' => 'Delightful faith-filled colouring book by Pelumi Dada. Walks children through the comforting promises of Psalm 23 with playful, beautifully illustrated scenes to colour.',
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($col2, ['products/psalm_23_colouring_book_cover.jpg']);

        $colSet = Product::updateOrCreate(
            ['sku' => 'PD-COL-SET'],
            [
                'category_id' => $colouring->id,
                'name' => 'Colouring Book Set (2 Books)',
                'slug' => 'colouring-book-set',
                'price' => 5500.00,
                'stock_quantity' => 60,
                'description' => 'Both colouring books by Pelumi Dada together at a special price: the Light Series Colouring Book and the Psalm 23 Colouring Book.',
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($colSet, [
            'products/light_series_colouring_book_cover.jpg',
            'products/psalm_23_colouring_book_cover.jpg',
        ]);

        // 5. Products: JIGSAW PUZZLES
        // There are three 6-piece designs and two 12-piece designs. Puzzles are sold as sets.
        // The single-design products below are kept (hidden) so old orders and links still resolve.
        $singlePuzzles = [
            ['PD-PUZ-001', 6], ['PD-PUZ-002', 6], ['PD-PUZ-003', 6],
            ['PD-PUZ-004', 12], ['PD-PUZ-005', 12],
        ];
        foreach ($singlePuzzles as [$sku, $pieces]) {
            $single = Product::where('sku', $sku)->first();
            if (! $single) {
                continue;
            }
            $single->update(['is_active' => false]);
            // Drop the variant that does not exist for this design
            $wrongSuffix = $pieces === 6 ? '-I12' : '-E6';
            ProductVariant::where('sku', $sku . $wrongSuffix)->delete();
        }

        $puzSet6 = Product::updateOrCreate(
            ['sku' => 'PD-PUZ-SET-6'],
            [
                'category_id' => $puzzles->id,
                'name' => '6-Piece Jigsaw Puzzle Set (3 Puzzles)',
                'slug' => '6-piece-jigsaw-puzzle-set',
                'price' => 25000.00,
                'stock_quantity' => 40,
                'description' => "All three 6-piece scripture puzzles: Give Thanks (Psalm 107:1), Rejoice Always (Philippians 4:4) and Enduring Love (1 Chronicles 16:34). Thick, durable, child-safe pieces. Best for preschoolers aged 3 to 6. Not suitable for children under 3 (small pieces).",
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($puzSet6, [
            'products/easy_puzzle_2_cut.jpg',
            'products/easy_puzzle_1_cover.jpg',
            'products/easy_puzzle_2_cover.jpg',
            'products/easy_puzzle_3_cover.jpg',
        ]);

        $puzSet12 = Product::updateOrCreate(
            ['sku' => 'PD-PUZ-SET-12'],
            [
                'category_id' => $puzzles->id,
                'name' => '12-Piece Jigsaw Puzzle Set (2 Puzzles)',
                'slug' => '12-piece-jigsaw-puzzle-set',
                'price' => 25000.00,
                'stock_quantity' => 40,
                'description' => "Both 12-piece scripture puzzles: Pray Continually (1 Thessalonians 5:16-18) and Strength & Shield (Psalms 28:7). Thick, durable, child-safe pieces. Best for children over 6. Not suitable for children under 3 (small pieces).",
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($puzSet12, [
            'products/intermediate_puzzle_1_cut.jpg',
            'products/intermediate_puzzle_1_cover.jpg',
            'products/intermediate_puzzle_2_cover.jpg',
        ]);

        $puzSetMixed = Product::updateOrCreate(
            ['sku' => 'PD-PUZ-SET-MIX'],
            [
                'category_id' => $puzzles->id,
                'name' => 'Mixed Jigsaw Puzzle Set (Two 6-Piece + One 12-Piece)',
                'slug' => 'mixed-jigsaw-puzzle-set',
                'price' => 28000.00,
                'stock_quantity' => 40,
                'description' => "A mix of levels: two 6-piece puzzles and one 12-piece puzzle from our scripture puzzle range. Tell us your preferred designs in the order notes at checkout. Not suitable for children under 3 (small pieces).",
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($puzSetMixed, [
            'products/easy_puzzle_1_cut.jpg',
            'products/easy_puzzle_3_cover.jpg',
            'products/intermediate_puzzle_2_cover.jpg',
        ]);

        // 6. Products: STORYBOOKS
        $kiki = Product::updateOrCreate(
            ['sku' => 'PD-STORY-KIKI'],
            [
                'category_id' => $storyBooks->id,
                'name' => 'Kiki & Labi Learn to Say Thank You!',
                'slug' => 'kiki-and-labi-learn-to-say-thank-you',
                'price' => 6500.00,
                'stock_quantity' => 50,
                'description' => 'Join Kiki and her brother Labi as they discover the joy of saying thank you. A heartwarming story book by Pelumi Dada, with about 10 fun activities on gratitude at the back of the book.',
                'is_featured' => true,
                'is_active' => true,
            ]
        );
        $syncImages($kiki, ['products/kiki_labi_thank_you_cover.jpg']);

        // Removed products (order history keeps their names; order_items.product_id is nulled on delete)
        Product::whereIn('sku', ['PD-STORY-001', 'PD-STORY-002', 'PD-STORY-003'])->get()->each->delete();
        Product::where('slug', 'magical-space-galaxy-60-piece-floor-puzzle')->delete();

        // 7. PRODUCT BUNDLES
        Bundle::whereIn('slug', ['starter-learning-box-5-items', 'ultimate-explorer-box-10-items'])->get()->each->delete();

        $makeBundle = function (string $slug, array $attrs, array $items) {
            $bundle = Bundle::updateOrCreate(['slug' => $slug], $attrs + ['is_active' => true]);
            $bundle->items()->delete();
            foreach ($items as $item) {
                BundleItem::create([
                    'bundle_id' => $bundle->id,
                    'product_id' => $item[0]->id,
                    'product_variant_id' => isset($item[1]) && $item[1] ? $item[1]->id : null,
                    'quantity' => $item[2] ?? 1,
                ]);
            }
            return $bundle;
        };

        // The 800 Bundle: 5 puzzles (48K) + colouring books (5.5K) + large affirmation cards (5.5K) + Kiki & Labi (6K) = 65K
        $makeBundle('the-800-bundle', [
            'name' => 'The 800 Bundle',
            'badge' => 'Our Complete Set',
            'price' => 65000.00,
            'original_price' => 67500.00,
            'image' => 'products/bundle_starter_box.svg',
            'description' => 'Everything in one box: all 5 jigsaw puzzles (three 6-piece and two 12-piece), both colouring books, the large Affirmation Cards and the Kiki & Labi Learn to Say Thank You! story book.',
            'sort_order' => 1,
        ], [
            [$puzSet6], [$puzSet12], [$colSet], [$fc1, $fc1_v2], [$kiki],
        ]);

        // The Adventure Bundle: puzzles (24K) + colouring books (5.5K) + affirmation cards (small 4K or large 5.5K)
        $adventure = [
            ['the-adventure-bundle-6pc-small', '6-Piece Puzzles + Small Cards', 'three 6-piece puzzles', $puzSet6, $fc1_v1, 'Small', 33500.00, 34500.00, 2],
            ['the-adventure-bundle-6pc-large', '6-Piece Puzzles + Large Cards', 'three 6-piece puzzles', $puzSet6, $fc1_v2, 'Large', 35000.00, 36000.00, 3],
            ['the-adventure-bundle-12pc-small', '12-Piece Puzzles + Small Cards', 'two 12-piece puzzles', $puzSet12, $fc1_v1, 'Small', 33500.00, 34500.00, 4],
            ['the-adventure-bundle-12pc-large', '12-Piece Puzzles + Large Cards', 'two 12-piece puzzles', $puzSet12, $fc1_v2, 'Large', 35000.00, 36000.00, 5],
        ];
        foreach ($adventure as [$slug, $label, $puzzleText, $puzzleSet, $cardVariant, $cardSize, $price, $original, $sort]) {
            $makeBundle($slug, [
                'name' => 'The Adventure Bundle',
                'badge' => $label,
                'price' => $price,
                'original_price' => $original,
                'image' => 'products/bundle_starter_box.svg',
                'description' => "The Adventure Bundle with {$puzzleText}, both colouring books and the {$cardSize} Affirmation Cards.",
                'sort_order' => $sort,
            ], [
                [$puzzleSet], [$colSet], [$fc1, $cardVariant],
            ]);
        }

        // 8. Seed Customer Reviews with Ratings & Comments
        Review::updateOrCreate(
            ['product_id' => $fc1->id, 'customer_name' => 'Mrs. Adebayo (Lekki)'],
            [
                'rating' => 5,
                'comment' => 'The Affirmations flashcards are exceptional! My 5-year-old recites them every morning before school. Truly uplifting and beautifully illustrated.',
                'is_approved' => true,
            ]
        );

        Review::updateOrCreate(
            ['product_id' => $puzSet6->id, 'customer_name' => 'Pastor Chidi O. (Abuja)'],
            [
                'rating' => 5,
                'comment' => 'High quality puzzle pieces that do not tear or bend easily. The Psalm 107:1 scripture makes puzzle time meaningful for our children!',
                'is_approved' => true,
            ]
        );

        Review::updateOrCreate(
            ['product_id' => $puzSet6->id, 'customer_name' => 'Dr. Ngozi E. (Ikeja)'],
            [
                'rating' => 5,
                'comment' => 'My daughter was thrilled with the ballerina puzzle! The colors are so bright and joyous. Will definitely be getting the full set.',
                'is_approved' => true,
            ]
        );

        Review::updateOrCreate(
            ['product_id' => $col2->id, 'customer_name' => 'Mrs. Folake K. (Victoria Island)'],
            [
                'rating' => 5,
                'comment' => 'The Psalm 23 colouring book has become our family favourite! Thick, durable pages that hold up wonderfully with markers, and lovely illustrations.',
                'is_approved' => true,
            ]
        );

        // 9. Seed Coupons
        Coupon::updateOrCreate(
            ['code' => '800BYPD10'],
            [
                'type' => 'percent',
                'value' => 10.00,
                'min_spend' => 10000.00,
            ]
        );
    }
}
