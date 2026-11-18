<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Planned = 'planned';
    case Live = 'live';
    case Done = 'done';
    case Skipped = 'skipped';
}
