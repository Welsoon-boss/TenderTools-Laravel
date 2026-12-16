<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    public const STATUSES = [
        'new' => 'Новая',
        'in_progress' => 'В работе',
        'completed' => 'Выполнена',
    ];

    protected $fillable = ['title', 'description', 'deadline', 'status'];

    protected $casts = ['deadline' => 'date:Y-m-d'];

    public function scopeOverdue(Builder $query): void
    {
        $query->where('deadline', '<', today()->toDateString())->where('status', '!=', 'completed');
    }

    public function daysLeft(): int
    {
        return (int) today()->diffInDays($this->deadline);
    }

    public function timing(): string
    {
        if ($this->status === 'completed') {
            return 'completed';
        }

        return match ($this->daysLeft() <=> 0) {
            -1 => 'overdue',
            0 => 'today',
            default => 'upcoming',
        };
    }

    public function deadlineLabel(): string
    {
        $days = $this->daysLeft();

        return match ($this->timing()) {
            'completed' => 'Выполнено',
            'overdue' => 'Просрочено на '.abs($days).' дн.',
            'today' => 'Сегодня',
            default => $days === 1 ? 'Завтра' : "Через $days дн.",
        };
    }
}
