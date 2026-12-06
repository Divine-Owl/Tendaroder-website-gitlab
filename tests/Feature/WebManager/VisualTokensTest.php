<?php

namespace Tests\Feature\WebManager;

use App\Support\VisualTokens;
use Tests\TestCase;

/**
 * The locked visual tokens (ruling R16).
 *
 * The map is a mirror of the stylesheet, not a second authority: every
 * token it names must exist in `resources/css/app.css` with the same value,
 * so the direction can never drift from the implementation. The check is
 * one-directional on purpose — another lane may add a token to the
 * stylesheet, and the map is not required to know about it yet.
 */
class VisualTokensTest extends TestCase
{
    public function test_the_token_map_matches_the_locked_direction(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        // The locked values live in the `@theme` block. The `.dark` override
        // block below it redeclares the same variables with the dark palette;
        // it is a palette extension, not the locked direction, so this check
        // reads only the `@theme` block.
        preg_match('/@theme\s*\{(.*?)\}/s', $css, $block);
        $this->assertNotEmpty($block, 'The stylesheet declares no @theme block.');

        preg_match_all('/(--color-[a-z0-9-]+):\s*([^;]+);/', $block[1], $matches, PREG_SET_ORDER);

        $stylesheet = [];

        foreach ($matches as $match) {
            $stylesheet[$match[1]] = trim($match[2]);
        }

        $this->assertNotEmpty($stylesheet, 'The stylesheet declares no colour token.');

        foreach (VisualTokens::all() as $token => $value) {
            $this->assertArrayHasKey(
                $token,
                $stylesheet,
                "The token [{$token}] is not declared in the stylesheet.",
            );

            $this->assertSame(
                $value,
                $stylesheet[$token],
                "The token [{$token}] does not carry the direction's value.",
            );
        }
    }

    public function test_the_dark_override_declares_every_token(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        preg_match('/\.dark\s*\{(.*?)\}/s', $css, $block);
        $this->assertNotEmpty($block, 'The stylesheet declares no .dark override block.');

        preg_match_all('/(--color-[a-z0-9-]+):\s*([^;]+);/', $block[1], $matches, PREG_SET_ORDER);

        $dark = [];

        foreach ($matches as $match) {
            $dark[$match[1]] = trim($match[2]);
        }

        foreach (VisualTokens::all() as $token => $value) {
            $this->assertArrayHasKey(
                $token,
                $dark,
                "The dark override misses the token [{$token}].",
            );
        }
    }

    public function test_the_type_roles_match_the_locked_direction(): void
    {
        $roles = VisualTokens::TYPE_ROLES;

        $this->assertCount(5, $roles, 'The type scale does not hold the five roles of the direction.');

        foreach ($roles as $role) {
            $this->assertArrayHasKey('peran', $role, 'A type role names no role.');
            $this->assertArrayHasKey('keluarga', $role, 'A type role names no family.');
            $this->assertArrayHasKey('skala', $role, 'A type role names no scale.');

            $this->assertNotSame('', $role['peran'], 'A type role names no role.');
            $this->assertNotSame('', $role['keluarga'], 'A type role names no family.');
            $this->assertNotSame('', $role['skala'], 'A type role names no scale.');
        }

        // The direction names the five roles in this order.
        $this->assertSame('Display', $roles[0]['peran']);
        $this->assertSame('Judul bagian / Section title', $roles[1]['peran']);
        $this->assertSame('Label & navigasi / Labels & nav', $roles[2]['peran']);
        $this->assertSame('Teks isi / Body', $roles[3]['peran']);
        $this->assertSame('Angka & tabel / Figures & tables', $roles[4]['peran']);

        // The labels are the caps role the interface itself uses.
        $this->assertStringContainsString('13 px', $roles[2]['skala']);
        $this->assertStringContainsString('0.14em', $roles[2]['skala']);
    }
}
