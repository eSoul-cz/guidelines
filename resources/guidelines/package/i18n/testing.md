---
title: Testing
---
# Project guidelines - Testing

## Internationalisation

The catalog is tested where it can fail: a key that renders in the wrong locale, a placeholder or plural that breaks, markup that escapes the sanitizer. Whether the compiler and the translator work is the packages' own test suite.

- A feature that adds or changes copy has at least one test that renders a key **in a non-source locale** and shows that the result is that locale's text, not the source text and not the key. A test that only renders the source locale passes when no translation is wired.
- The test sets the locale the way production does (the request URL and the `SetLocale` middleware, or `App::setLocale()` in a unit test), and runs under the translation driver production uses ([architecture.md](architecture.md#translation-driver)). With the `native` driver this is also what shows that an image lacks the OS locale.
- Such a test uses a fixture catalog (a small NEON file and PO files under `tests/`), not the live copy, so rewording the copy or translating it again breaks no test. It states the expectation as the fixture's text.
- User-facing error text is not asserted ([Error and validation messages](#error-and-validation-messages)). A validation message in another locale is tested by the keys of the error and by that the message differs from the one of the source locale and is not the key; one such test per locale is enough, and the text is not copied into it.
- The behaviours that break quietly are each pinned once, in the layer that owns them:
  - a plural (a count with `one` and `plural` forms) and a named placeholder, in PHP and in the frontend facade;
  - `langHtmlText` removes markup the sanitizer does not allow, including markup that arrives through an interpolated value, and is refused without a sanitizer;
  - the `SetLocale` middleware runs before `HandleInertiaRequests`: the shared `locale` prop of a prefixed URL names that URL's locale;
  - a prefixed and an unprefixed URL answer in their locale, `/` redirects as the rules say and a locale that is not listed is `404`;
  - the language switch rejects a locale that is not in the list.
- A frontend test of the facade (Vitest) renders a key in a non-source locale from the generated catalog and covers one plural and one placeholder. Component tests do not repeat it ([Frontend tests](frontend.md#frontend-tests)).
- A test never edits the project's own NEON files, PO files or `lang/locales.json`. A test with a fixture catalog compiles it into a temporary directory and removes it afterwards; every other test reads the catalog the pipeline compiled ([tools.md](tools.md#internationalisation)).

## Catalog completeness

- Completeness is not a test. `php artisan texts:cache:compile` and `php artisan translations:compile` are the gate: they fail on a missing, fuzzy or placeholder-breaking translation of a listed locale. They run in the pipeline's prepare step and in the image build, before the tests and the frontend build ([tools.md](tools.md#internationalisation)).
- No test asserts that every key has a translation, that the PO files are in sync with the NEON files or that a locale is listed; the compile says so with a better message.
- A locale that is prepared but not yet translated stays out of `lang/locales.json`; it is never listed and then excluded from the gate.
