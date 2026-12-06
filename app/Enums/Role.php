<?php

namespace App\Enums;

enum Role: string
{
    case Client = 'client';
    case Staff = 'staff';
    case Manager = 'manager';
    case Owner = 'owner';
    case WebManager = 'web_manager';
    // Vendors are records *and* accounts (owner decision 2026-11-09): a
    // vendor reaches its own `/vendor` portal and nothing else.
    case Vendor = 'vendor';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Client => ['id' => 'Klien', 'en' => 'Client'],
            self::Staff => ['id' => 'Staff', 'en' => 'Staff'],
            self::Manager => ['id' => 'Manajer', 'en' => 'Manager'],
            self::Owner => ['id' => 'Pemilik', 'en' => 'Owner'],
            self::WebManager => ['id' => 'Web Manager', 'en' => 'Web Manager'],
            self::Vendor => ['id' => 'Vendor', 'en' => 'Vendor'],
        };
    }
}
