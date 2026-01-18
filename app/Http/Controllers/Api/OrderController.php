<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\Admin;
use App\Models\OrderLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // تحقق من صحة البيانات
        $validator = Validator::make($request->all(), [
            'order_number' => 'nullable|string|max:50',
            'status' => 'nullable|in:new,processing,cancelled,completed',
            'user_id' => 'nullable|exists:users,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'updated_from' => 'nullable|date',
            'updated_to' => 'nullable|date|after_or_equal:updated_from',
            'sort_by' => 'nullable|in:id,order_number,status,created_at,updated_at',
            'sort_order' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $validator->errors(),
                'locale' => app()->getLocale()
            ], 422);
        }

        $query = Order::with(['user:id,name,email,phone']);

        // ============ تطبيق الفلاتر ============
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('updated_from')) {
            $query->whereDate('updated_at', '>=', $request->updated_from);
        }

        if ($request->filled('updated_to')) {
            $query->whereDate('updated_at', '<=', $request->updated_to);
        }

        // ============ الترتيب ============
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // ============ Pagination ============
        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        // ============ تنسيق البيانات للعرض ============
        $formattedOrders = $orders->map(function ($order) {
            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_name' => $this->translateStatus($order->status),
                'user' => $order->user ? [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->user->phone,
                ] : null,

                'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                'created_at_formatted' => $order->created_at->format('d/m/Y h:i A'),
                'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                'updated_at_formatted' => $order->updated_at->format('d/m/Y h:i A'),
                'time_ago' => $order->created_at->diffForHumans(),
            ];
        });

        // ============ الإحصائيات ============
        $stats = $this->getOrderStatistics($request);

        // ============ الفلاتر المطبقة ============
        $appliedFilters = $request->only([
            'order_number', 'status', 'user_id',
            'from_date', 'to_date', 'updated_from', 'updated_to'
        ]);

        return response()->json([
            'success' => true,
            'message' => __('api.orders.retrieved'),
            'data' => $formattedOrders,
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
            ],
            'filters' => [
                'applied' => array_filter($appliedFilters),
                'available' => [
                    'statuses' => [
                        ['value' => 'new', 'label' => 'جديد'],
                        ['value' => 'processing', 'label' => 'قيد المعالجة'],
                        ['value' => 'completed', 'label' => 'مكتمل'],
                        ['value' => 'cancelled', 'label' => 'ملغي'],
                    ],
                    'sort_options' => [
                        ['value' => 'created_at', 'label' => 'تاريخ الإنشاء'],
                        ['value' => 'updated_at', 'label' => 'تاريخ التحديث'],
                        ['value' => 'order_number', 'label' => 'رقم الطلب'],
                        ['value' => 'status', 'label' => 'الحالة'],
                    ],
                    'sort_orders' => [
                        ['value' => 'asc', 'label' => 'تصاعدي'],
                        ['value' => 'desc', 'label' => 'تنازلي'],
                    ]
                ]
            ],
            'stats' => $stats,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * إحصائيات الطلبات
     */
    private function getOrderStatistics(Request $request)
    {
        $cacheKey = 'order_stats_' . md5(serialize($request->all()));

        return Cache::remember($cacheKey, 300, function () use ($request) {
            $statsQuery = Order::query();

            // تطبيق نفس فلاتر الطلبات
            if ($request->filled('order_number')) {
                $statsQuery->where('order_number', 'like', '%' . $request->order_number . '%');
            }

            if ($request->filled('status')) {
                $statsQuery->where('status', $request->status);
            }

            if ($request->filled('user_id')) {
                $statsQuery->where('user_id', $request->user_id);
            }

            if ($request->filled('from_date')) {
                $statsQuery->whereDate('created_at', '>=', $request->from_date);
            }

            if ($request->filled('to_date')) {
                $statsQuery->whereDate('created_at', '<=', $request->to_date);
            }

            $totalOrders = $statsQuery->count();

            return [
                'total_orders' => $totalOrders,
                'new_orders' => (clone $statsQuery)->where('status', 'new')->count(),
                'processing_orders' => (clone $statsQuery)->where('status', 'processing')->count(),
                'completed_orders' => (clone $statsQuery)->where('status', 'completed')->count(),
                'cancelled_orders' => (clone $statsQuery)->where('status', 'cancelled')->count(),
                'percentage_by_status' => $totalOrders > 0 ? [
                    'new' => round(((clone $statsQuery)->where('status', 'new')->count() / $totalOrders) * 100, 2),
                    'processing' => round(((clone $statsQuery)->where('status', 'processing')->count() / $totalOrders) * 100, 2),
                    'completed' => round(((clone $statsQuery)->where('status', 'completed')->count() / $totalOrders) * 100, 2),
                    'cancelled' => round(((clone $statsQuery)->where('status', 'cancelled')->count() / $totalOrders) * 100, 2),
                ] : [],

                // إحصائيات زمنية
                'today' => Order::whereDate('created_at', today())->count(),
                'yesterday' => Order::whereDate('created_at', today()->subDay())->count(),
                'this_week' => Order::whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ])->count(),
                'this_month' => Order::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'last_month' => Order::whereMonth('created_at', now()->subMonth()->month)
                    ->whereYear('created_at', now()->subMonth()->year)
                    ->count(),
            ];
        });
    }

    /**
     * ترجمة حالة الطلب
     */
    private function translateStatus($status)
    {
        $translations = [
            'new' => 'جديد',
            'processing' => 'قيد المعالجة',
            'cancelled' => 'ملغي',
            'completed' => 'مكتمل',
        ];

        return $translations[$status] ?? $status;
    }

    /**
     * إنشاء طلب جديد
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'status' => 'sometimes|in:new,processing,cancelled,completed',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $validator->errors(),
                'locale' => app()->getLocale()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $orderNumber = $this->generateOrderNumber();

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $request->user_id,
                'status' => $request->status ?? 'new',

            ]);

            DB::commit();

            // مسح cache الإحصائيات
            Cache::forget('order_stats_*');

            $order->load(['user:id,name,email,phone']);

            return response()->json([
                'success' => true,
                'message' => __('api.orders.created'),
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status,
                        'status_name' => $this->translateStatus($order->status),
                        'user' => [
                            'id' => $order->user->id,
                            'name' => $order->user->name,
                            'email' => $order->user->email,
                            'phone' => $order->user->phone,
                        ],

                        'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                        'created_at_formatted' => $order->created_at->format('d/m/Y h:i A'),
                    ],
                ],
                'locale' => app()->getLocale(),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => __('api.orders.creation_failed'),
                'error' => env('APP_DEBUG') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * إنشاء رقم طلب فريد
     */
    private function generateOrderNumber()
    {
        $prefix = 'ORD-';
        $date = date('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        $orderNumber = $prefix . $date . '-' . $random;

        // التحقق من التكرار
        while (Order::where('order_number', $orderNumber)->exists()) {
            $random = strtoupper(substr(uniqid(), -6));
            $orderNumber = $prefix . $date . '-' . $random;
        }

        return $orderNumber;
    }

    /**
     * جلب المستخدمين لإنشاء طلب
     */
    public function getUsersForOrder()
    {
        $users = Cache::remember('order_users_list', 3600, function () {
            return User::select(['id', 'name', 'email', 'phone'])
                ->orderBy('name')
                ->get()
                ->map(function ($user) {
                    return [
                        'id' => (string)$user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'display_name' => $user->name . ' (' . $user->email . ')',
                    ];
                });
        });

        return response()->json([
            'success' => true,
            'message' => __('api.users.retrieved'),
            'data' => $users,
            'count' =>$user->count(),
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * عرض تفاصيل طلب
     */
    public function show($id)
    {
        $order = Order::with(['user:id,name,email,phone', 'logs.admin:id,name,email'])
            ->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        $formattedLogs = $order->logs->map(function ($log) {
            return [
                'id' => $log->id,
                'old_status' => $log->old_status,
                'old_status_name' => $this->translateStatus($log->old_status),
                'new_status' => $log->new_status,
                'new_status_name' => $this->translateStatus($log->new_status),
                'admin' => $log->admin ? [
                    'id' => $log->admin->id,
                    'name' => $log->admin->name,
                    'email' => $log->admin->email,
                ] : null,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                'created_at_formatted' => $log->created_at->format('d/m/Y h:i A'),
                'time_ago' => $log->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => __('api.orders.retrieved'),
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'status_name' => $this->translateStatus($order->status),
                    'user' => $order->user ? [
                        'id' => $order->user->id,
                        'name' => $order->user->name,
                        'email' => $order->user->email,
                        'phone' => $order->user->phone,
                    ] : null,

                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                    'created_at_formatted' => $order->created_at->format('d/m/Y h:i A'),
                    'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                    'updated_at_formatted' => $order->updated_at->format('d/m/Y h:i A'),
                    'logs_count' => $order->logs->count(),
                ],
                'logs' => $formattedLogs,
                'available_statuses' => [
                    ['value' => 'new', 'label' => 'جديد'],
                    ['value' => 'processing', 'label' => 'قيد المعالجة'],
                    ['value' => 'completed', 'label' => 'مكتمل'],
                    ['value' => 'cancelled', 'label' => 'ملغي'],
                ],
            ],
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * تحديث حالة الطلب
     */
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:new,processing,cancelled,completed',
            'admin_id' => 'required|exists:admins,id',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $validator->errors(),
                'locale' => app()->getLocale()
            ], 422);
        }

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        if ($order->status === $request->status) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.same_status'),
                'locale' => app()->getLocale(),
                'current_status' => $order->status,
                'current_status_name' => $this->translateStatus($order->status)
            ], 400);
        }

        $admin = Admin::find($request->admin_id);

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        DB::beginTransaction();

        try {
            $oldStatus = $order->status;
            $newStatus = $request->status;

            $order->update([
                'status' => $newStatus,

            ]);

            $orderLog = OrderLog::create([
                'order_id' => $order->id,
                'admin_id' => $admin->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,

            ]);

            DB::commit();

            // مسح cache الإحصائيات
            Cache::forget('order_stats_*');

            return response()->json([
                'success' => true,
                'message' => __('api.orders.status_updated'),
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'old_status' => $oldStatus,
                        'old_status_name' => $this->translateStatus($oldStatus),
                        'new_status' => $order->status,
                        'new_status_name' => $this->translateStatus($order->status),

                    ],
                    'admin' => [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'phone' => $admin->phone,
                    ],
                    'log' => [
                        'id' => $orderLog->id,
                        'changed_at' => $orderLog->created_at->format('Y-m-d H:i:s'),
                        'changed_at_formatted' => $orderLog->created_at->format('d/m/Y h:i A'),
                    ]
                ],
                'locale' => app()->getLocale(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => __('api.orders.status_update_failed'),
                'error' => env('APP_DEBUG') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * جلب سجلات الطلب
     */
    public function orderLogs(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'admin_id' => 'nullable|exists:admins,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'sort_by' => 'nullable|in:created_at,old_status,new_status',
            'sort_order' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $validator->errors(),
                'locale' => app()->getLocale()
            ], 422);
        }

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        $query = OrderLog::with(['admin:id,name,email'])
            ->where('order_id', $id);

        // تطبيق الفلاتر
        if ($request->filled('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // الترتيب
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $logs = $query->paginate($perPage);

        // جلب قائمة الأدمنز للاختيار
        $admins = Admin::select(['id', 'name', 'email'])
            ->orderBy('name')
            ->get();

        // تنسيق البيانات
        $formattedLogs = $logs->map(function ($log) {
            return [
                'id' => $log->id,
                'old_status' => $log->old_status,
                'old_status_name' => $this->translateStatus($log->old_status),
                'new_status' => $log->new_status,
                'new_status_name' => $this->translateStatus($log->new_status),
                'admin' => $log->admin ? [
                    'id' => $log->admin->id,
                    'name' => $log->admin->name,
                    'email' => $log->admin->email,
                ] : null,

                'changed_at' => $log->created_at->format('Y-m-d H:i:s'),
                'changed_at_formatted' => $log->created_at->format('d/m/Y h:i A'),
                'time_ago' => $log->created_at->diffForHumans(),
            ];
        });

        $appliedFilters = $request->only(['admin_id', 'from_date', 'to_date']);

        return response()->json([
            'success' => true,
            'message' => __('api.orders.logs_retrieved'),
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'current_status' => $order->status,
                    'current_status_name' => $this->translateStatus($order->status),
                ],
                'logs' => $formattedLogs,
                'pagination' => [
                    'total' => $logs->total(),
                    'per_page' => $logs->perPage(),
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'from' => $logs->firstItem(),
                    'to' => $logs->lastItem(),
                ],
                'filters' => [
                    'applied' => array_filter($appliedFilters),
                    'options' => [
                        'admins' => $admins->map(function ($admin) {
                            return [
                                'value' => $admin->id,
                                'label' => $admin->name . ' (' . $admin->email . ')',
                            ];
                        }),
                        'statuses' => [
                            ['value' => 'new', 'label' => 'جديد'],
                            ['value' => 'processing', 'label' => 'قيد المعالجة'],
                            ['value' => 'completed', 'label' => 'مكتمل'],
                            ['value' => 'cancelled', 'label' => 'ملغي'],
                        ],
                        'sort_options' => [
                            ['value' => 'created_at', 'label' => 'تاريخ التغيير'],
                            ['value' => 'old_status', 'label' => 'الحالة القديمة'],
                            ['value' => 'new_status', 'label' => 'الحالة الجديدة'],
                        ],
                    ],
                ],
            ],
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * حذف طلب
     */
    public function destroy($id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        DB::beginTransaction();

        try {
            // حذف السجلات أولاً
            OrderLog::where('order_id', $id)->delete();

            // ثم حذف الطلب
            $order->delete();

            DB::commit();

            // مسح cache الإحصائيات
            Cache::forget('order_stats_*');

            return response()->json([
                'success' => true,
                'message' => __('api.orders.deleted'),
                'locale' => app()->getLocale(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => __('api.orders.deletion_failed'),
                'error' => env('APP_DEBUG') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * تحديث الطلب (تفاصيل أخرى)
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $validator->errors(),
                'locale' => app()->getLocale()
            ], 422);
        }

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        try {
            $order->update([

                'user_id' => $request->filled('user_id') ? $request->user_id : $order->user_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => __('api.orders.updated'),
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,

                        'user_id' => $order->user_id,
                        'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                        'updated_at_formatted' => $order->updated_at->format('d/m/Y h:i A'),
                    ]
                ],
                'locale' => app()->getLocale(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('api.orders.update_failed'),
                'error' => env('APP_DEBUG') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }
}
