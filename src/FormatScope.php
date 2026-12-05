<?php

declare(strict_types=1);

namespace KraenzleRitter\FormatPolicy;

/**
 * Which formats a tenant accepts and which of them get an access copy
 * (anton#881). Anton's local pipeline and Lotte apply the same scope, so a
 * tenant's rule does not change with where its files are kept.
 *
 * Each list names formats by PRONOM id (`fmt/95`, `x-fmt/392`), MIME type
 * (`image/jpeg`) or MIME family (`image/*`). An empty list means every
 * format, which is the behaviour before scopes existed. An identification
 * with neither PRONOM id nor MIME type is outside any list that is not empty.
 *
 * The scope only judges; refusing a file or skipping its access copy is the
 * caller's work, as with the rules of the preingest.
 */
final readonly class FormatScope
{
    public const MODE_REFUSE = 'refuse';

    public const MODE_WARN = 'warn';

    /**
     * @param  list<string>  $accepted
     * @param  list<string>  $derived
     */
    public function __construct(
        public array $accepted = [],
        public string $mode = self::MODE_REFUSE,
        public array $derived = [],
    ) {}

    /**
     * The scope from stored settings; what is no list, blank or unknown
     * falls back to the default.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function fromArray(array $settings): self
    {
        $mode = $settings['mode'] ?? self::MODE_REFUSE;

        return new self(
            self::entries($settings['accepted'] ?? []),
            $mode === self::MODE_WARN ? self::MODE_WARN : self::MODE_REFUSE,
            self::entries($settings['derived'] ?? []),
        );
    }

    /**
     * @return array{accepted: list<string>, mode: string, derived: list<string>}
     */
    public function toArray(): array
    {
        return ['accepted' => $this->accepted, 'mode' => $this->mode, 'derived' => $this->derived];
    }

    public function check(Identification $identification): ScopeVerdict
    {
        if ($this->accepted === [] || self::matches($this->accepted, $identification)) {
            return ScopeVerdict::accepted();
        }

        $reason = sprintf(
            'The format %s is not among the formats this archive accepts (%s).',
            self::describe($identification),
            implode(', ', $this->accepted),
        );

        return $this->mode === self::MODE_WARN ? ScopeVerdict::warning($reason) : ScopeVerdict::refused($reason);
    }

    /**
     * Whether a file of this format gets an access copy. A format outside
     * the list gets none, and its copy is neither missing nor failed.
     */
    public function derives(Identification $identification): bool
    {
        return $this->derived === [] || self::matches($this->derived, $identification);
    }

    /**
     * @param  list<string>  $entries
     */
    private static function matches(array $entries, Identification $identification): bool
    {
        $pronomId = $identification->pronomId;
        $mimeType = $identification->mimeType === null ? null : strtolower(trim(explode(';', $identification->mimeType)[0]));

        foreach ($entries as $entry) {
            if ($pronomId !== null && $entry === $pronomId) {
                return true;
            }
            if ($mimeType === null || $mimeType === '') {
                continue;
            }
            if ($entry === $mimeType) {
                return true;
            }
            if (str_ends_with($entry, '/*') && str_starts_with($mimeType, substr($entry, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    private static function describe(Identification $identification): string
    {
        $parts = array_values(array_filter([$identification->pronomId, $identification->mimeType], fn (?string $part): bool => $part !== null && $part !== ''));
        if ($parts === []) {
            return '(not identified)';
        }

        $name = $identification->formatName !== null && $identification->formatName !== '' ? $identification->formatName.' ' : '';

        return $name.'('.implode(', ', $parts).')';
    }

    /**
     * PRONOM ids keep their case; MIME types are compared in lower case.
     *
     * @return list<string>
     */
    private static function entries(mixed $list): array
    {
        if (! is_array($list)) {
            return [];
        }

        $entries = [];
        foreach ($list as $entry) {
            if (! is_string($entry) || trim($entry) === '') {
                continue;
            }
            $entry = trim($entry);
            $entries[] = str_contains($entry, '/') && ! preg_match('#^x?-?fmt/#i', $entry) ? strtolower($entry) : $entry;
        }

        return array_values(array_unique($entries));
    }
}
