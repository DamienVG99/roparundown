<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Uploading = 'uploading'; // nog niet alle bestanden binnen
    case New = 'new';             // compleet, nog niet bekeken
    case Reviewed = 'reviewed';
    case Scheduled = 'scheduled'; // staat in de rundown
    case Archived = 'archived';
}
