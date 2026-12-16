<section id="deadlines" aria-labelledby="tracker-title">
    <div class="heading">
        <h2 id="tracker-title">Тендерные сроки</h2>
        <button class="primary" wire:click="openForm" @disabled($formOpen && !$editingTaskId)><x-icon name="plus"/> Добавить задачу</button>
    </div>

    <div class="stats" role="group" aria-label="Фильтр задач">
        @foreach (['all' => ['Всего задач', 'tasks'], 'new' => ['Новые', 'new'], 'in_progress' => ['В работе', 'clock'], 'completed' => ['Выполненные', 'check'], 'overdue' => ['Просроченные', 'warning']] as $key => [$label, $icon])
            <button wire:key="filter-{{ $key }}" class="panel stat {{ $key }}" wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}">
                <span class="badge"><x-icon :name="$icon"/></span>
                <span>{{ $label }}<b>{{ $this->stats[$key] }}</b></span>
            </button>
        @endforeach
    </div>

    @if ($formOpen)
        <form class="panel editor" wire:key="editor-{{ $editingTaskId ?? 'new' }}"
              wire:submit="{{ $editingTaskId ? 'updateTask' : 'addTask' }}" novalidate
              x-init="$nextTick(() => { $refs.title.focus({ preventScroll: true }); $el.scrollIntoView({block: 'nearest'}) })">
            <div class="heading">
                <h3>{{ $editingTaskId ? 'Редактирование задачи' : 'Новая задача' }}</h3>
                <button type="button" class="action" aria-label="Закрыть" wire:click="resetForm"><x-icon name="close"/></button>
            </div>
            <div class="editor-grid">
                <label>Название задачи
                    <input x-ref="title" wire:model="title" maxlength="150" required placeholder="Что нужно сделать?">
                    @error('title') <small class="error">{{ $message }}</small> @enderror
                </label>
                <label>Крайний срок
                    <input type="date" wire:model="deadline" required>
                    @error('deadline') <small class="error">{{ $message }}</small> @enderror
                </label>
                <label>Статус
                    <select wire:model="status">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <small class="error">{{ $message }}</small> @enderror
                </label>
                <label class="wide">Описание
                    <textarea wire:model="description" rows="2" maxlength="2000" placeholder="Необязательно"></textarea>
                    @error('description') <small class="error">{{ $message }}</small> @enderror
                </label>
            </div>
            <div class="buttons">
                <button type="button" class="secondary" wire:click="resetForm">Отмена</button>
                <button class="primary" type="submit" wire:loading.attr="disabled">{{ $editingTaskId ? 'Сохранить изменения' : 'Создать задачу' }}</button>
            </div>
        </form>
    @endif
    @error('task') <p role="alert" class="error">{{ $message }}</p> @enderror

    <div class="panel list">
        <div class="toolbar">
            <label class="search">
                <x-icon name="search"/>
                <input type="search" aria-label="Поиск задач" placeholder="Поиск по названию и описанию" wire:model.live.debounce.300ms="search">
            </label>
            <span class="busy" wire:loading>Обновление…</span>
            <button class="secondary" wire:click="toggleSort" title="Изменить порядок сортировки">
                <x-icon name="sort" :class="$sortDirection === 'desc' ? 'reverse' : ''"/>
                {{ $sortDirection === 'desc' ? 'Сначала поздние' : 'Сначала ближайшие' }}
            </button>
        </div>
        <table aria-label="Список тендерных задач">
            <thead>
                <tr><th>Задача</th><th aria-sort="{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}">Крайний срок</th><th>Статус</th><th>Действия</th></tr>
            </thead>
            <tbody>
            @forelse ($this->tasks as $task)
                <tr wire:key="task-{{ $task->id }}" class="{{ $task->timing() }}">
                    <td><strong>{{ $task->title }}</strong>
                        @if ($task->description)<p>{{ $task->description }}</p>@endif
                    </td>
                    <td class="due"><time datetime="{{ $task->deadline->toDateString() }}">{{ $task->deadline->format('d.m.Y') }}</time>
                        <small>{{ $task->deadlineLabel() }}</small>
                    </td>
                    <td>
                        <select class="status {{ $task->status }}" aria-label="Статус задачи «{{ $task->title }}»"
                                wire:key="status-{{ $task->id }}-{{ $task->status }}"
                                wire:change="updateStatus({{ $task->id }}, $event.target.value)">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <div class="buttons">
                            <button class="action" title="Редактировать" aria-label="Редактировать «{{ $task->title }}»" wire:click="editTask({{ $task->id }})"><x-icon name="edit"/></button>
                            <button class="action delete" title="Удалить" aria-label="Удалить «{{ $task->title }}»" wire:click="deleteTask({{ $task->id }})"
                                    wire:confirm="Удалить задачу? Это действие нельзя отменить."><x-icon name="trash"/></button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">{{ $this->stats['all'] ? 'Задач не найдено. Измените поиск или фильтр.' : 'Здесь появятся добавленные задачи.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
