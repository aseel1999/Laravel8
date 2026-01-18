<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{
    /**
     * Get all roles with filtering and pagination
     */
    public function index(Request $request)
    {
        try {
            // Validate request parameters
            $validator = Validator::make($request->all(), [
                'per_page' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1',
                'search' => 'nullable|string|max:255',
                'sort_by' => 'nullable|string|in:id,display_name,slug,created_at,updated_at',
                'sort_order' => 'nullable|string|in:asc,desc',
                'with_permissions' => 'nullable|boolean',
                'permission_slug' => 'nullable|string|exists:permissions,slug', // Filter by permission
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator);
            }

            $query = Role::query()->select('roles.*');

            // Apply search filter
            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('roles.display_name', 'like', "%{$search}%")
                      ->orWhere('roles.slug', 'like', "%{$search}%");

                });
            }

            // Filter by permission
            if ($request->filled('permission_slug')) {
                $query->whereHas('permissions', function ($q) use ($request) {
                    $q->where('slug', $request->input('permission_slug'));
                });
            }

            // Apply sorting
            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Load relationships if requested
            $withPermissions = $request->boolean('with_permissions', true);
            if ($withPermissions) {
                $query->with(['permissions' => function ($q) {
                    $q->select('permissions.id', 'permissions.slug')
                      ->orderBy('permissions.slug');
                }]);
            }

            // ⬇️⬇️⬇️ الحل: استبدل withCount() بـ addSelect ⬇️⬇️⬇️
            $query->addSelect([
                'permissions_count' => DB::table('role_permissions')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('role_permissions.role_id', 'roles.id')
            ]);

            // Check if pagination is requested
            if ($request->has('per_page') || $request->has('page')) {
                $perPage = $request->input('per_page', 15);
                $roles = $query->paginate($perPage);

                return response()->json([
                    'success' => true,
                    'data' => $roles->map(function ($role) {
                        return $this->transformRole($role);
                    }),
                    'pagination' => [
                        'total' => $roles->total(),
                        'per_page' => $roles->perPage(),
                        'current_page' => $roles->currentPage(),
                        'last_page' => $roles->lastPage(),
                        'from' => $roles->firstItem(),
                        'to' => $roles->lastItem(),
                        'has_more_pages' => $roles->hasMorePages(),
                    ],
                    'meta' => [
                        'total_roles' => Role::count(),
                        'total_permissions' => Permission::count(),
                        'locale' => app()->getLocale(),
                        'filters' => [
                            'search' => $request->input('search'),
                            'sort_by' => $sortBy,
                            'sort_order' => $sortOrder,
                            'with_permissions' => $withPermissions,
                        ]
                    ]
                ]);
            }

            // Return all without pagination
            $roles = $query->get();

            return response()->json([
                'success' => true,
                'data' => $roles->map(function ($role) {
                    return $this->transformRole($role);
                }),
                'meta' => [
                    'total_roles' => $roles->count(),
                    'total_permissions' => Permission::count(),
                    'locale' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching roles: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Create a new role
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug' => 'required|string|max:100|unique:roles,slug|regex:/^[a-z0-9\-]+$/',
            'display_name' => 'required|string|max:100',
            'all_permissions' => 'boolean',
            'permissions' => 'array|nullable',
            'permissions.*' => 'exists:permissions,slug'
        ], [
            'slug.required' => 'المعرف مطلوب',
            'slug.unique' => 'هذا المعرف مستخدم بالفعل',
            'slug.regex' => 'يجب أن يحتوي المعرف على أحرف صغيرة وأرقام وشرطات فقط',
            'display_name.required' => 'اسم الدور مطلوب',
            'permissions.*.exists' => 'الصلاحية غير موجودة',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            // Create the role
            $role = Role::create([
                'slug' => strtolower($request->slug),
                'display_name' => $request->display_name,

            ]);

            $message = __('api.roles.created');
            $permissionsCount = 0;

            // Handle permissions
            if ($request->boolean('all_permissions')) {
                // Get all permissions
                $permissions = Permission::all();
                $role->permissions()->attach($permissions);
                $permissionsCount = $permissions->count();
                $message = __('api.roles.created_with_all_permissions');

            } elseif ($request->filled('permissions')) {
                // Get specific permissions by slug
                $permissionIds = Permission::whereIn('slug', $request->permissions)
                    ->pluck('id')
                    ->toArray();

                $role->permissions()->attach($permissionIds);
                $permissionsCount = count($permissionIds);
                $message = __('api.roles.created_with_permissions');
            }

            DB::commit();

            // Load permissions for response
            $role->load(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug')
                  ->orderBy('permissions.slug');
            }]);

            // ⬇️⬇️⬇️ الحل: احسب permissions_count يدويًا ⬇️⬇️⬇️
            $permissionsCount = $role->permissions->count();

            return response()->json([
                'success' => true,
                'message' => $message,
                'locale' => app()->getLocale(),
                'data' => array_merge($this->transformRole($role, true), [
                    'permissions_count' => $permissionsCount
                ]),
                'permissions_count' => $permissionsCount
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error creating role: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Get role by ID
     */
    public function show($id)
    {
        try {
            $role = Role::with(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug')
                  ->orderBy('permissions.slug');
            }])
            ->select('roles.*')
            // ⬇️⬇️⬇️ الحل: استبدل withCount() ⬇️⬇️⬇️
            ->addSelect([
                'permissions_count' => DB::table('role_permissions')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('role_permissions.role_id', 'roles.id')
            ])
            ->find($id);

            if (!$role) {
                return $this->notFoundResponse(__('api.roles.not_found'));
            }

            return response()->json([
                'success' => true,
                'data' => $this->transformRole($role, true),
                'meta' => [
                    'locale' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching role: ' . $e->getMessage(), [
                'role_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Update role
     */
    public function update(Request $request, $id)
    {
        $role = Role::find($id);

        if (!$role) {
            return $this->notFoundResponse(__('api.roles.not_found'));
        }

        $validator = Validator::make($request->all(), [
            'slug' => 'sometimes|string|max:100|unique:roles,slug,' . $id . '|regex:/^[a-z0-9\-]+$/',
            'display_name' => 'sometimes|string|max:100',

            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,slug',
            'add_permissions' => 'nullable|array',
            'add_permissions.*' => 'exists:permissions,slug',
            'remove_permissions' => 'nullable|array',
            'remove_permissions.*' => 'exists:permissions,slug',
        ], [
            'slug.unique' => 'هذا المعرف مستخدم بالفعل',
            'slug.regex' => 'يجب أن يحتوي المعرف على أحرف صغيرة وأرقام وشرطات فقط',
            'permissions.*.exists' => 'الصلاحية غير موجودة',
            'add_permissions.*.exists' => 'الصلاحية غير موجودة',
            'remove_permissions.*.exists' => 'الصلاحية غير موجودة',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            $updateData = [];
            $hasChanges = false;

            // Update basic info
            foreach (['slug', 'display_name'] as $field) {
                if ($request->has($field)) {
                    $newValue = $field === 'slug' ? strtolower($request->$field) : $request->$field;
                    if ($newValue != $role->$field) {
                        $updateData[$field] = $newValue;
                        $hasChanges = true;
                    }
                }
            }

            if ($hasChanges) {
                $role->update($updateData);
            }

            // Handle permissions
            $message = __('api.roles.updated');
            $permissionsChanged = false;

            if ($request->has('permissions')) {
                // Replace all permissions
                $permissionIds = Permission::whereIn('slug', $request->permissions)
                    ->pluck('id')
                    ->toArray();

                $role->permissions()->sync($permissionIds);
                $permissionsChanged = true;
                $message = __('api.roles.permissions_updated');

            } elseif ($request->has('add_permissions') || $request->has('remove_permissions')) {
                // Add permissions
                if ($request->filled('add_permissions')) {
                    $addIds = Permission::whereIn('slug', $request->add_permissions)
                        ->pluck('id')
                        ->toArray();

                    if (count($addIds) > 0) {
                        $role->permissions()->syncWithoutDetaching($addIds);
                        $permissionsChanged = true;
                    }
                }

                // Remove permissions
                if ($request->filled('remove_permissions')) {
                    $removeIds = Permission::whereIn('slug', $request->remove_permissions)
                        ->pluck('id')
                        ->toArray();

                    if (count($removeIds) > 0) {
                        $role->permissions()->detach($removeIds);
                        $permissionsChanged = true;
                    }
                }

                if ($permissionsChanged) {
                    $message = __('api.roles.permissions_modified');
                }
            }

            DB::commit();

            // Reload with permissions
            $role->refresh()->load(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug')
                  ->orderBy('permissions.slug');
            }]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'locale' => app()->getLocale(),
                'data' => $this->transformRole($role, true),
                'changes' => [
                    'basic_info' => $hasChanges,
                    'permissions' => $permissionsChanged,
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error updating role: ' . $e->getMessage(), [
                'role_id' => $id,
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.roles.update_failed'),
                'error' => config('app.debug') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * Delete role
     */
    public function destroy($id)
    {
        $role = Role::find($id);

        if (!$role) {
            return $this->notFoundResponse(__('api.roles.not_found'));
        }

        // Prevent deletion of default roles
        $defaultRoles = ['admin', 'super-admin', 'user'];
        if (in_array($role->slug, $defaultRoles)) {
            return response()->json([
                'success' => false,
                'message' => __('api.roles.cannot_delete_default'),
                'locale' => app()->getLocale(),
            ], 403);
        }

        DB::beginTransaction();

        try {
            // Check if role is assigned to any users
            if (method_exists($role, 'users') && $role->users()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.roles.cannot_delete_assigned'),
                    'locale' => app()->getLocale(),
                    'data' => [
                        'assigned_users_count' => $role->users()->count()
                    ]
                ], 422);
            }

            // Detach all permissions first
            $role->permissions()->detach();

            // Delete the role
            $role->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => __('api.roles.deleted'),
                'locale' => app()->getLocale(),
                'data' => [
                    'id' => $id,
                    'deleted_at' => now()->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error deleting role: ' . $e->getMessage(), [
                'role_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.roles.deletion_failed'),
                'error' => config('app.debug') ? $e->getMessage() : null,
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * Get role permissions
     */
    public function permissions($id)
    {
        try {
            $role = Role::with(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug')
                  ->orderBy('permissions.slug');
            }])->find($id);

            if (!$role) {
                return $this->notFoundResponse(__('api.roles.not_found'));
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'role_id' => $role->id,
                    'role_name' => $role->display_name,
                    'permissions' => $role->permissions,
                    'count' => $role->permissions->count(),
                ],
                'meta' => [
                    'locale' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching role permissions: ' . $e->getMessage(), [
                'role_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Sync role permissions (replace all)
     */
    public function syncPermissions(Request $request, $id)
    {
        $role = Role::find($id);

        if (!$role) {
            return $this->notFoundResponse(__('api.roles.not_found'));
        }

        $validator = Validator::make($request->all(), [
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,slug'
        ], [
            'permissions.required' => 'قائمة الصلاحيات مطلوبة',
            'permissions.*.exists' => 'الصلاحية غير موجودة',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            $permissionIds = Permission::whereIn('slug', $request->permissions)
                ->pluck('id')
                ->toArray();

            $role->permissions()->sync($permissionIds);

            DB::commit();

            $role->refresh()->load(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug')
                  ->orderBy('permissions.slug');
            }]);

            return response()->json([
                'success' => true,
                'message' => __('api.roles.permissions_updated'),
                'locale' => app()->getLocale(),
                'data' => $this->transformRole($role, true),
                'permissions_count' => count($permissionIds)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error syncing role permissions: ' . $e->getMessage(), [
                'role_id' => $id,
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Bulk delete roles
     */
    public function bulkDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:roles,id'
        ], [
            'ids.required' => 'معرفات الأدوار مطلوبة',
            'ids.*.exists' => 'الدور غير موجود',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            $deletedIds = [];
            $failedIds = [];

            foreach ($request->ids as $id) {
                try {
                    $role = Role::find($id);

                    if (!$role) {
                        $failedIds[] = ['id' => $id, 'reason' => 'الدور غير موجود'];
                        continue;
                    }

                    // Prevent deletion of default roles
                    $defaultRoles = ['admin', 'super-admin', 'user'];
                    if (in_array($role->slug, $defaultRoles)) {
                        $failedIds[] = ['id' => $id, 'reason' => 'لا يمكن حذف الأدوار الافتراضية'];
                        continue;
                    }

                    // Check if role is assigned to any users
                    if (method_exists($role, 'users') && $role->users()->count() > 0) {
                        $failedIds[] = ['id' => $id, 'reason' => 'الدور مخصص لمستخدمين'];
                        continue;
                    }

                    // Detach all permissions first
                    $role->permissions()->detach();

                    // Delete the role
                    $role->delete();
                    $deletedIds[] = $id;

                } catch (\Exception $e) {
                    $failedIds[] = ['id' => $id, 'reason' => $e->getMessage()];
                    Log::error('Error deleting role in bulk: ' . $e->getMessage(), [
                        'role_id' => $id,
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => __('api.roles.bulk_deleted'),
                'locale' => app()->getLocale(),
                'data' => [
                    'deleted' => $deletedIds,
                    'failed' => $failedIds,
                    'total_deleted' => count($deletedIds),
                    'total_failed' => count($failedIds),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error in bulk delete: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Search roles by name or slug
     */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:2|max:100',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $query = Role::query()->select('roles.*');
            $searchTerm = $request->input('q');
            $limit = $request->input('limit', 10);

            $query->where(function ($q) use ($searchTerm) {
                $q->where('roles.display_name', 'like', "%{$searchTerm}%")
                  ->orWhere('roles.slug', 'like', "%{$searchTerm}%");

            });

            $query->with(['permissions' => function ($q) {
                $q->select('permissions.id', 'permissions.slug');
            }])
            // ⬇️⬇️⬇️ الحل: استبدل withCount() ⬇️⬇️⬇️
            ->addSelect([
                'permissions_count' => DB::table('role_permissions')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('role_permissions.role_id', 'roles.id')
            ])
            ->limit($limit)
            ->orderBy('slug');

            $roles = $query->get();

            return response()->json([
                'success' => true,
                'data' => $roles->map(function ($role) {
                    return $this->transformRole($role, true);
                }),
                'meta' => [
                    'search_term' => $searchTerm,
                    'total_results' => $roles->count(),
                    'locale' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error searching roles: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Check if slug is available
     */
    public function checkSlug(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug' => 'required|string|max:100|regex:/^[a-z0-9\-]+$/',
            'except' => 'nullable|integer|exists:roles,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $query = Role::where('slug', strtolower($request->slug));

            if ($request->filled('except')) {
                $query->where('id', '!=', $request->except);
            }

            $exists = $query->exists();

            return response()->json([
                'success' => true,
                'data' => [
                    'slug' => $request->slug,
                    'available' => !$exists,
                    'suggestions' => $exists ? $this->generateSlugSuggestions($request->slug) : [],
                ],
                'meta' => [
                    'locale' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error checking slug: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->serverErrorResponse($e);
        }
    }

    /**
     * Transform role data for API response
     */
    private function transformRole(Role $role, bool $withPermissions = false): array
    {
        // استخدم permissions_count من الـ query أو احسبه يدويًا
        $permissionsCount = $role->permissions_count ?? $role->permissions->count();

        $data = [
            'id' => $role->id,
            'slug' => $role->slug,
            'display_name' => $role->display_name,
            'permissions_count' => $permissionsCount,
            'created_at' => $role->created_at?->toISOString(),
            'updated_at' => $role->updated_at?->toISOString(),
            'is_default' => in_array($role->slug, ['admin', 'super-admin', 'user']),
        ];

        if ($withPermissions) {
            $data['permissions'] = $role->permissions->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'slug' => $permission->slug,

                ];
            })->values();
        }

        return $data;
    }

    /**
     * Generate slug suggestions
     */
    private function generateSlugSuggestions(string $slug): array
    {
        $suggestions = [];
        $baseSlug = $slug;

        for ($i = 1; $i <= 5; $i++) {
            $suggestion = $baseSlug . '-' . $i;
            $exists = Role::where('slug', $suggestion)->exists();

            if (!$exists) {
                $suggestions[] = $suggestion;
            }

            if (count($suggestions) >= 3) {
                break;
            }
        }

        return $suggestions;
    }

    /**
     * Helper: Return validation error response
     */
    private function validationErrorResponse($validator)
    {
        return response()->json([
            'success' => false,
            'message' => __('api.validation_error'),
            'errors' => $validator->errors(),
            'locale' => app()->getLocale(),
        ], 422);
    }

    /**
     * Helper: Return not found response
     */
    private function notFoundResponse(string $message)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'locale' => app()->getLocale(),
        ], 404);
    }

    /**
     * Helper: Return server error response
     */
    private function serverErrorResponse(\Exception $e)
    {
        return response()->json([
            'success' => false,
            'message' => __('api.server_error'),
            'error' => config('app.debug') ? $e->getMessage() : null,
            'locale' => app()->getLocale(),
        ], 500);
    }
}
