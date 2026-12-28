<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', ['announcements' => Announcement::with('author')->latest()->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
        ]);

        $announcement = Announcement::create($data + ['author_id' => $request->user()->id]);

        $recipients = User::active()->where('role', '!=', 'admin')
            ->when($data['audience'] !== 'all', fn ($q) => $q->where('role', $data['audience']))
            ->get();
        Notification::send($recipients, new AnnouncementPublished($announcement));

        $announcement->forceFill(['recipients_count' => $recipients->count(), 'sent_at' => now()])->save();

        return back()->with('success', "Announcement sent to {$recipients->count()} users.");
    }
}
