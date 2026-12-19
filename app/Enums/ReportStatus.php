<?php

namespace App\Enums;

enum ReportStatus: string
{
    case pending = 'pending';
    case reviewing = 'reviewing';
    case resolved = 'resolved';
    case rejected = 'rejected';
}
