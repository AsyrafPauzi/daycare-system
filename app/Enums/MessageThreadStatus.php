<?php

namespace App\Enums;

enum MessageThreadStatus: string
{
    case Open = 'open';
    case Archived = 'archived';
}
