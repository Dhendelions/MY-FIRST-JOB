<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class AnalisaStructureUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param array{id: int, name: string, role: string} $editor
     */
    public function __construct(
        public int $sheetId,
        public string $action,
        public string $detail,
        public array $editor,
        public string $savedAt,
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
            new PresenceChannel("analisa.sheet.{$this->sheetId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'AnalisaStructureUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'sheet_id' => $this->sheetId,
            'action' => $this->action,
            'detail' => $this->detail,
            'editor' => $this->editor,
            'saved_at' => $this->savedAt,
        ];
    }
}
