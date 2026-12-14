<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\PollResponse;
use App\Support\AuditContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Централизованная запись изменений моделей в журнал действий.
 * Подключается к моделям атрибутом #[ObservedBy(AuditObserver::class)].
 *
 * В журнал попадают только изменившиеся поля: при создании — новые значения,
 * при изменении — старые и новые значения изменённых полей, при удалении — старые.
 */
class AuditObserver
{
    /**
     * Служебные и секретные поля в журнал не пишутся.
     */
    private const IGNORED_FIELDS = ['created_at', 'updated_at', 'password', 'remember_token', 'token_hash'];

    public function __construct(private AuditContext $context) {}

    public function created(Model $model): void
    {
        // Прохождение создаёт анонимный участник — это не действие в админ-панели.
        if ($model instanceof PollResponse) {
            return;
        }

        $this->record($model, AuditLog::ACTION_CREATED, null, $this->filter($model, $model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = $this->filter($model, $model->getChanges());
        if ($changes === []) {
            return;
        }

        // В событии updated getOriginal() ещё содержит значения до сохранения.
        $old = array_intersect_key($this->filter($model, $model->getRawOriginal()), $changes);

        $this->record($model, AuditLog::ACTION_UPDATED, $old, $changes);
    }

    public function deleted(Model $model): void
    {
        $softDeleted = in_array(SoftDeletes::class, class_uses_recursive($model), true) && ! $model->isForceDeleting();

        $old = $this->filter($model, $model->getRawOriginal());
        if ($softDeleted) {
            // К этому моменту SoftDeletes уже записал новое deleted_at и в original.
            unset($old['deleted_at']);
        }

        $this->record(
            $model,
            AuditLog::ACTION_DELETED,
            $old,
            $softDeleted ? ['deleted_at' => $model->getAttributes()['deleted_at'] ?? null] : null,
        );
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function record(Model $model, string $action, ?array $old, ?array $new): void
    {
        $actor = $this->context->actor();
        if ($actor === null) {
            return;
        }

        $log = new AuditLog;
        $log->forceFill([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => class_basename($model),
            'entity_id' => $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $this->context->ipAddress(),
            'created_at' => now(),
        ])->save();
    }

    /**
     * Убирает служебные поля и приводит логические поля к bool: из БД они приходят
     * числами 0/1, а новые значения — уже true/false; в журнале обе стороны одинаковые.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filter(Model $model, array $values): array
    {
        $values = array_diff_key($values, array_flip(self::IGNORED_FIELDS));

        foreach ($values as $key => $value) {
            if ($value !== null && $model->hasCast($key, ['bool', 'boolean'])) {
                $values[$key] = (bool) $value;
            }
        }

        return $values;
    }
}
