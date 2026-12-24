<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $fillable = ['user_id', 'titulo', 'total_mensajes'];

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'session_id')->orderBy('created_at');
    }

    /** Devuelve los últimos N mensajes como array para el historial de Claude */
    public function getHistorialParaClaude(int $limit = 6): array
    {
        return $this->messages()
            ->where(fn($q) => $q->whereNull('feedback')->orWhere('feedback', '!=', 'down'))
            ->latest()
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn($m) => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->values()
            ->toArray();
    }
}
