<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class AnalisaCellSaved implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param array<string, array<string, mixed>> $changedCells
     * @param array{id: int, name: string, role: string} $editor
     */
    public function __construct(
        public int $sheetId,
        public string $coord,
        public int $rowId,
        public int $colId,
        public string $val,
        public string $formula,
        public string $display,
        public int $version,
        public array $changedCells,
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
        return 'AnalisaCellSaved';
    }

    public function broadcastWith(): array
    {
        return [
            'sheet_id' => $this->sheetId,
            'coord' => $this->coord,
            'row_id' => $this->rowId,
            'col_id' => $this->colId,
            'val' => $this->val,
            'formula' => $this->formula,
            'display' => $this->display,
            'version' => $this->version,
            'changed_cells' => $this->changedCells,
            'editor' => $this->editor,
            'saved_at' => $this->savedAt,
        ];
    }
}
