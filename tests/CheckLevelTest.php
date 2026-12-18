<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy\Tests;

use KraenzleRitter\FormatPolicy\CheckGap;
use KraenzleRitter\FormatPolicy\CheckLevel;
use KraenzleRitter\FormatPolicy\CheckRating;
use KraenzleRitter\FormatPolicy\FormatListLevel;
use KraenzleRitter\FormatPolicy\ValidationState;
use PHPUnit\Framework\Attributes\DataProvider;

final class CheckLevelTest extends TestCase
{
    /** A file that passes everything; each case takes something away. */
    private const Best = [
        'fixity' => true,
        'virusFree' => true,
        'pronomId' => 'fmt/353',
        'validation' => ValidationState::Valid,
        'consistent' => true,
        'listed' => FormatListLevel::Preferred,
    ];

    /**
     * @param  array<string, mixed>  $facts
     */
    #[DataProvider('cases')]
    public function test_the_level_is_the_last_step_before_the_first_gap(array $facts, CheckLevel $level, ?CheckGap $gap): void
    {
        $rating = CheckRating::of(...[...self::Best, ...$facts]);

        $this->assertSame($level, $rating->level);
        $this->assertSame($gap, $rating->gap);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, CheckLevel, CheckGap|null}>
     */
    public static function cases(): iterable
    {
        yield 'everything passed' => [[], CheckLevel::Preferred, null];
        yield 'no checksum' => [['fixity' => null], CheckLevel::Unchecked, CheckGap::NoChecksum];
        yield 'checksum differs' => [['fixity' => false], CheckLevel::Unchecked, CheckGap::ChecksumMismatch];
        yield 'no virus check' => [['virusFree' => null], CheckLevel::Unchecked, CheckGap::NoVirusCheck];
        yield 'virus found' => [['virusFree' => false], CheckLevel::Unchecked, CheckGap::VirusFound];
        yield 'a differing checksum comes before a missing virus check' => [['fixity' => false, 'virusFree' => null], CheckLevel::Unchecked, CheckGap::ChecksumMismatch];
        yield 'a virus comes before a missing checksum' => [['fixity' => null, 'virusFree' => false], CheckLevel::Unchecked, CheckGap::VirusFound];
        yield 'not identified' => [['pronomId' => null], CheckLevel::Stored, CheckGap::Unidentified];
        yield 'blank PRONOM id' => [['pronomId' => ' '], CheckLevel::Stored, CheckGap::Unidentified];
        yield 'Siegfried says UNKNOWN' => [['pronomId' => 'UNKNOWN'], CheckLevel::Stored, CheckGap::Unidentified];
        yield 'invalid' => [['validation' => ValidationState::Invalid], CheckLevel::Identified, CheckGap::Invalid];
        yield 'validation did not run' => [['validation' => ValidationState::NotValidated], CheckLevel::Identified, CheckGap::NotValidated];
        yield 'no validator for the format' => [['validation' => ValidationState::NotValidatable], CheckLevel::Identified, CheckGap::NotValidatable];
        yield 'valid, but the extension contradicts' => [['consistent' => false], CheckLevel::Identified, CheckGap::Inconsistent];
        yield 'invalid comes before inconsistent' => [['validation' => ValidationState::Invalid, 'consistent' => false], CheckLevel::Identified, CheckGap::Invalid];
        yield 'a contradiction comes before a missing validator' => [['validation' => ValidationState::NotValidatable, 'consistent' => false], CheckLevel::Identified, CheckGap::Inconsistent];
        yield 'not on the list' => [['listed' => null], CheckLevel::Validated, CheckGap::NotListed];
        yield 'listed as not accepted' => [['listed' => FormatListLevel::NotAccepted], CheckLevel::Validated, CheckGap::NotAccepted];
        yield 'accepted' => [['listed' => FormatListLevel::Accepted], CheckLevel::Accepted, CheckGap::NotPreferred];
        yield 'an invalid file in a preferred format stays below a valid one in any' => [['validation' => ValidationState::Invalid, 'listed' => FormatListLevel::Preferred], CheckLevel::Identified, CheckGap::Invalid];
    }

    public function test_the_levels_are_numbered_from_0_to_5(): void
    {
        $this->assertSame([0, 1, 2, 3, 4, 5], array_column(CheckLevel::cases(), 'value'));
    }

    public function test_the_levels_of_the_format_list_are_antons(): void
    {
        $this->assertSame(['preferred', 'accepted', 'not_accepted'], array_column(FormatListLevel::cases(), 'value'));
    }

    public function test_every_level_and_gap_has_a_label_in_every_language(): void
    {
        foreach (['de', 'en', 'fr', 'it'] as $locale) {
            $this->app?->setLocale($locale);
            foreach ([...CheckLevel::cases(), ...CheckGap::cases()] as $case) {
                $this->assertStringNotContainsString('format-policy::', $case->label(), $locale.' '.$case->name);
                $this->assertNotSame('', $case->label());
            }
        }

        $this->app?->setLocale('de');
        $this->assertSame('geprüft', CheckLevel::Validated->label());
        $this->assertSame('Für dieses Format gibt es kein Prüfwerkzeug', CheckGap::NotValidatable->label());
    }
}
