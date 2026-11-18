<?php

namespace App\Enums;

enum CallerStatus: string
{
    case Waiting = 'waiting';     // hangt aan de lijn in Luci Live, nog niet ingepland
    case Scheduled = 'scheduled'; // staat in de rundown
    case OnAir = 'on_air';
    case Done = 'done';
}
