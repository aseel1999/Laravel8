<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\Role;

class AdminController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Admin::with(['roles:id,slug,display_name']);
        $perPage = $request->get('per_page', 20);
        $admins = $query->paginate($perPage);
        return response()->json([
            'success' => true,
            'message' => __('api.success'),
            'locale' => app()->getLocale(),
            'data' => $admins->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'roles' => $admin->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'slug' => $role->slug,
                            'display_name' => $role->display_name
                        ];
                    }),
                    'roles_count' => $admin->roles->count(),
                    'created_at' => $admin->created_at->format('Y-m-d H:i'),
                    'created_at_human' => $admin->created_at->diffForHumans(),
                ];
            }),
            'meta' => [
                'total' => $admins->total(),
                'per_page' => $admins->perPage(),
                'current_page' => $admins->currentPage(),
                'last_page' => $admins->lastPage(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:admins',
            'password' => 'required|string|min:8',
            'role_ids' => 'required|array',
            'role_ids.*' => 'exists:roles,id',
        ]);

        // إنشاء الأدمين
        $admin = Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // إرفاق الأدوار
        if ($request->filled('role_ids')) {
            $admin->roles()->sync($request->role_ids);
        }

        return response()->json([
            'success' => true,
            'message' => __('api.admins.created'),
            'locale' => app()->getLocale(),
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'roles' => $admin->roles->pluck('id')
            ]
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $admin = Admin::find($id);
        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('admins')->ignore($admin->id)],
            'password' => 'nullable|string|min:8',
            'role_ids' => 'sometimes|array',
            'role_ids.*' => 'exists:roles,id',
        ]);

        $updateData = $request->only(['name', 'email']);

        // إذا تم إرسال كلمة المرور، تشفيرها
        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $admin->update($updateData);

        // تحديث الأدوار إذا أرسلت
        if ($request->has('role_ids')) {
            $admin->roles()->sync($request->role_ids);
        }

        return response()->json([
            'success' => true,
            'message' => __('api.admins.updated'),
            'locale' => app()->getLocale(),
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'roles' => $admin->roles->pluck('id')
            ]
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Admin  $admin
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $admin = Admin::find($id);

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale()
            ], 404);
        }

        $admin->delete();

        return response()->json([
            'success' => true,
            'message' => __('api.admins.deleted')
        ]);
    }

    public function getRoles($id)
    {
        $admin = Admin::with('roles')->find($id);

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale(),
            ], 404);
        }

        $allRoles = Role::all()->map(function ($role) use ($admin) {
            return [
                'id' => $role->id,
                'slug' => $role->slug,
                'display_name' => $role->display_name,
                'description' => $role->description,
                'is_assigned' => $admin->roles->contains('id', $role->id)
            ];
        });

        return response()->json([
            'success' => true,
            'message' => __('api.success'),
            'locale' => app()->getLocale(),
            'data' => [
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email
                ],
                'assigned_roles' => $admin->roles,
                'all_roles' => $allRoles
            ]
        ]);
    }

    public function attachRole(Request $request, $id)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $admin = Admin::find($id);

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale()
            ], 404);
        }

        $admin->roles()->syncWithoutDetaching([$request->role_id]);

        return response()->json([
            'success' => true,
            'message' => __('api.admins.role_added_successfully'),
            'locale' => app()->getLocale()
        ]);
    }

    public function detachRole($id, $roleId)
    {
        $admin = Admin::find($id);

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => __('api.admins.not_found'),
                'locale' => app()->getLocale()
            ], 404);
        }

        $admin->roles()->detach($roleId);

        return response()->json([
            'success' => true,
            'message' => __('api.admins.role_removed'),
            'locale' => app()->getLocale()
        ]);
    }

    public function getAdminsForStatusChange()
    {
        $admins = Admin::select(['id', 'name', 'email', 'phone', 'role'])
            ->orderBy('name')
            ->get()
            ->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'role' => $admin->role,
                    'display_name' => $admin->name . ' - ' . $admin->email,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => __('api.admins.retrieved'),
            'data' => $admins,
            'total' => $admins->count(),
            'locale' => app()->getLocale(),
        ]);
    }
}
