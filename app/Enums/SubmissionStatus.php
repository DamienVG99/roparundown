<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Uploading = 'uploading'; // nog niet alle bestanden binnen
    case New = 'new';             // compleet, nog niet bekeken
    case Reviewed = 'reviewed';
    case Scheduled = 'scheduled'; // staat in de rundown
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Uploading => 'Wordt geüpload',
            self::New => 'Binnen',
            self::Reviewed => 'Beoordeeld',
            self::Scheduled => 'In de rundown',
            self::Archived => 'Gearchiveerd',
        };
    }
}
