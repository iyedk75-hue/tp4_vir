<?php

namespace App;

class Task
{
    private int $id;
    private string $title;
    private bool $completed;
    private string $createdAt;

    public function __construct(int $id, string $title, bool $completed = false, string $createdAt = '')
    {
        $this->id = $id;
        $this->title = $title;
        $this->completed = $completed;
        $this->createdAt = $createdAt ?: date('Y-m-d H:i:s');
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function isCompleted(): bool
    {
        return $this->completed;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toggle(): void
    {
        $this->completed = !$this->completed;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'completed' => $this->completed,
            'created_at' => $this->createdAt
        ];
    }
}
