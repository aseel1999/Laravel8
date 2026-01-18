<?php

namespace App\Http\Controllers\Api;

use App\Models\Contact;
use App\Models\LiveNotification;
use Illuminate\Http\Request;
use App\Events\NewMessageReceived;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Contact::query();
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }
        if ($request->has('from_date') && !empty($request->from_date)) {
        $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->has('to_date') && !empty($request->to_date)) {
        $query->whereDate('created_at', '<=', $request->to_date);
    }
        $messages = $query->orderBy('created_at', 'desc')
                         ->limit(50)
                         ->get();
                         $stats = [
            'total' => Contact::count(),
            'today' => Contact::whereDate('created_at', today())->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'messages' => $messages,
                'stats' => $stats,
            ],
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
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
            'name' => 'required|string|max:100',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
        ]);
        DB::beginTransaction();

        try {
            // حفظ الرسالة
            $contactMessage = Contact::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => $request->subject,
                'message' => $request->message,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),

            ]);
            $this->sendNotificationToAllAdmins($contactMessage);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => __('api.contact.message_sent'),
                'data' => $contactMessage,
                'locale' => app()->getLocale(),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                 'message' => __('api.contact.message_failed'),
                'error' => $e->getMessage(),
                'locale' => app()->getLocale(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function show(Contact $contact)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function edit(Contact $contact)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Contact $contact)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function destroy(Contact $contact)
    {
        //
    }

    private function sendNotificationToAllAdmins($contactMessage)
    {


        $notificationData = [
            'type' => 'new_contact_message',
            'title' => 'رسالة جديدة من صفحة الاتصال',
            'message' => "{$contactMessage->name}: {$contactMessage->subject}",
            'data' => [
                'contact_id' => $contactMessage->id,
                'name' => $contactMessage->name,
                'email' => $contactMessage->email,
                'subject' => $contactMessage->subject,
                'phone' => $contactMessage->phone,
                'time' => $contactMessage->created_at->format('H:i'),
                'date' => $contactMessage->created_at->format('Y-m-d'),
            ],
            'sound' => 'notification.mp3',
            'to_all' => true,
        ];


        event(new NewMessageReceived($notificationData));
        $this->sendWebPushNotification($notificationData);
        return true;

    }
    private function sendWebPushNotification($data)
{
    // خزن الإشعار في قاعدة البيانات للبث المباشر
    \DB::table('live_notifications')->insert([
        'title' => $data['title'],
        'message' => $data['message'],
        'data' => json_encode($data['data']),
        'type' => $data['type'],
        'created_at' => now(),
    ]);
}
public function getNotifications()
{
    $notifications = \DB::table('live_notifications')
        ->orderBy('created_at', 'desc')
        ->take(50)
        ->get();

    return response()->json($notifications);
}



}
