<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Filter notifications by company_id
        $notifications = $user->notifications()
            ->latest()
            ->get()
            ->filter(function($notification) use ($user) {
                $data = $notification->data;
                $notificationCompanyId = $data['company_id'] ?? null;
                
                // Super admin can see all notifications
                if ($user->hasRole('super-admin')) {
                    return true;
                }
                
                // Filter by company_id - only show notifications from user's company
                if ($user->company_id) {
                    return $notificationCompanyId == $user->company_id;
                }
                
                // If user has no company_id, don't show any notifications
                return false;
            })
            ->take(20);
        
        return response()->json([
            'success' => true,
            'notifications' => $notifications->map(function($notification) {
                $data = $notification->data;
                return [
                    'id' => $notification->id,
                    'type' => $data['type'] ?? 'general',
                    'title' => $data['title'] ?? 'Notification',
                    'message' => $data['message'] ?? '',
                    'project_id' => $data['project_id'] ?? null,
                    'project_name' => $data['project_name'] ?? null,
                    'task_name' => $data['task_name'] ?? null,
                    'url' => $data['url'] ?? null,
                    'icon' => $data['icon'] ?? 'iconoir:bell',
                    'color' => $data['color'] ?? 'primary',
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                    'timestamp' => $notification->created_at->toIso8601String(),
                ];
            }),
            'unread_count' => $user->unreadNotifications()
                ->get()
                ->filter(function($notification) use ($user) {
                    $data = $notification->data;
                    $notificationCompanyId = $data['company_id'] ?? null;
                    
                    if ($user->hasRole('super-admin')) {
                        return true;
                    }
                    
                    if ($user->company_id) {
                        return $notificationCompanyId == $user->company_id;
                    }
                    
                    return false;
                })
                ->count(),
        ]);
    }

    public function markAsRead($id)
    {
        $user = Auth::user();
        $notification = $user->notifications()->find($id);
        
        if ($notification) {
            $notification->markAsRead();
            return response()->json(['success' => true]);
        }
        
        return response()->json(['success' => false, 'message' => 'Notification not found'], 404);
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        $user->unreadNotifications->markAsRead();
        
        return response()->json(['success' => true]);
    }

    public function unreadCount()
    {
        $user = Auth::user();
        
        // Filter notifications by company_id
        $unreadCount = $user->unreadNotifications()
            ->get()
            ->filter(function($notification) use ($user) {
                $data = $notification->data;
                $notificationCompanyId = $data['company_id'] ?? null;
                
                // Super admin can see all notifications
                if ($user->hasRole('super-admin')) {
                    return true;
                }
                
                // Filter by company_id - only show notifications from user's company
                if ($user->company_id) {
                    return $notificationCompanyId == $user->company_id;
                }
                
                // If user has no company_id, don't show any notifications
                return false;
            })
            ->count();
        
        return response()->json([
            'success' => true,
            'count' => $unreadCount,
        ]);
    }

    /**
     * Show all notifications page
     */
    public function showAll()
    {
        $user = Auth::user();
        
        // Filter notifications by company_id
        $allNotifications = $user->notifications()
            ->latest()
            ->get()
            ->filter(function($notification) use ($user) {
                $data = $notification->data;
                $notificationCompanyId = $data['company_id'] ?? null;
                
                // Super admin can see all notifications
                if ($user->hasRole('super-admin')) {
                    return true;
                }
                
                // Filter by company_id - only show notifications from user's company
                if ($user->company_id) {
                    return $notificationCompanyId == $user->company_id;
                }
                
                // If user has no company_id, don't show any notifications
                return false;
            });
        
        // Paginate manually
        $currentPage = request()->get('page', 1);
        $perPage = 10;
        $items = $allNotifications->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $notifications = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $allNotifications->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        
        $unreadCount = $allNotifications->filter(function($notification) {
            return $notification->read_at === null;
        })->count();
        
        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }
}

