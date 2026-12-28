<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class PayrollPeriodUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param array<int, array<string, mixed>> $appliedChanges
     * @param array<string, int> $versions
     * @param array{id: int, name: string, role: string} $editor
     */
    public function __construct(
        public int $periodId,
        public string $tab,
        public string $action,
        public array $appliedChanges,
        public array $versions,
        public array $editor,
        public string $savedAt,
    ) {
    }

    public static function editorFromUser(?User $user): array
    {
        return [
            'id' => (int) ($user?->id ?? 0),
            'name' => (string) ($user?->name ?? 'Owner'),
            'role' => (string) ($user?->display_role ?? 'Owner'),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel("payroll.period.{$this->periodId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'PayrollPeriodUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'period_id' => $this->periodId,
            'tab' => $this->tab,
            'action' => $this->action,
            'applied_changes' => $this->appliedChanges,
            'versions' => $this->versions,
            'editor' => $this->editor,
            'saved_at' => $this->savedAt,
        ];
    }
}
