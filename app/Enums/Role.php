<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Owners and editors change cards and columns; viewers only look (and comment). */
    public function canEdit(): bool
    {
        return $this !== self::Viewer;
    }
}
