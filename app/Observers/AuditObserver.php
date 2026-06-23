<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    // Kolom teknis yang tidak perlu diaudit
    protected array $exclude = [
        'created_at', 'updated_at', 'created_by', 'updated_by',
    ];

    public function created(Model $model): void
    {
        $this->record($model, 'created', [], $this->filter($model->getAttributes()));
    }

    public function updating(Model $model): void
    {
        $dirty = $model->getDirty();
        $old   = array_intersect_key($model->getOriginal(), $dirty);

        $this->record($model, 'updated', $this->filter($old), $this->filter($dirty));
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', $this->filter($model->getAttributes()), []);
    }

    private function record(Model $model, string $event, array $old, array $new): void
    {
        // Aman dipanggil dari CLI/scheduler (jwt_user = null)
        $user = rescue(fn () => request()->attributes->get('jwt_user'), null, false);

        AuditLog::create([
            'user_id'    => $user['id'] ?? null,
            'action'     => strtolower(class_basename($model)) . '.' . $event,
            'model_type' => get_class($model),
            'model_id'   => $model->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => rescue(fn () => request()->ip(), null, false),
            'created_at' => now(),
        ]);
    }

    private function filter(array $attributes): array
    {
        return array_diff_key($attributes, array_flip($this->exclude));
    }
}
