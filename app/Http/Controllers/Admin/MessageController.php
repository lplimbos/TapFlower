<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Inbox for "Avisar al gerente" messages: read, contact the diner, mark as handled. */
class MessageController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $filter = $request->query('ver') === 'todos' ? 'todos' : 'pendientes';
        $base = ManagerMessage::where('restaurant_id', $restaurant->id);

        return view('admin.messages', [
            'restaurant' => $restaurant,
            'filter' => $filter,
            'messages' => (clone $base)->when($filter === 'pendientes', fn ($q) => $q->whereNull('handled_at'))
                ->with(['branch', 'waiter'])->latest()->paginate(30)->withQueryString(),
            'pending' => (clone $base)->whereNull('handled_at')->count(),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant, ManagerMessage $message)
    {
        abort_unless((int) $message->restaurant_id === (int) $restaurant->id, 404);
        $data = $request->validate(['handled' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:500']], [], ['note' => 'nota']);

        $message->update([
            'handled_at' => $request->boolean('handled') ? ($message->handled_at ?? now()) : null,
            'handled_note' => trim((string) ($data['note'] ?? '')) ?: null,
        ]);

        return back()->with('status', $message->handled_at ? 'Mensaje marcado como atendido.' : 'Mensaje marcado como pendiente.');
    }
}
