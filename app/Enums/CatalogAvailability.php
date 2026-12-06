<?php

namespace App\Enums;

/**
 * The catalogue item's availability (concept/pages/catalogue.md:17).
 *
 * The three states the specification names. The value is a recorded fact, not
 * a stock count: the concept has no stock module, so the proposer states the
 * availability and the Owner approves it together with the row.
 *
 * The enum carries **no tone**: the availability chip is a hairline chip that
 * carries its own text, and colour may never be the only signal
 * (concept/11-ui-visual-direction.md:263-265). A view that wants a tone reads
 * it from the specification, not from here.
 */
enum CatalogAvailability: string
{
    case Tersedia = 'Tersedia';

    case Terbatas = 'Terbatas';

    case Habis = 'Habis';

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * The stored value is already the specification's own word, and the
     * English companion lets an English UI render the same chip.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return match ($this) {
            self::Tersedia => ['id' => 'Tersedia', 'en' => 'Available'],
            self::Terbatas => ['id' => 'Terbatas', 'en' => 'Limited'],
            self::Habis => ['id' => 'Habis', 'en' => 'Out of stock'],
        };
    }
}
