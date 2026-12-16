<?php

namespace Tests\Feature;

use App\Livewire\Tender\DeadlineTracker;
use App\Livewire\Tender\ProfitCalculator;
use App\Models\Task;
use Database\Seeders\TaskSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class DeadlineTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-03-10 23:59:58', 'Europe/Moscow'));
    }

    private function task(string $title, int $days = 0, string $status = 'new'): Task
    {
        return Task::create(['title' => $title, 'deadline' => today()->addDays($days), 'status' => $status]);
    }

    public function test_dashboard_renders_both_components_in_isolation(): void
    {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('Europe/Moscow', config('app.timezone'));
        $this->get('/')->assertOk()->assertSee('TenderTools')
            ->assertSeeLivewire(ProfitCalculator::class)->assertSeeLivewire(DeadlineTracker::class)
            ->assertSee('135 000,00 ₽')->assertSee('Здесь появятся добавленные задачи');
    }

    public function test_add_past_task_and_reload(): void
    {
        Livewire::test(DeadlineTracker::class)->call('openForm')
            ->set('title', '  Отправить заявку  ')->set('deadline', '2026-03-09')
            ->call('addTask')->assertHasNoErrors()->assertSet('formOpen', false)
            ->assertSet('stats.overdue', 1)->assertSee('Просрочено на 1 дн.');
        $this->assertDatabaseHas('tasks', ['title' => 'Отправить заявку', 'status' => 'new']);
        $this->get('/')->assertSee('Отправить заявку');
    }

    public function test_public_demo_has_a_distinct_footer_and_task_limit(): void
    {
        $this->get('/')->assertSee('Данные задач хранятся на этом компьютере')->assertDontSee('class="date"', false);
        config(['app.demo' => true]);
        $this->get('/')->assertSee('Общая временная база задач')->assertDontSee('на этом компьютере')
            ->assertDontSee('Открытая демоверсия')->assertDontSee('class="date"', false);
        Task::insert(array_fill(0, 100, ['title' => 'Пример', 'deadline' => '2026-03-10']));
        $component = Livewire::test(DeadlineTracker::class)
            ->set('title', 'Дополнительная задача')->set('deadline', '2026-03-10')
            ->call('addTask')->assertHasErrors('task')->assertSee('до 100 задач');
        $this->assertDatabaseCount('tasks', 100);
        config(['app.demo' => false]);
        $component->call('addTask')->assertHasNoErrors();
        $this->assertDatabaseCount('tasks', 101);
    }

    public function test_invalid_form_is_rejected(): void
    {
        Livewire::test(DeadlineTracker::class)->call('addTask')
            ->assertHasErrors(['title' => 'required', 'deadline' => 'required'])->assertSee('Введите название')
            ->set('title', '   ')->set('deadline', '2026-02-29')->set('status', 'overdue')
            ->call('addTask')->assertHasErrors(['title', 'deadline', 'status'])->assertSee('Выберите допустимый статус')
            ->set('title', str_repeat('Я', 151))->set('description', str_repeat('ю', 2001))
            ->call('addTask')->assertHasErrors(['title' => 'max', 'description' => 'max']);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_edit_cancel_change_status_and_delete(): void
    {
        $id = $this->task('Заказ', -2)->id;
        Livewire::test(DeadlineTracker::class)->call('editTask', $id)
            ->assertSet('deadline', '2026-03-08')->set('title', 'Черновик')
            ->call('resetForm')->assertSet('editingTaskId', null)
            ->call('editTask', $id)->assertSet('title', 'Заказ')
            ->set('title', 'Новый заказ')->set('description', 'Важная поставка')
            ->set('deadline', '2026-03-09')->set('status', 'in_progress')->call('updateTask')
            ->assertHasNoErrors()->assertSet('stats.in_progress', 1)->assertSet('stats.overdue', 1)
            ->assertSee('Новый заказ')->assertSee('Важная поставка')
            ->call('updateStatus', $id, 'completed')->assertSet('stats.overdue', 0)
            ->assertSet('stats.completed', 1)->assertSet('stats.in_progress', 0)
            ->call('deleteTask', $id)->assertSet('stats.all', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_missing_ids_and_forged_status(): void
    {
        $task = $this->task('Не изменять');
        foreach (['editTask', 'deleteTask', 'updateStatus'] as $method) {
            Livewire::test(DeadlineTracker::class)->call($method, 999, 'new')->assertHasErrors('task');
        }
        Livewire::test(DeadlineTracker::class)->call('updateStatus', $task->id, 'overdue')->assertHasErrors('task');
        Livewire::test(DeadlineTracker::class)->call('deleteTask', [$task->id])->assertHasErrors('task');
        $this->assertSame('new', $task->fresh()->status);
        $editor = Livewire::test(DeadlineTracker::class)->call('editTask', $task->id);
        $task->delete();
        $editor->call('updateTask')->assertHasErrors('task');
    }

    public function test_case_insensitive_search_and_filters_keep_global_counts(): void
    {
        $this->task('Проверить оплату', -2)->update(['description' => 'Сверить выписку']);
        $this->task('Закрыть контракт', -1, 'completed');
        $this->task('Поставка', 1, 'in_progress');
        Livewire::test(DeadlineTracker::class)
            ->set('search', 'ОПЛАТУ')->assertSee('Проверить оплату')->assertDontSee('Закрыть контракт')
            ->set('search', 'ВЫПИСКУ')->assertSee('Проверить оплату')->assertDontSee('Поставка')
            ->set('search', '')->call('setFilter', 'completed')->assertSee('Закрыть контракт')->assertDontSee('Поставка')
            ->call('setFilter', 'in_progress')->assertSee('Поставка')->assertDontSee('Закрыть контракт')
            ->call('setFilter', 'new')->assertSee('Проверить оплату')->assertDontSee('Поставка')
            ->call('setFilter', 'overdue')->assertSee('Проверить оплату')->assertDontSee('Закрыть контракт')
            ->assertSet('stats', ['all' => 3, 'new' => 1, 'in_progress' => 1, 'completed' => 1, 'overdue' => 1])
            ->call('setFilter', 'invalid')->assertSet('filter', 'overdue');
    }

    public function test_sorting_in_both_directions(): void
    {
        $this->task('Позже', 3);
        $this->task('Раньше', 1);
        Livewire::test(DeadlineTracker::class)->assertSeeHtmlInOrder(['Раньше', 'Позже'])
            ->call('toggleSort')->assertSeeHtmlInOrder(['Позже', 'Раньше'])
            ->set('sortDirection', 'bad')->assertSeeHtmlInOrder(['Раньше', 'Позже']);
    }

    public function test_overdue_at_moscow_midnight_excludes_completed(): void
    {
        $task = $this->task('Срочно');
        $this->task('Готово', -3, 'completed');
        $this->assertSame('today', $task->timing());
        $component = Livewire::test(DeadlineTracker::class)->assertSet('stats.overdue', 0)->assertSee('Сегодня');
        $this->travel(3)->seconds();
        $this->assertSame('overdue', $task->timing());
        $component->call('setFilter', 'overdue')->assertSet('stats.overdue', 1)->assertSee('Срочно')->assertDontSee('Готово');
    }

    public function test_repeated_seeding_does_not_duplicate_or_overwrite_tasks(): void
    {
        $mine = $this->task('Собственная задача');
        $this->seed(TaskSeeder::class);
        $demo = Task::where('title', 'Подписать государственный контракт')->firstOrFail();
        $demo->update(['status' => 'completed']);
        $this->seed(TaskSeeder::class);
        $this->assertDatabaseCount('tasks', 7);
        $this->assertModelExists($mine);
        $this->assertSame('completed', $demo->fresh()->status);
    }

    public function test_client_cannot_replace_the_editing_id(): void
    {
        $task = $this->task('Исходная');
        $other = $this->task('Вторая');
        $editor = Livewire::test(DeadlineTracker::class)->call('editTask', $task->id);
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $editor->set('editingTaskId', $other->id);
    }

    public function test_user_text_is_escaped_and_exact_length_limits_are_allowed(): void
    {
        $title = str_repeat('Я', 150);
        $description = '<b>'.str_repeat('а', 1993).'</b>';
        Livewire::test(DeadlineTracker::class)
            ->set('title', $title)->set('description', $description)
            ->set('deadline', '2026-03-10')->call('addTask')->assertHasNoErrors()
            ->assertSee($title)->assertSee($description)->assertDontSeeHtml($description);
    }
}
