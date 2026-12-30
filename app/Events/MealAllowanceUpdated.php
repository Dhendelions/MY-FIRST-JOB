<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class MealAllowanceUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param array{id: int, name: string, role: string} $editor
     * @param array<int, array<string, mixed>> $changes
     */
    public function __construct(
        public int $workspaceId,
        public int $tableId,
        public string $action,
        public ?int $index,
        public ?string $field,
        public ?string $coord,
        public string $value,
        public string $displayValue,
        public float $tableTotal,
        public int $version,
        public array $editor,
        public string $savedAt,
        public array $changes = [],
    ) {
    }

    public static function editorFromUser(?User $user): array
    {
        return [
            'id' => (int) ($user?->id ?? 0),
            'name' => (string) ($user?->name ?? 'Pengguna'),
            'role' => (string) ($user?->display_role ?? 'Tim'),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel("meal-allowance.workspace.{$this->workspaceId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MealAllowanceUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'workspace_id' => $this->workspaceId,
            'table_id' => $this->tableId,
            'action' => $this->action,
            'index' => $this->index,
            'field' => $this->field,
            'coord' => $this->coord,
            'value' => $this->value,
            'display_value' => $this->displayValue,
            'table_total' => $this->tableTotal,
            'version' => $this->version,
            'editor' => $this->editor,
            'saved_at' => $this->savedAt,
            'changes' => $this->changes,
        ];
    }
}
