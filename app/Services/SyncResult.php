<?php

namespace App\Services;

class SyncResult
{
    public function __construct(
        public int $added = 0,
        public int $updated = 0,
        public int $deleted = 0,
        public int $failed = 0,
    ) {}

    public function merge(self $other): self
    {
        return new self(
            $this->added + $other->added,
            $this->updated + $other->updated,
            $this->deleted + $other->deleted,
            $this->failed + $other->failed,
        );
    }

    public function hasChanges(): bool
    {
        return $this->added + $this->updated + $this->deleted > 0;
    }

    public function summary(): string
    {
        $text = $this->hasChanges()
            ? "{$this->added} episode ditambahkan, {$this->updated} diperbarui, {$this->deleted} dihapus."
            : 'Tidak ada perubahan episode.';

        return $this->failed ? "{$text} {$this->failed} playlist tidak bisa dibaca." : $text;
    }
}
