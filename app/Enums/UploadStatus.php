<?php

namespace App\Enums;

enum UploadStatus: string
{
    case Pending = 'pending';
    case Complete = 'complete';
    case Failed = 'failed';
}
