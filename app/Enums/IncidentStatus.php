<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case ParentNotified = 'parent_notified';
    case Acknowledged = 'acknowledged';
    case Closed = 'closed';
}
