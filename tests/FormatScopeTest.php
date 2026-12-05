<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy\Tests;

use KraenzleRitter\FormatPolicy\FormatScope;
use KraenzleRitter\FormatPolicy\Identification;
use PHPUnit\Framework\TestCase;

/**
 * Which formats a tenant accepts and which get an access copy (anton#881).
 * Anton's local pipeline and Lotte apply the same scope; empty lists keep
 * today's behaviour, everything.
 */
final class FormatScopeTest extends TestCase
{
    public function test_an_empty_scope_accepts_and_derives_everything(): void
    {
        $scope = FormatScope::fromArray([]);

        $this->assertTrue($scope->check($this->tiff())->isAccepted());
        $this->assertTrue($scope->check(Identification::unknown())->isAccepted());
        $this->assertTrue($scope->derives($this->tiff()));
        $this->assertTrue($scope->derives(Identification::unknown()));
    }

    public function test_a_format_outside_the_list_is_refused_with_a_reason(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['fmt/95', 'image/jpeg']]);

        $verdict = $scope->check($this->tiff());

        $this->assertTrue($verdict->isRefused());
        $this->assertFalse($verdict->isAccepted());
        $this->assertStringContainsString('Tagged Image File Format', (string) $verdict->reason());
        $this->assertStringContainsString('fmt/353', (string) $verdict->reason());
        $this->assertStringContainsString('fmt/95, image/jpeg', (string) $verdict->reason());
    }

    public function test_a_format_is_matched_by_pronom_id_or_mime_type_or_mime_family(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['fmt/95', 'image/*', 'text/plain']]);

        $this->assertTrue($scope->check(new Identification('fmt/95', 'application/pdf', 'PDF/A-1a'))->isAccepted());
        $this->assertTrue($scope->check(new Identification('fmt/43', 'image/jpeg', 'JPEG'))->isAccepted());
        $this->assertTrue($scope->check(new Identification(null, 'text/plain; charset=utf-8', null))->isAccepted());
        $this->assertTrue($scope->check(new Identification('fmt/276', 'application/pdf', 'PDF 1.7'))->isRefused());
    }

    public function test_an_unknown_format_is_outside_a_list(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['fmt/95'], 'derived' => ['fmt/95']]);

        $this->assertTrue($scope->check(Identification::unknown())->isRefused());
        $this->assertFalse($scope->derives(Identification::unknown()));
    }

    public function test_warn_mode_lets_the_file_in_with_the_reason(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['fmt/95'], 'mode' => 'warn']);

        $verdict = $scope->check($this->tiff());

        $this->assertTrue($verdict->isWarning());
        $this->assertFalse($verdict->isRefused());
        $this->assertNotNull($verdict->reason());
        $this->assertNull($scope->check(new Identification('fmt/95', 'application/pdf', 'PDF/A-1a'))->reason());
    }

    public function test_only_listed_formats_get_an_access_copy(): void
    {
        $scope = FormatScope::fromArray(['derived' => ['application/pdf', 'image/jpeg']]);

        $this->assertTrue($scope->derives(new Identification('fmt/95', 'application/pdf', 'PDF/A-1a')));
        $this->assertFalse($scope->derives(new Identification('fmt/214', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'XLSX')));
    }

    public function test_it_round_trips_its_settings_and_ignores_blanks_and_unknown_modes(): void
    {
        $scope = FormatScope::fromArray(['accepted' => [' fmt/95 ', '', 'IMAGE/JPEG'], 'mode' => 'shout', 'derived' => 'not a list']);

        $this->assertSame(['accepted' => ['fmt/95', 'image/jpeg'], 'mode' => 'refuse', 'derived' => []], $scope->toArray());
        $this->assertSame($scope->toArray(), FormatScope::fromArray($scope->toArray())->toArray());
    }

    /**
     * Lotte and Anton's settings form refuse the same entries (anton#881).
     */
    public function test_it_tells_a_valid_entry_and_mode(): void
    {
        foreach (['fmt/95', 'x-fmt/392', 'FMT/95', 'image/jpeg', 'image/*', 'application/vnd.ms-excel'] as $entry) {
            $this->assertTrue(FormatScope::isEntry($entry), $entry);
        }
        foreach (['pdf', '.pdf', 'fmt/', 'fmt/abc', 'image/', '*/*', 'image /jpeg', ''] as $entry) {
            $this->assertFalse(FormatScope::isEntry($entry), $entry);
        }
        $this->assertTrue(FormatScope::isMode('Warn'));
        $this->assertFalse(FormatScope::isMode('shout'));
    }

    public function test_pronom_ids_and_the_mode_ignore_case_and_invalid_entries_are_dropped(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['FMT/95', 'pdf'], 'mode' => 'Warn']);

        $this->assertSame(['accepted' => ['fmt/95'], 'mode' => 'warn', 'derived' => []], $scope->toArray());
        $this->assertTrue($scope->check(new Identification('fmt/95', 'application/pdf', 'PDF/A-1a'))->isAccepted());
    }

    public function test_it_says_whether_it_takes_everything(): void
    {
        $this->assertTrue(FormatScope::fromArray([])->acceptsEverything());
        $this->assertTrue(FormatScope::fromArray([])->derivesEverything());
        $this->assertFalse(FormatScope::fromArray(['accepted' => ['fmt/95']])->acceptsEverything());
        $this->assertFalse(FormatScope::fromArray(['derived' => ['image/*']])->derivesEverything());
    }

    private function tiff(): Identification
    {
        return new Identification('fmt/353', 'image/tiff', 'Tagged Image File Format');
    }
}
