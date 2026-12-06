<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The page without its sign-out form.
     *
     * Every internal page carries one sign-out, and it is the only form a
     * read-only screen may hold: it ends the session, it never changes data.
     * The read-only assertions strip it before checking that no write control
     * remains — otherwise "no form at all" would mean "no way to leave".
     */
    protected function withoutSignOut(string $html): string
    {
        return (string) preg_replace('/<form[^>]*action="[^"]*\/logout"[^>]*>.*?<\/form>/s', '', $html);
    }

    /**
     * The page without the screen-reader-only context inside its controls.
     *
     * Row actions carry a visually hidden "— <row name>" so a screen reader
     * can tell eight identical "Edit" links apart. That text is not part of
     * what a sighted visitor reads, so assertions about visible cell content
     * strip it first.
     */
    protected function withoutScreenReaderText(string $html): string
    {
        return (string) preg_replace('/<span class="sr-only">.*?<\/span>/s', '', $html);
    }
}
