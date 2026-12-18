<?php

namespace App\Http\Controllers;

use App\Models\NotificationTemplate;
use Illuminate\Http\Request;

class AdminNotificationTemplateController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        return view('admin.notification-templates', ['templates' => NotificationTemplate::query()->orderBy('id')->get()]);
    }

    public function update(Request $request, NotificationTemplate $template)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'greeting' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'action_label' => ['required', 'string', 'max:80'],
            'sms_body' => ['nullable', 'string', 'max:500'],
        ]);
        $template->update($data);

        return back()->with('success', 'Đã lưu mẫu thông báo. Các biến {customer}, {booking_code}, {start_time}, {venue} được thay tự động.');
    }
}
