<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::latest()->get();
        $unreadCount = $messages->where('is_read', false)->count();
        return view('admin.messages.index', compact('messages', 'unreadCount'));
    }

    public function show(ContactMessage $message)
    {
        if (!$message->is_read) {
            $message->update(['is_read' => true]);
        }

        return view('admin.messages.show', compact('message'));
    }

    public function markAllRead()
    {
        $updated = ContactMessage::where('is_read', false)->update(['is_read' => true]);

        return redirect()->route('admin.messages.index')
            ->with('success', $updated > 0 ? "{$updated} pesan telah ditandai sudah dibaca." : 'Semua pesan sudah dibaca.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();
        return redirect()->route('admin.messages.index')->with('success', 'Pesan berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:contact_messages,id',
        ]);

        ContactMessage::whereIn('id', $request->ids)->delete();

        return response()->json(['success' => true, 'message' => 'Pesan terpilih berhasil dihapus.']);
    }
}
