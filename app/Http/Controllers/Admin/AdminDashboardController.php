<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CartSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PageView;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin dashboard: sales (paid, real orders only), visitors, the shopping
 * funnel, abandoned carts and checkouts, and the latest orders.
 */
class AdminDashboardController extends Controller
{
    /** Shop time zone used for "today", day boundaries and chart labels. */
    protected const TZ = 'Africa/Lagos';
    protected const TZ_OFFSET_HOURS = 1; // Lagos is UTC+1 all year (no daylight saving)

    /** A cart or unpaid checkout is "abandoned" after this many minutes without activity. */
    protected const ABANDON_AFTER_MINUTES = 60;

    protected const RANGES = [
        '7' => 'Last 7 days',
        '30' => 'Last 30 days',
        '90' => 'Last 90 days',
        '365' => 'Last 12 months',
    ];

    public function index(Request $request)
    {
        $range = array_key_exists((string) $request->input('range'), self::RANGES) ? (string) $request->input('range') : '30';
        $days = (int) $range;

        $nowLocal = Carbon::now(self::TZ);
        $start = $nowLocal->copy()->subDays($days - 1)->startOfDay()->utc();
        $end = Carbon::now()->utc();
        $prevStart = $start->copy()->subDays($days);
        $abandonCutoff = Carbon::now()->subMinutes(self::ABANDON_AFTER_MINUTES);

        $realOrders = fn () => Order::query()->where('is_test', false);
        $paidOrders = fn () => $realOrders()->where('payment_status', 'paid');

        // ---------- Sales (paid, real orders only) ----------
        $revenue = (float) $paidOrders()->whereBetween('created_at', [$start, $end])->sum('total_amount');
        $paidCount = $paidOrders()->whereBetween('created_at', [$start, $end])->count();
        $prevRevenue = (float) $paidOrders()->whereBetween('created_at', [$prevStart, $start])->sum('total_amount');
        $prevPaidCount = $paidOrders()->whereBetween('created_at', [$prevStart, $start])->count();
        $customers = $paidOrders()->whereBetween('created_at', [$start, $end])->distinct()->count('customer_email');
        $avgOrder = $paidCount > 0 ? $revenue / $paidCount : 0;

        $sales = [
            'revenue' => $revenue,
            'revenue_change' => $this->percentChange($revenue, $prevRevenue),
            'paid_orders' => $paidCount,
            'orders_change' => $this->percentChange($paidCount, $prevPaidCount),
            'avg_order' => $avgOrder,
            'customers' => $customers,
            'all_time_revenue' => (float) $paidOrders()->sum('total_amount'),
            'all_time_orders' => $paidOrders()->count(),
        ];

        $pendingVerifications = $realOrders()->where('payment_status', 'pending_verification')->count();
        $pendingVerificationValue = (float) $realOrders()->where('payment_status', 'pending_verification')->sum('total_amount');
        $testOrderCount = Order::where('is_test', true)->count();
        $activeProducts = Product::where('is_active', true)->inActiveCategory()->count();

        // ---------- Traffic ----------
        $views = PageView::query()->whereBetween('created_at', [$start, $end]);
        $pageViews = (clone $views)->count();
        $visitors = (clone $views)->distinct()->count('visitor_hash');
        $sessions = (clone $views)->distinct()->count('session_hash');
        $prevVisitors = PageView::whereBetween('created_at', [$prevStart, $start])->distinct()->count('visitor_hash');
        $trackingSince = PageView::min('created_at');

        $traffic = [
            'page_views' => $pageViews,
            'visitors' => $visitors,
            'visitors_change' => $this->percentChange($visitors, $prevVisitors),
            'sessions' => $sessions,
            'pages_per_session' => $sessions > 0 ? round($pageViews / $sessions, 1) : 0,
            'conversion_rate' => $sessions > 0 ? round($paidCount / $sessions * 100, 1) : null,
            'tracking_since' => $trackingSince ? Carbon::parse($trackingSince)->timezone(self::TZ) : null,
        ];

        $topPages = (clone $views)
            ->select('path', DB::raw('COUNT(*) as views'), DB::raw('COUNT(DISTINCT visitor_hash) as visitors'))
            ->groupBy('path')->orderByDesc('views')->limit(10)->get()
            ->map(fn ($r) => ['path' => $r->path, 'label' => $this->pageLabel($r->path), 'views' => (int) $r->views, 'visitors' => (int) $r->visitors]);

        // Most viewed products, with how many were sold (paid) in the same period.
        $productViewRows = (clone $views)->whereNotNull('product_id')
            ->select('product_id', DB::raw('COUNT(*) as views'), DB::raw('COUNT(DISTINCT visitor_hash) as visitors'))
            ->groupBy('product_id')->orderByDesc('views')->limit(10)->get();
        $productNames = Product::whereIn('id', $productViewRows->pluck('product_id'))->pluck('name', 'id');
        $unitsByProduct = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.is_test', false)->where('orders.payment_status', 'paid')
            ->whereBetween('orders.created_at', [$start, $end])
            ->whereIn('order_items.product_id', $productViewRows->pluck('product_id'))
            ->groupBy('order_items.product_id')
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as units'))
            ->pluck('units', 'product_id');
        $topProductsViewed = $productViewRows->map(fn ($r) => [
            'name' => $productNames[$r->product_id] ?? 'Removed product',
            'views' => (int) $r->views,
            'visitors' => (int) $r->visitors,
            'sold' => (int) ($unitsByProduct[$r->product_id] ?? 0),
        ]);

        $sources = (clone $views)
            ->select(DB::raw("COALESCE(source, 'direct') as src"), DB::raw('COUNT(DISTINCT visitor_hash) as visitors'))
            ->groupBy('src')->orderByDesc('visitors')->limit(8)->get()
            ->map(fn ($r) => ['source' => $this->sourceLabel($r->src), 'visitors' => (int) $r->visitors]);

        $devices = (clone $views)
            ->select('device', DB::raw('COUNT(DISTINCT visitor_hash) as visitors'))
            ->groupBy('device')->orderByDesc('visitors')->get()
            ->map(fn ($r) => ['device' => ucfirst($r->device), 'visitors' => (int) $r->visitors]);

        // ---------- Shopping funnel (by browsing session) ----------
        $sessionsWith = fn (array $routes) => (clone $views)->whereIn('route_name', $routes)->distinct()->count('session_hash');
        $cartsStarted = CartSession::whereBetween('created_at', [$start, $end])->count();
        $ordersPlaced = $realOrders()->whereBetween('created_at', [$start, $end])->count();
        $funnel = [
            ['label' => 'Visited the shop', 'count' => $sessions],
            ['label' => 'Viewed a product or bundle', 'count' => $sessionsWith(['catalog.show', 'bundles.index'])],
            ['label' => 'Added to cart', 'count' => $cartsStarted],
            ['label' => 'Reached checkout', 'count' => $sessionsWith(['checkout.show'])],
            ['label' => 'Placed an order', 'count' => $ordersPlaced],
            ['label' => 'Paid', 'count' => $paidCount],
        ];

        // ---------- Abandoned carts & checkouts ----------
        $abandonedQuery = CartSession::query()->whereNull('order_id')->where('item_count', '>', 0)
            ->where('last_activity_at', '<', $abandonCutoff)
            ->whereBetween('last_activity_at', [$start, $end]);
        $abandonedCarts = [
            'count' => (clone $abandonedQuery)->count(),
            'value' => (float) (clone $abandonedQuery)->sum('subtotal'),
            'list' => (clone $abandonedQuery)->with('user:id,name,email')->latest('last_activity_at')->limit(10)->get(),
            'active_now' => CartSession::whereNull('order_id')->where('item_count', '>', 0)->where('last_activity_at', '>=', $abandonCutoff)->count(),
        ];

        $abandonedCheckoutQuery = $realOrders()->whereIn('payment_status', ['unpaid', 'failed'])
            ->where('created_at', '<', $abandonCutoff)
            ->whereBetween('created_at', [$start, $end]);
        $abandonedCheckouts = [
            'count' => (clone $abandonedCheckoutQuery)->count(),
            'value' => (float) (clone $abandonedCheckoutQuery)->sum('total_amount'),
            'list' => (clone $abandonedCheckoutQuery)->latest()->limit(10)->get(),
        ];
        $cartAbandonmentRate = $cartsStarted > 0 ? (int) round(min($abandonedCarts['count'], $cartsStarted) / $cartsStarted * 100) : null;

        // ---------- Charts over time ----------
        $series = $this->timeSeries($start, $days);

        // ---------- What sells (paid, real orders) ----------
        $soldItems = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.is_test', false)->where('orders.payment_status', 'paid')
            ->whereBetween('orders.created_at', [$start, $end]);
        $topProducts = (clone $soldItems)->whereNotNull('order_items.product_id')
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as units'), DB::raw('SUM(order_items.quantity * order_items.price) as sales'))
            ->groupBy('order_items.product_name')->orderByDesc('units')->limit(8)->get();
        $topBundles = (clone $soldItems)->whereNotNull('order_items.bundle_id')
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as units'), DB::raw('SUM(order_items.quantity * order_items.price) as sales'))
            ->groupBy('order_items.product_name')->orderByDesc('units')->limit(6)->get();
        $boxAddOns = (int) (clone $soldItems)->where('order_items.product_name', 'Box')->whereNull('order_items.product_id')->whereNull('order_items.bundle_id')->sum('order_items.quantity');
        $salesByState = $paidOrders()->whereBetween('created_at', [$start, $end])
            ->select('state', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total_amount) as sales'))
            ->groupBy('state')->orderByDesc('sales')->limit(8)->get();
        $paymentMethods = $paidOrders()->whereBetween('created_at', [$start, $end])
            ->select('payment_method', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total_amount) as sales'))
            ->groupBy('payment_method')->orderByDesc('sales')->get();

        // ---------- Latest orders (all, with search) ----------
        $query = Order::query()->latest();
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('payment_status', 'like', "%{$search}%");
            });
        }
        $latestOrders = $query->paginate(10)->withQueryString();

        return view('admin.dashboard', [
            'range' => $range,
            'ranges' => self::RANGES,
            'rangeLabel' => self::RANGES[$range],
            'sales' => $sales,
            'pendingVerifications' => $pendingVerifications,
            'pendingVerificationValue' => $pendingVerificationValue,
            'testOrderCount' => $testOrderCount,
            'activeProducts' => $activeProducts,
            'traffic' => $traffic,
            'topPages' => $topPages,
            'topProductsViewed' => $topProductsViewed,
            'sources' => $sources,
            'devices' => $devices,
            'funnel' => $funnel,
            'abandonedCarts' => $abandonedCarts,
            'abandonedCheckouts' => $abandonedCheckouts,
            'cartAbandonmentRate' => $cartAbandonmentRate,
            'series' => $series,
            'topProducts' => $topProducts,
            'topBundles' => $topBundles,
            'boxAddOns' => $boxAddOns,
            'salesByState' => $salesByState,
            'paymentMethods' => $paymentMethods,
            'latestOrders' => $latestOrders,
            'tz' => self::TZ,
        ]);
    }

    /**
     * Revenue, paid orders and visitors per day (or per month for the 12-month view),
     * with every bucket present so the charts have no gaps.
     */
    protected function timeSeries(Carbon $start, int $days): array
    {
        $monthly = $days > 90;
        $local = 'DATE_ADD(created_at, INTERVAL ' . self::TZ_OFFSET_HOURS . ' HOUR)';
        $bucketSql = $monthly ? "DATE_FORMAT({$local}, '%Y-%m')" : "DATE({$local})";

        $revenue = Order::where('is_test', false)->where('payment_status', 'paid')->where('created_at', '>=', $start)
            ->select(DB::raw("{$bucketSql} as bucket"), DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as orders'))
            ->groupBy('bucket')->get()->keyBy('bucket');
        $visitors = PageView::where('created_at', '>=', $start)
            ->select(DB::raw("{$bucketSql} as bucket"), DB::raw('COUNT(DISTINCT visitor_hash) as visitors'), DB::raw('COUNT(*) as views'))
            ->groupBy('bucket')->get()->keyBy('bucket');

        $labels = $rev = $orders = $vis = $pv = [];
        $cursor = $start->copy()->timezone(self::TZ);
        $now = Carbon::now(self::TZ);
        if ($monthly) {
            $cursor = $now->copy()->subMonths(11)->startOfMonth();
        }

        while ($cursor->lte($now)) {
            $key = $monthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $labels[] = $monthly ? $cursor->format('M Y') : $cursor->format('j M');
            $rev[] = (float) ($revenue[$key]->total ?? 0);
            $orders[] = (int) ($revenue[$key]->orders ?? 0);
            $vis[] = (int) ($visitors[$key]->visitors ?? 0);
            $pv[] = (int) ($visitors[$key]->views ?? 0);
            $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return ['labels' => $labels, 'revenue' => $rev, 'orders' => $orders, 'visitors' => $vis, 'views' => $pv, 'monthly' => $monthly];
    }

    protected function percentChange(float $current, float $previous): ?int
    {
        if ($previous <= 0) {
            return null;
        }

        return (int) round(($current - $previous) / $previous * 100);
    }

    protected function pageLabel(string $path): string
    {
        static $names = null;
        if ($names === null) {
            $names = Product::pluck('name', 'slug');
        }

        if ($path === '/') {
            return 'Home page';
        }
        if (str_starts_with($path, '/product/')) {
            return $names[substr($path, 9)] ?? ucwords(str_replace('-', ' ', substr($path, 9)));
        }
        if (str_starts_with($path, '/catalog?category=')) {
            return 'Shop: ' . ucwords(str_replace('-', ' ', substr($path, 18)));
        }

        return match (true) {
            $path === '/catalog' => 'Shop (all products)',
            $path === '/bundles' => 'Bundles',
            $path === '/audios' => 'Affirmation audios',
            $path === '/cart' => 'Cart',
            $path === '/checkout' => 'Checkout',
            str_starts_with($path, '/orders/') => 'Order confirmation',
            $path === '/login' => 'Log in',
            $path === '/register' => 'Create account',
            default => $path,
        };
    }

    protected function sourceLabel(string $source): string
    {
        return match (true) {
            $source === 'direct' => 'Direct / WhatsApp / apps',
            str_contains($source, 'google') => 'Google',
            str_contains($source, 'instagram') => 'Instagram',
            str_contains($source, 'facebook') || $source === 'fb' => 'Facebook',
            str_contains($source, 'whatsapp') || $source === 'wa.me' => 'WhatsApp',
            str_contains($source, 't.co') || str_contains($source, 'twitter') || $source === 'x.com' => 'X (Twitter)',
            str_contains($source, 'tiktok') => 'TikTok',
            str_contains($source, 'bing') => 'Bing',
            str_contains($source, 'spotify') => 'Spotify',
            default => $source,
        };
    }
}
