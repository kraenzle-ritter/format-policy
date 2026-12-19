# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow
[Semantic Versioning](https://semver.org/).

## [0.6.0] - 2026-12-19

### Added
- `CheckRating::of()`: how far a file has passed the checks, as a `CheckLevel` from 0 (unchecked) to 5 (in a format the archive prefers), with the `CheckGap` that keeps it from the next level. It sums up outcomes the program already has (checksum, virus check, PRONOM id, `ValidationState`, consistency, `FormatListLevel`) and checks nothing itself, so that Anton and Lotte rate alike. Labels in de, en, fr, it (`format-policy::check-level`).

## [0.5.0] - 2026-12-06

### Added
- `FormatScope::$refuseUnidentified`, setting key `refuse_unidentified`: whether a file whose format could not be identified (no PRONOM id, or Siegfried's `UNKNOWN`) and that no MIME entry names is refused in mode `refuse`. Default `true`, the behaviour of 0.4, also when the key is missing; set to `false`, `check()` lets such a file in with a warning. `toArray()` carries the key; `fromArray()` reads a boolean, 0/1 or a word. For the archive's option in Anton, off by default there (anton#881).

## [0.4.0] - 2026-12-05

### Added
- `FormatScope` and `ScopeVerdict`: which formats a tenant accepts (refuse or warn) and which of them get an access copy, by PRONOM id, MIME type or MIME family; empty lists keep every format. Anton's local pipeline and Lotte apply the same scope (anton#881). `isEntry()` and `isMode()` validate a setting (entries and mode in any case; PRONOM ids are compared in lower case, as Siegfried writes them); `acceptsEverything()`, `derivesEverything()`.

## [0.3.0] - 2026-11-01

### Added
- A rule may name the formats it converts into, `'target' => ['pronom_ids' => [...]]` (`Rule::$targetPronomIds`). `Preingest` accepts a result under another PRONOM ID only when it is one of them; any other change still fails the rule, and a rule without a target keeps the format as before (`tiff_zip`). For Anton's first format-changing rule, PDF/X to PDF/A-2b (anton#565).

## [0.2.3] - 2026-10-23

### Added
- Verify command `stream_signature` (handler `StreamSignature`, tool `ffmpeg`): proves a lossless conversion of audio and video by an MD5 of the decoded frames of every audio and video stream (`ffmpeg -f streamhash`), sound as 64-bit float so that a 24-bit WAV and its FLAC hash alike, pictures in their decoded pixel format, no frame dropped or repeated. Before the hashes, ffprobe (beside ffmpeg) compares the number and kind of streams, channels, sample rate, width, height, frame rate and the duration (within 0.1 s). For a rule converting to a container or a lossless codec (MKV, FFV1, FLAC); the catalogue has no such rule yet (anton#717).
- Tool `ffmpeg`.

## [0.2.2] - 2026-10-16

### Changed
- Allows Laravel 13.

## [0.2.1] - 2026-10-15

### Added
- The settings view shows each rule as «if … except … then …»: the formats it acts on (MIME type, PRONOM, extension), the `skip_when` conditions in words with the precheck that finds them, the steps in order, the check, whether the result must be smaller and what becomes of the original. The rules are numbered in the order they run in, with a note that every matching rule runs, each on the result of the one before. A collapsed «Technical» section names each command with its tool, version and call (template, or handler class).
- `RuleOverviewEntry` carries `position`, `mimeTypes`, `pronomIds`, `extensions`, `precheck`, `skipWhen`, `steps`, `verify`, `original` and `requireSmaller`; `RuleStep` describes one command (label, tool, version, call).
- `ConditionText::of()` renders a `skip_when` entry in words («Kompression Deflate, Predictor 2»); translations `format-policy::facts.*` in de, en, fr, it.
- The commands of the catalogue are labelled in German, French and Italian.

## [0.2.0] - 2026-10-15

### Added
- `Preingest::probe()`: a dry run for one file that converts nothing. It returns a `Probe` with the identification, the facts each precheck measured (with tool and version), and a `RuleVerdict` for every rule in force on the route: `applies`, `other_format`, `precheck` (with the vetoing `skip_when` entry), `precheck_failed` or `tools_missing` (with the tools). Rules whose tools are missing are named instead of being left out.
- `RuleOverview::for($policy, $store, $runner, ?$source)`: the rules as an archive sees them on its settings page — label, description, phase, default, the tenant's override, in force, whether a route is admitted, the routes, and the tools this server lacks. Retired rules are left out (anton#655).
- View `format-policy::rules` (Bootstrap 5, no Livewire): one switch per rule as `rules[<key>]`, or read only with a note where the rules are set (`managedBy`). Translations `format-policy::rules.*` in de, en, fr, it.
- `RuleSwitches::apply(array $input)`: sets what a settings form sent and returns the changes; unknown and retired keys are ignored, unchanged values are not written.
- `tiff_zip` has its label and description in German, French and Italian.

### Removed
- Deselecting a rule per run: the option `skip_rules` of `run()` and `plan()` and the rule attribute `optional` (with it the `optional` field of `ForecastedRule` and `PlannedRule`). An archive sets its rules once in its settings; a delivery cannot leave one out (anton#655). An `optional` key in a policy is ignored.

## [0.1.0] - 2026-10-08

### Added
- Format policy registry: tools, commands (`identify`, `characterize`, `transform`, `verify`; template or handler) and rules (phase, format match, ingest routes, precheck, transforms, verification, original, priority, default, optional, retired/replaces), read through `FormatPolicyRepository`.
- Catalogue in `resources/catalogue.php`; programs add entries in `config/format-policy.php` but cannot redefine catalogue keys.
- `Preingest::run()`, `plan()`, `rulesInForce()` and `PreingestForecast::forFiles()`; ingest routes as strings or backed enums.
- Per-tenant switches behind `SwitchStore` (`ArraySwitchStore` from config by default); `Preingest::withSwitches()` for programs serving several tenants.
- Rule `tiff_zip` with handlers `SiegfriedIdentify`, `TiffCharacteristics`, `DropAddedExifFields` and `PixelSignature`. The metadata copy keeps the delivered `XMP-x:XMPToolkit`.
- Extracted from Anton, where the policy was introduced; behaviour unchanged.
