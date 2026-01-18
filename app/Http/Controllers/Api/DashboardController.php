<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Admin;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\Contact;
class DashboardController extends Controller
{
    public function dashboardStats()
{

    $totalOrders = Order::count();


    $newOrders = Order::whereDate('created_at', today())->count();


    $processingOrders = Order::where('status', 'processing')->count();
    $completedOrders = Order::where('status', 'completed')->count();


    $totalAdmins = Admin::count();


    $totalRoles = Role::count();
    $totleUsers = User::count();
    $totalContacts= Contact::count();


    $totalPermissions = Permission::count();

    return response()->json([
        'success' => true,
        'data' => [
            'orders' => [
                'total' => $totalOrders,
                'new_today' => $newOrders,
                'processsing' => $processingOrders,
                'completed' => $completedOrders,
            ],
            'admins' => [
                'total' => $totalAdmins

            ],
            'users' => [
                'total' => $totleUsers

            ],
            'roles' => [
                'total' => $totalRoles,
            ],
            'permissions' => [
                'total' => $totalPermissions,
            ],
            'contacts' => [
                'total' => $totalContacts,
            ],
        ]
    ]);
}
}
