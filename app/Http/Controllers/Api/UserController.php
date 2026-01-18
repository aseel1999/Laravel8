<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Mail\SimpleEmail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;


class UserController extends Controller
{
     public function getAllUsers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'sort_by' => 'nullable|in:name,created_at,orders_count',
            'sort_dir' => 'nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => __('api.validation_error'),
                'locale' => app()->getLocale()
            ], 422);
        }

        $query = User::withCount(['orders', 'orderLogs']);

        // ✅ بحث آمن ضد SQL Injection
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%" . $search . "%")
                  ->orWhere('phone', 'like', "%" . $search . "%")
                  ->orWhere('email', 'like', "%" . $search . "%");
            });
        }

        // ✅ ترتيب
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        // ✅ Pagination
        $perPage = $request->get('per_page', 20);
        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => __('api.success'),
            'locale' => app()->getLocale(),
            'data' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,

                    'orders_count' => $user->orders_count,
                    'order_logs_count' => $user->order_logs_count,
                    'created_at' => $user->created_at->format('Y-m-d'),
                    'created_at_human' => $user->created_at->diffForHumans(),
                ];
            })
        ]);
    }

    // ✅ POST /api/users - مع validation كامل
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone|max:20',
            'email' => 'nullable|email|unique:users,email|max:255',

        ]);

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,

                'created_at' => $user->created_at->format('Y-m-d H:i'),
                'created_at_human' => $user->created_at->diffForHumans(),
            ],
            'message' => __('api.users.created'),
            'locale' => app()->getLocale(),
        ], 201);
    }

    // ✅ PUT /api/users/{id} - مع جميع الحقول
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|required|email|max:255|unique:users,phone,' . $id,
            'email' => 'sometimes|required|string|max:20|unique:users,email,' . $id,

        ]);

        $user = User::findOrFail($id);
        $user->update($validated);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'address' => $user->address,
                'city' => $user->city,
                'created_at' => $user->created_at->format('Y-m-d H:i'),
                'created_at_human' => $user->created_at->diffForHumans(),
                'updated_at' => $user->updated_at->format('Y-m-d H:i'),
            ],
            'message' => __('api.users.updated'),
            'locale' => app()->getLocale(),
        ]);
    }

    // ✅ GET /api/users/{id} - مع تحسينات
    public function show($id, Request $request)
    {
        $user = User::withCount(['orders', 'orderLogs'])->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => __('api.users.not_found'),
                'locale' => app()->getLocale()
            ], 404);
        }

        // ✅ بناء query الطلبات - آمن ضد SQL Injection
        $ordersQuery = $user->orders()->withCount('logs');

        if ($request->filled('order_status')) {
            $ordersQuery->where('status', $request->order_status);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $ordersQuery->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59'
            ]);
        }

        // ✅ آمن ضد SQL Injection
        if ($request->filled('order_number')) {
            $orderNumber = $request->order_number;
            $ordersQuery->where('order_number', 'like', "%" . $orderNumber . "%");
        }

        $orders = $ordersQuery->latest()
            ->paginate($request->get('per_page', 10));

        $stats = $this->calculateUserStats($user, $request);

        return response()->json([
            'success' => true,
            'message' => __('api.success'),
            'locale' => app()->getLocale(),
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,

                    'created_at' => $user->created_at->format('Y-m-d H:i'),
                    'created_at_human' => $user->created_at->diffForHumans(),
                ],
                'stats' => $stats,
                'orders' => $orders->map(function ($order) {
                    return [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $order->status,
                        'status_text' => __('api.status.' . $order->status),
                        'logs_count' => $order->logs_count,

                        'created_at' => $order->created_at->format('Y-m-d H:i'),
                        'created_at_human' => $order->created_at->diffForHumans(),
                        'updated_at' => $order->updated_at->format('Y-m-d H:i'),
                    ];
                }),
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                    'from' => $orders->firstItem(),
                    'to' => $orders->lastItem(),
                ],
                'filters' => [
                    'order_status' => $request->order_status,
                    'from_date' => $request->from_date,
                    'to_date' => $request->to_date,
                    'order_number' => $request->order_number,
                    'per_page' => $request->get('per_page', 10)
                ]
            ]
        ]);
    }

    private function calculateUserStats($user, $request)
    {
        $ordersQuery = $user->orders();

        // تطبيق نفس الفلاتر على الإحصائيات
        if ($request->filled('order_status')) {
            $ordersQuery->where('status', $request->order_status);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $ordersQuery->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59'
            ]);
        }

        // إحصائيات الطلبات
        $totalOrders = $ordersQuery->count();

        // الطلبات حسب الحالة
        $statusCounts = $ordersQuery->clone()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // تاريخ أول وآخر طلب
        $dateStats = $ordersQuery->clone()
            ->selectRaw('MIN(created_at) as first_order, MAX(created_at) as last_order')
            ->first();

        // عدد سجلات الطلبات
        $orderLogsCount = $user->orderLogs()->count();

        // حساب النسب المئوية
        $by_status = [];
        if ($totalOrders > 0) {
            $by_status = [
                'new' => [
                    'count' => $statusCounts['new'] ?? 0,
                    'percentage' => round(($statusCounts['new'] ?? 0) / $totalOrders * 100, 2)
                ],
                'processing' => [
                    'count' => $statusCounts['processing'] ?? 0,
                    'percentage' => round(($statusCounts['processing'] ?? 0) / $totalOrders * 100, 2)
                ],
                'cancelled' => [
                    'count' => $statusCounts['cancelled'] ?? 0,
                    'percentage' => round(($statusCounts['cancelled'] ?? 0) / $totalOrders * 100, 2)
                ],
                'completed' => [
                    'count' => $statusCounts['completed'] ?? 0,
                    'percentage' => round(($statusCounts['completed'] ?? 0) / $totalOrders * 100, 2)
                ],
            ];
        }

        return [
            'total_orders' => $totalOrders,
            'order_logs_count' => $orderLogsCount,
            'new_orders' => $statusCounts['new'] ?? 0,
            'processing_orders' => $statusCounts['processing'] ?? 0,
            'cancelled_orders' => $statusCounts['cancelled'] ?? 0,
            'completed_orders' => $statusCounts['completed'] ?? 0,
            'first_order_date' => $dateStats->first_order
                ? Carbon::parse($dateStats->first_order)->format('Y-m-d H:i:s')
                : null,
            'last_order_date' => $dateStats->last_order
                ? Carbon::parse($dateStats->last_order)->format('Y-m-d H:i:s')
                : null,
            'by_status' => $by_status,
        ];
    }

    public function userStats($id, Request $request)
    {
        $user = User::findOrFail($id);
        $stats = $this->calculateUserStats($user, $request);

        return response()->json([
            'success' => true,
            'locale' => app()->getLocale(),
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone
                ],
                'stats' => $stats
            ]
        ]);
    }

    public function destroy($id)
    {
        // لا يمكن حذف مستخدم له طلبات
        $user = User::findOrFail($id);
        if ($user->orders()->exists()) {
            return response()->json([
                'success' => false,
                'message' => __('api.users.has_orders')
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => __('api.users.deleted'),
            'locale' => app()->getLocale()
        ]);
    }

    public function sendEmailToUser(Request $request, $id)
    {
        // 1. التحقق من البيانات أولاً
        if (!$request->isJson()) {
            return response()->json([
                'error' => 'يجب إرسال JSON',
                'headers_received' => $request->headers->all()
            ], 415);
        }

        try {
            // 2. التحقق من الصحة
            $validator = Validator::make($request->all(), [
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            // 3. البحث عن المستخدم
            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'المستخدم غير موجود'
                ], 404);
            }

            if (empty($user->email)) {
                return response()->json([
                    'success' => false,
                    'message' => 'المستخدم ليس لديه بريد إلكتروني'
                ], 400);
            }

            // 4. إرسال الإيميل (مباشر بدون Mailable)
            Mail::raw($request->message, function($message) use ($user, $request) {
                $message->to($user->email)
                        ->subject($request->subject);
            });

            // 5. الرد
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال الإيميل بنجاح',
                'data' => [
                    'to' => $user->email,
                    'subject' => $request->subject,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'sent_at' => now()->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ',
                'error' => $e->getMessage(),
                'trace' => env('APP_DEBUG') ? $e->getTraceAsString() : null
            ], 500);
        }
    }
}
