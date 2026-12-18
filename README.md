# kraenzle-ritter/format-policy

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="art/eule-dark.png">
    <img src="art/eule.png" alt="A tawny owl, drawn in the style of a wood engraving" width="240">
  </picture>
</p>

[![CI](https://github.com/kraenzle-ritter/format-policy/actions/workflows/ci.yml/badge.svg)](https://github.com/kraenzle-ritter/format-policy/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/kraenzle-ritter/format-policy)](https://packagist.org/packages/kraenzle-ritter/format-policy)
[![Downloads](https://img.shields.io/packagist/dt/kraenzle-ritter/format-policy)](https://packagist.org/packages/kraenzle-ritter/format-policy)
[![License](https://img.shields.io/github/license/kraenzle-ritter/format-policy)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue)](https://www.php.net/)

A format policy registry and preingest for Laravel. Used by Anton (archival
description) and agate (SIP preparation), so that both apply the same rules
under the same keys.

Before a file is ingested, the preingest identifies it, applies the rules in
force for the tenant and the route the file came by, verifies each result and
identifies it again. It never fails an ingest: a step that fails, a
verification that does not pass, a result that is not smaller — the file as it
was before that rule is kept, and the outcome is recorded.

## Concepts

| Entry | What it is |
|---|---|
| **Tool** | A program, the names it may go by, and how to ask it for its version |
| **Command** | How a tool is called — `identify`, `characterize`, `transform` or `verify` — by a template or a handler class |
| **Rule** | When and what for: phase, format match (MIME, PRONOM, extension), ingest routes, a precheck that may veto it, transforms, a verification, and what becomes of the original |

A rule keeps the format of the file: a result Siegfried identifies under
another PRONOM ID fails the rule. A rule that converts into another format
names the formats it may produce, `'target' => ['pronom_ids' => ['fmt/477']]`;
a result in any other format still fails.

Every entry has a stable key and an English label and description. **Keys are
never deleted or given a new meaning**: events recorded on files name them.
Retire a rule and add its successor under a new key with `replaces`.

The tools, commands and rules live in the package's catalogue
(`resources/catalogue.php`). A program may add entries of its own in
`config/format-policy.php`; one that redefines a catalogue key is reported in
`problems()` and ignored.

### Rules in the catalogue

| Key | Default | What it does |
|---|---|---|
| `tiff_zip` | off | Repacks a TIFF losslessly as Deflate with predictor 2 (`tiffcp`), copies its metadata back (`exiftool`) and verifies the pixels page by page (ImageMagick). Skips TIFFs already packed so, JPEG-compressed, bitonal or BigTIFF, and results that are not smaller. Not for SIPs (`sip_ech`, `sip_agate`). |

## Installation

```bash
composer require kraenzle-ritter/format-policy
php artisan vendor:publish --tag=format-policy-config   # optional
```

Tools used by the catalogue: `sf` (Siegfried), `tiffcp` (libtiff-tools),
`exiftool`, `magick` (ImageMagick 7), and for the verify command
`stream_signature` `ffmpeg` with `ffprobe` beside it. A rule whose tools are missing on the
server is not applied, and a warning is logged.

## Usage

```php
use KraenzleRitter\FormatPolicy\Preingest;

$result = app(Preingest::class)->run($path, 'upload', [
    'delivered' => ['algorithm' => 'sha256', 'value' => '…'],   // checksum that came with the file
]);

$result->path;          // the file to ingest: the delivered one or a result
$result->outcomes;      // list<RuleOutcome>: rule, status (ok|failed|info), details
$result->cleanup();     // after ingesting: removes the working directory
```

The route is a string the program defines (Anton: `upload`, `media_add`,
`sip_ech`, …); a backed enum is accepted by its value.

Each `RuleOutcome` is meant to be stored as an event on the ingested file
(Anton: a `format-normalization` medium event). Its details name the rule, the
route, the tools with their versions, and MD5, SHA-512, size, PRONOM id and
MIME type before and after.

`Preingest::plan()` names the rules that would act on a file without changing
it; `PreingestForecast::forFiles()` estimates, by extension and MIME type
only, how many files of an import a rule may act on.

`Preingest::probe()` is the dry run for one file: it identifies the file, runs
the prechecks and gives every rule in force on the route a `RuleVerdict` —
`applies`, `other_format`, `precheck` (with the `skip_when` entry that
vetoed it), `precheck_failed` or `tools_missing` (with the tools) — together
with the facts the prechecks measured. Nothing is converted. To learn the size
after a conversion, run `run()` and `cleanup()` the result.

## Switches per tenant

Whether a rule is in force is decided per tenant by a `SwitchStore`; a rule's
`enabled_by_default` applies where the tenant says nothing. A retired rule is
never in force.

- **One tenant per process** (Anton): bind your own `SwitchStore` in the
  container. Without one, `ArraySwitchStore` reads `format-policy.switches`.
- **Several tenants in one process** (agate): pass each tenant's switches to
  the run.

```php
$preingest = app(Preingest::class)->withSwitches(new ArraySwitchStore(['tiff_zip' => true]));
```

An archive sets its rules once, on a settings page; a single delivery cannot
leave a rule out. The package gives that page its content and its form, and
leaves the route, the permission and the log to the program:

```php
use KraenzleRitter\FormatPolicy\RuleOverview;
use KraenzleRitter\FormatPolicy\RuleSwitches;

$overview = RuleOverview::for($policy, $store, $runner, $source = null);
```

```blade
@include('format-policy::rules', [
    'overview' => $overview,
    'editable' => true,                          // false: read only
    'action' => route('admin.format-policy.update'),
    'method' => 'PUT',
    'managedBy' => null,                          // read only: ['text' => 'Set in Anton', 'url' => '…']
    'sourceLabels' => ['sip_ech' => 'SIP eCH-0160'],
])
```

The view numbers the rules in the order they run in — every rule that matches
a file acts on it, each on the result of the one before — and shows each as
«if … except … then …», with the commands, tools and calls in a collapsed
section. `ConditionText::of()` renders a `skip_when` entry in words.

The view is Bootstrap 5 without Livewire and sends `rules[<key>]` = 1 or 0;
`(new RuleSwitches($policy, $store))->apply($request->input('rules', []))`
writes what changed and returns it as `rule`, `from`, `to`. Unknown and
retired keys are ignored. Texts come from `format-policy::rules.*` (de, en,
fr, it); the catalogue's labels and descriptions carry the same four.

## Format scope per tenant

Which formats a tenant accepts, and which of them get an access copy, is a `FormatScope` (anton#881). Anton's local pipeline and Lotte apply the same scope; the program stores it per tenant and lets an archive set it.

```php
use KraenzleRitter\FormatPolicy\FormatScope;

$scope = FormatScope::fromArray([
    'accepted' => ['fmt/95', 'fmt/354', 'image/jpeg'], // empty: every format
    'mode' => 'refuse',                                 // or 'warn': let in, report
    'derived' => ['application/pdf', 'image/*'],        // empty: every format
    'refuse_unidentified' => false,                     // default true: refuse what was not identified
]);

$verdict = $scope->check($identification);   // isAccepted(), isWarning(), isRefused(), reason()
$scope->derives($identification);            // false: no access copy, and none is missing
```

Formats are named by PRONOM id, MIME type or MIME family (`image/*`), in any case; `FormatScope::isEntry()` and `FormatScope::isMode()` tell a settings form what to refuse, and `fromArray()` drops what is not an entry. `acceptsEverything()` and `derivesEverything()` say whether a list is empty. A file whose format was not identified (no PRONOM id) and that no MIME entry names is outside every list that is not empty: with `refuse_unidentified` (the default, as before 0.5) it is refused in mode `refuse`; set to false, it is let in with a warning. The option takes a boolean, 0/1 or a word (`true`, `false`, `yes`, `no`). Like the rules, the scope only judges: refusing a file or skipping its access copy is the program's work.

## Check level of a file

How far a file has passed the checks, in one value to filter and count by. `CheckRating` sums up the latest outcomes the program already has and checks nothing itself:

```php
use KraenzleRitter\FormatPolicy\CheckRating;
use KraenzleRitter\FormatPolicy\FormatListLevel;
use KraenzleRitter\FormatPolicy\ValidationState;

$rating = CheckRating::of(
    fixity: true,                              // false: differs; null: no checksum
    virusFree: true,                           // false: virus found; null: not checked
    pronomId: 'fmt/353',                       // null: not identified
    validation: ValidationState::Valid,        // Invalid, NotValidated, NotValidatable
    consistent: true,                          // false: extension, content and PRONOM id contradict
    listed: FormatListLevel::Accepted,         // the archive's format list; null: not on it
);

$rating->level;          // CheckLevel::Accepted (4)
$rating->gap;            // CheckGap::NotPreferred; null at the highest level
$rating->gap?->label();  // in the language of the application
```

| Level | | Requires, besides the level before |
|---|---|---|
| 0 | unchecked | |
| 1 | stored | checksum kept and right, no virus found |
| 2 | identified | PRONOM id |
| 3 | validated | valid for its format, no contradiction between extension, content and PRONOM id |
| 4 | accepted | the archive's format list accepts the format |
| 5 | preferred | the archive's format list prefers it |

A format without a validator stays at level 2 with the gap `NotValidatable`. The level is an evaluation, not a preservation event: compute it anew when a file was checked again or the format list changed.

## Testing

```bash
composer test       # PHPUnit; tests needing a missing tool are skipped
composer analyse    # PHPStan
```

The TIFF fixtures are built by `tests/fixtures/make-fixtures.sh`.

## License

MIT
