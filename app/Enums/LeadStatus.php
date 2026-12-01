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

    /**
     * Won and lost are final: the lead can't be moved to another installer any more.
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::Won, self::Lost], true);
    }

    /**
     * Statuses a manager may pick on the edit form. Allocation decides between new and allocated,
     * so an unallocated lead stays new, and an allocated lead can't go back to new without unallocating.
     *
     * @return list<self>
     */
    public static function managerOptions(bool $allocated): array
    {
        return $allocated
            ? array_values(array_filter(self::cases(), fn (self $status) => $status !== self::New))
            : [self::New];
    }

    /**
     * Where an installer may move a lead next. Installers only move forward, and only managers
     * set new or allocated (D4). Won, lost and rejected are final for the installer.
     *
     * @return list<self>
     */
    public function installerTransitions(): array
    {
        return match ($this) {
            self::Allocated => [self::Contacted, self::Rejected],
            self::Contacted => [self::Quoted, self::Won, self::Lost, self::Rejected],
            self::Quoted => [self::Won, self::Lost],
            self::New, self::Won, self::Lost, self::Rejected => [],
        };
    }

    /**
     * @return array{value: string, label: string}
     */
    public function toArray(): array
    {
        return ['value' => $this->value, 'label' => $this->label()];
    }
}
