<?php

namespace App\Livewire\Tender;

use App\Models\Task;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DeadlineTracker extends Component
{
    public $title = '';

    public $description = '';

    public $deadline = '';

    public $status = 'new';

    public $search = '';

    public $sortDirection = 'asc';

    #[Locked]
    public string $filter = 'all';

    #[Locked]
    public ?int $editingTaskId = null;

    #[Locked]
    public bool $formOpen = false;

    private function taskData(): array
    {
        foreach (['title', 'description'] as $field) {
            if (is_string($this->$field)) {
                $this->$field = trim($this->$field);
            }
        }

        return $this->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'deadline' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'status' => ['required', 'string', Rule::in(array_keys(Task::STATUSES))],
        ], [
            'title.required' => 'Введите название задачи.',
            'title.max' => 'Допустимо не более 150 символов.',
            'description.max' => 'Допустимо не более 2000 символов.',
            'deadline.required' => 'Укажите крайний срок.',
            'deadline.date_format' => 'Укажите корректную дату.',
            'deadline.after_or_equal' => 'Укажите корректную дату.',
            'status.*' => 'Выберите допустимый статус.',
            '*.string' => 'Введите текст.',
        ]);
    }

    private function findTask($id): Task
    {
        if ((is_int($id) || is_string($id)) && preg_match('/^[1-9]\d{0,18}$/D', (string) $id)) {
            $task = Task::find($id);
            if ($task) {
                return $task;
            }
        }

        throw ValidationException::withMessages(['task' => 'Задача не найдена. Возможно, её уже удалили.']);
    }

    public function openForm(): void
    {
        $this->resetForm();
        $this->formOpen = true;
    }

    public function resetForm(): void
    {
        $this->reset('title', 'description', 'deadline', 'status', 'editingTaskId', 'formOpen');
        $this->resetValidation();
    }

    public function addTask(): void
    {
        $this->formOpen = true;
        if (config('app.demo') && Task::count() >= 100) {
            throw ValidationException::withMessages(['task' => 'В демоверсии можно хранить до 100 задач. Удалите ненужную задачу.']);
        }

        Task::create($this->taskData());
        $this->resetForm();
        $this->reset('filter', 'search');
    }

    public function editTask($id): void
    {
        $task = $this->findTask($id);
        $this->openForm();
        $this->editingTaskId = $task->id;
        $this->title = $task->title;
        $this->description = $task->description ?? '';
        $this->deadline = $task->deadline->toDateString();
        $this->status = $task->status;
    }

    public function updateTask(): void
    {
        $this->findTask($this->editingTaskId)->update($this->taskData());
        $this->resetForm();
    }

    public function updateStatus($id, $status): void
    {
        $task = $this->findTask($id);
        if (! is_string($status) || ! isset(Task::STATUSES[$status])) {
            throw ValidationException::withMessages(['task' => 'Выберите допустимый статус.']);
        }

        $task->update(['status' => $status]);
        if ($this->editingTaskId === $task->id) {
            $this->status = $status;
        }
        $this->resetValidation('task');
    }

    public function deleteTask($id): void
    {
        $task = $this->findTask($id);
        $task->delete();
        if ($this->editingTaskId === $task->id) {
            $this->resetForm();
        }
        $this->resetValidation('task');
    }

    public function setFilter($filter): void
    {
        if (is_string($filter) && in_array($filter, ['all', 'overdue', ...array_keys(Task::STATUSES)], true)) {
            $this->filter = $filter;
        }
    }

    public function toggleSort(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    }

    #[Computed]
    public function stats(): array
    {
        $counts = Task::selectRaw('status, count(*) as amount')->groupBy('status')->pluck('amount', 'status');

        return [
            'all' => $counts->sum(),
            'new' => $counts->get('new', 0),
            'in_progress' => $counts->get('in_progress', 0),
            'completed' => $counts->get('completed', 0),
            'overdue' => Task::overdue()->count(),
        ];
    }

    #[Computed]
    public function tasks()
    {
        $query = Task::query();
        if ($this->filter === 'overdue') {
            $query->overdue();
        } elseif ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        $tasks = $query->orderBy('deadline', $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->orderBy('id')->get();

        // SQLite LIKE не учитывает регистр кириллицы. Для локального списка используем mbstring.
        $search = is_string($this->search) ? trim($this->search) : '';

        return $search === '' ? $tasks : $tasks->filter(fn (Task $task) => mb_stripos($task->title, $search) !== false || mb_stripos($task->description ?? '', $search) !== false
        );
    }

    public function render()
    {
        return view('livewire.tender.deadline-tracker', ['statuses' => Task::STATUSES]);
    }
}
