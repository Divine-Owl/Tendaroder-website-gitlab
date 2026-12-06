<?php

namespace Tests\Feature\Public;

use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The tent calculator page — the form, the estimate the query describes, and
 * the way it fails.
 *
 * An estimate is shareable, so these tests pin the query string as the whole
 * input: no session, no POST, and no PHP warning on a query nobody typed by
 * hand.
 */
class CalculatorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tenda Roder Konvensional as the preview catalogue holds it: Rp45.000/m²
     * over four sizes.
     */
    private function konvensional(): CatalogItem
    {
        $item = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Roder Konvensional',
            'slug' => 'paket-konvensional',
            'harga_m2' => 45_000,
        ]);

        foreach ([['4×6', 1_080_000], ['6×8', 2_160_000], ['8×15', 5_400_000], ['10×20', 9_000_000]] as [$tier, $harga]) {
            CatalogPackage::factory()->size($tier, $harga)->create(['catalog_item_id' => $item->id]);
        }

        return $item;
    }

    #[Test]
    public function a_guest_sees_the_calculator(): void
    {
        $this->konvensional();

        $response = $this->get('/kalkulator');

        $response->assertOk();
        $response->assertSee('Kalkulator tenda');
        $response->assertSee('<form', false);
        $response->assertSee('Tenda Roder Konvensional');
        $response->assertSee('Rp45.000', false);
    }

    #[Test]
    public function without_inputs_it_shows_the_form_and_no_result(): void
    {
        $this->konvensional();

        $response = $this->get('/kalkulator');

        $response->assertOk();

        // The form's own fields are there…
        $response->assertSee('Jumlah tamu');
        $response->assertSee('Berdiri / Standing reception');
        $response->assertSee('Banquet');
        $response->assertSee('Booth expo');

        // …and the result panel invites a headcount instead of answering.
        $response->assertSee('Masukkan jumlah tamu');
        $response->assertDontSee('Perkiraan biaya');
        $response->assertDontSee('Lanjut ke pemesanan');
    }

    #[Test]
    public function a_query_with_all_three_inputs_carries_the_estimate(): void
    {
        $this->konvensional();

        $response = $this->get('/kalkulator?tamu=300&tata_letak=banquet&tenda=paket-konvensional');

        $response->assertOk();

        $html = (string) $response->getContent();

        // 300 banquet guests = 540 m², past the largest tier, so the size is a
        // custom 10 × 54 m at Rp45.000/m².
        $this->assertMatchesRegularExpression('/font-display text-\[64px\][^>]*>540</', $html);
        $this->assertTrue(str_contains($html, '10 × 54 m'), 'The suggested size is missing.');
        $this->assertTrue(str_contains($html, '(ukuran khusus)'), 'The custom-size note is missing.');
        $this->assertTrue(str_contains($html, 'Rp24.300.000'), 'The estimated price is missing.');
        $this->assertTrue(str_contains($html, 'Rp81.000'), 'The per-guest price is missing.');

        // The assumptions the visitor can check.
        $this->assertTrue(str_contains($html, '±1,8 m² per tamu'), 'The density assumption is missing.');
        $this->assertTrue(str_contains($html, '24 m²'), 'The minimum-area assumption is missing.');

        // The booking link carries the tent the visitor chose, and the
        // consultation link is the other way out.
        $this->assertTrue(str_contains($html, route('booking', ['item' => 'paket-konvensional'])), 'The booking link is missing.');
        $this->assertTrue(str_contains($html, route('consultation.create')), 'The consultation link is missing.');
    }

    #[Test]
    public function a_listed_size_is_suggested_when_one_fits(): void
    {
        $this->konvensional();

        // 13 × 1,8 = 23,4 → 24 m², exactly the smallest rentable tent, so the
        // estimate answers with the listed 4 × 6 at its catalogue price.
        $response = $this->get('/kalkulator?tamu=13&tata_letak=banquet&tenda=paket-konvensional');

        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertTrue(str_contains($html, '4 × 6 m'), 'The listed size is missing.');
        $this->assertTrue(str_contains($html, 'Rp1.080.000'));
        $this->assertFalse(str_contains($html, '(ukuran khusus)'));
    }

    #[Test]
    public function a_modular_tent_is_quoted_in_whole_bays(): void
    {
        $serut = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Roder Serut',
            'slug' => 'paket-serut',
            'harga_m2' => 55_000,
        ]);

        CatalogPackage::factory()->size('12×12', 7_920_000)->create(['catalog_item_id' => $serut->id]);

        // 150 banquet guests = 270 m². Serut cannot be cut to 12 × 23, so the
        // page answers with two bays — quoted as what gets stacked.
        $html = (string) $this->get('/kalkulator?tamu=150&tata_letak=banquet&tenda=paket-serut')
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($html, '2 × 12 × 12 m'), 'The bay multiple is missing.');
        $this->assertTrue(str_contains($html, 'Rp15.840.000'), 'The bay price is missing.');
        $this->assertTrue(str_contains($html, '12 × 12 m'), 'The bay assumption row is missing.');
    }

    #[Test]
    public function a_modular_tent_that_matches_a_listed_bay_is_not_called_custom(): void
    {
        $transparan = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Roder Transparan',
            'slug' => 'paket-transparan',
            'harga_m2' => 80_000,
        ]);

        CatalogPackage::factory()->size('10×10', 8_000_000)->create(['catalog_item_id' => $transparan->id]);
        CatalogPackage::factory()->size('10×20', 16_000_000)->create(['catalog_item_id' => $transparan->id]);

        // 100 banquet guests = 180 m² → two 10-metre bays = the listed 10 × 20.
        $html = (string) $this->get('/kalkulator?tamu=100&tata_letak=banquet&tenda=paket-transparan')
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($html, '10 × 20 m'), 'The listed bay size is missing.');
        $this->assertTrue(str_contains($html, 'Rp16.000.000'), 'The listed bay price is missing.');
        $this->assertFalse(str_contains($html, '(ukuran khusus)'), 'A listed bay must not read as custom.');

        // 150 guests = 270 m² → a 30-metre row, quoted as one 20-metre bay plus
        // one 10-metre bay rather than three 10-metre bays.
        $wider = (string) $this->get('/kalkulator?tamu=150&tata_letak=banquet&tenda=paket-transparan')
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($wider, '10 × 20 m + 10 × 10 m'), 'The two-size bay stack is missing.');
        $this->assertTrue(str_contains($wider, 'Rp24.000.000'), 'The stacked bay price is missing.');
    }

    #[Test]
    public function each_tent_type_states_how_its_size_grows(): void
    {
        // Konvensional is cut to order above the 4×6 floor.
        $this->konvensional();

        // Serut and Transparan are one original size, multiplied.
        $serut = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Roder Serut',
            'slug' => 'paket-serut',
            'harga_m2' => 55_000,
        ]);
        CatalogPackage::factory()->size('12×12', 7_920_000)->create(['catalog_item_id' => $serut->id]);

        $transparan = CatalogItem::factory()->approved()->withoutPackages()->create([
            'nama' => 'Tenda Roder Transparan',
            'slug' => 'paket-transparan',
            'harga_m2' => 80_000,
        ]);
        CatalogPackage::factory()->size('10×10', 8_000_000)->create(['catalog_item_id' => $transparan->id]);
        CatalogPackage::factory()->size('10×20', 16_000_000)->create(['catalog_item_id' => $transparan->id]);

        $html = (string) $this->get('/kalkulator')->assertOk()->getContent();

        $this->assertTrue(str_contains($html, 'Ukuran bebas, minimal 4 × 6 m.'), 'The free-form note is missing.');
        $this->assertTrue(str_contains($html, 'Satu ukuran asli 12 × 12 m; ukuran lebih besar adalah kelipatannya.'), 'The Serut note is missing.');

        // Transparan lists two sizes, so it names both and the step that
        // continues them — it must not claim a single original size.
        $this->assertTrue(
            str_contains($html, 'Ukuran mengikuti kelipatan bay 10 × 10 m — 10 × 10 m, 10 × 20 m, dan seterusnya.'),
            'The Transparan note is missing.',
        );
        $this->assertFalse(str_contains($html, 'Satu ukuran asli 10 × 10 m'), 'Transparan must not claim one size.');
    }

    #[Test]
    public function an_invalid_query_answers_200_with_no_estimate(): void
    {
        $this->konvensional();

        $queries = [
            '?tamu=abc&tata_letak=banquet&tenda=paket-konvensional',
            '?tamu=100&tata_letak=teater&tenda=paket-konvensional',
            '?tamu=100&tata_letak=banquet&tenda=tenda-yang-tidak-ada',
            '?tamu=&tata_letak=&tenda=',
            '?tamu[]=100&tata_letak=banquet&tenda=paket-konvensional',
            '?tamu=9000&tata_letak=banquet&tenda=paket-konvensional',
            '?tamu=-4&tata_letak=banquet&tenda=paket-konvensional',
            '?tamu=100&tata_letak=banquet',
        ];

        foreach ($queries as $query) {
            $response = $this->get('/kalkulator'.$query);

            $response->assertOk();
            $response->assertDontSee('Perkiraan biaya');
        }
    }

    #[Test]
    public function the_navigation_links_to_the_calculator(): void
    {
        $this->konvensional();

        $this->get('/catalogue')
            ->assertOk()
            ->assertSee(route('calculator.index'), false)
            ->assertSee('Kalkulator');

        $this->get('/kalkulator')
            ->assertOk()
            ->assertSee(route('calculator.index'), false);
    }

    #[Test]
    public function the_page_renders_in_english_from_the_locale_cookie(): void
    {
        $this->konvensional();

        $this->withCookie('tendaroder-locale', 'en')
            ->get('/kalkulator')
            ->assertOk()
            ->assertSee('Tent calculator')
            ->assertSee('Number of guests')
            ->assertSee('Standing reception');

        // The result's copy follows the cookie too, not just the form's.
        $this->withCookie('tendaroder-locale', 'en')
            ->get('/kalkulator?tamu=300&tata_letak=banquet&tenda=paket-konvensional')
            ->assertOk()
            ->assertSee('Estimated floor area')
            ->assertSee('Estimated price')
            ->assertSee('per guest')
            ->assertSee('(custom size)');
    }
}
