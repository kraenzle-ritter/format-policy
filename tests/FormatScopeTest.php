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

    /**
     * Whether a file whose format could not be identified is refused is the
     * archive's choice (anton#881, AK 6.12.2026). Without the key it is, as
     * before the option existed; Anton sends it, by default false.
     */
    public function test_an_unidentified_file_is_let_in_with_a_warning_unless_the_archive_refuses_it(): void
    {
        $refusing = FormatScope::fromArray(['accepted' => ['fmt/95']]);
        $letting = FormatScope::fromArray(['accepted' => ['fmt/95'], 'refuse_unidentified' => false]);

        $this->assertTrue($refusing->refuseUnidentified);
        $this->assertTrue($refusing->check(Identification::unknown())->isRefused());

        $verdict = $letting->check(Identification::unknown());
        $this->assertTrue($verdict->isWarning());
        $this->assertStringContainsString('could not be identified', (string) $verdict->reason());
        $this->assertTrue($letting->check(new Identification(null, 'application/octet-stream', null))->isWarning());
        $this->assertTrue($letting->check(new Identification('UNKNOWN', null, null))->isWarning());
        $this->assertTrue($letting->check($this->tiff())->isRefused(), 'an identified format outside the list is still refused');
    }

    public function test_an_unidentified_file_matched_by_its_mime_type_is_accepted_either_way(): void
    {
        $scope = FormatScope::fromArray(['accepted' => ['text/plain'], 'refuse_unidentified' => true]);

        $this->assertTrue($scope->check(new Identification(null, 'text/plain', null))->isAccepted());
    }

    public function test_the_option_reads_booleans_as_settings_store_them(): void
    {
        foreach ([false, 0, '0', 'false', 'FALSE', 'no', ''] as $value) {
            $this->assertFalse(FormatScope::fromArray(['refuse_unidentified' => $value])->refuseUnidentified, var_export($value, true));
        }
        foreach ([true, 1, '1', 'true', 'yes'] as $value) {
            $this->assertTrue(FormatScope::fromArray(['refuse_unidentified' => $value])->refuseUnidentified, var_export($value, true));
        }
        $this->assertTrue(FormatScope::fromArray(['refuse_unidentified' => null])->refuseUnidentified);
        $this->assertSame(['accepted' => [], 'mode' => 'refuse', 'derived' => [], 'refuse_unidentified' => false], FormatScope::fromArray(['refuse_unidentified' => false])->toArray());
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

        $this->assertSame(['accepted' => ['fmt/95', 'image/jpeg'], 'mode' => 'refuse', 'derived' => [], 'refuse_unidentified' => true], $scope->toArray());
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

        $this->assertSame(['accepted' => ['fmt/95'], 'mode' => 'warn', 'derived' => [], 'refuse_unidentified' => true], $scope->toArray());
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
