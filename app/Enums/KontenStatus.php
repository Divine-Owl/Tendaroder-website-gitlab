<?php

namespace App\Enums;

/**
 * The content-governance status of concept/09-data-model.md:116.
 *
 * The Web Manager's own writes are live (`disetujui`, ruling R17); the other
 * three values belong to the proposal flow Phase 5/6 builds.
 */
enum KontenStatus: string
{
    case Draf = 'draf';

    case Menunggu = 'menunggu';

    case Disetujui = 'disetujui';

    case Ditolak = 'ditolak';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Draf => ['id' => 'Draf', 'en' => 'Draft'],
            self::Menunggu => ['id' => 'Menunggu', 'en' => 'Pending'],
            self::Disetujui => ['id' => 'Disetujui', 'en' => 'Approved'],
            self::Ditolak => ['id' => 'Ditolak', 'en' => 'Rejected'],
        };
    }
}
