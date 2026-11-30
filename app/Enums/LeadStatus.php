<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Allocated = 'allocated';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Allocated => 'Allocated',
            self::Contacted => 'Contacted',
            self::Quoted => 'Quoted',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Rejected => 'Rejected',
        };
    }
}
