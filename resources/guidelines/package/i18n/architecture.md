---
title: Architecture
---
# Project guidelines - Architecture

## Internationalisation

The project's text is a catalog (`lsr/text-catalog`, `lsr-text-catalog`, `lsr/translations`): copy is written once in NEON, translated in gettext PO files and rendered by Blade, PHP code and Vue from the same keys. This section is the architecture of that catalog; the frontend side is in [frontend.md](frontend.md#internationalisation), the checks in [testing.md](testing.md#internationalisation) and the commands in [tools.md](tools.md#internationalisation). The general rule that user-facing text is never hard-coded is in [domain.md](domain.md#languages-and-locales).

### Source and default language

- The **source locale** is the language the NEON copy is written in; the **default locale** is the language a visitor gets without a choice. They are the project's choice and may differ. Both are recorded in [CONTEXT.md](../../CONTEXT.md) and in `lang/locales.json` (`source`, `default`, `locales`).
- The template starts with one value for both; that is a starting value, not a rule. No code, test, URL or guideline text MAY assume a particular language: a locale is named only in `lang/locales.json`, and every consumer (the PHP configs, `vite.config.ts`, the frontend locale map) reads it.
- Changing the source locale rewrites the NEON copy and retranslates every other locale. It is a deliberate change, recorded in `CONTEXT.md`, not an edit of the file.

### What is catalog copy

- Everything the application shows to a user as interface text is catalog copy and lives in NEON under `resources/text-catalog/`: labels, headings, buttons, empty states, notifications, mail copy, application validation messages and attribute names, and the text of generated documents and exports. NEON is the **only** home of such text; a template, component, controller, notification or enum label MUST NOT hold a literal string for it.
- Not catalog copy:
  - Content that users or administrators write and edit at runtime stays in the database, in JSON columns keyed by locale ([Persistence](architecture.md#persistence)). It is not copied into NEON or PO files.
  - Filament's own interface (its pages, tables, forms, actions and notifications) stays on Filament's translation files. A wording fix of it is an override in `lang/vendor/<namespace>/<locale>/`, never a copy of Filament's strings into the catalog. Text the project adds to a panel (labels, headings, helper texts, notifications, the messages of its own rules) is catalog copy, also when only administrators see it.
  - Identifiers, enum values, route names, log and exception messages that no user reads, and developer-facing configuration errors are not translated.
- A string that is shown to users in one place and also asserted or logged elsewhere is still one key; code never compares or branches on translated text.

### Keys

- A key is semantic: the group is the feature or the page branch that owns the copy (`checkout`, `account.orders`), and the leaf names the role of the text (`submitButton`, `emptyState`), not its wording. A key MUST NOT be the sentence itself.
- Every segment is camelCase. A NEON file has one root, equal to its file name; its directory prefixes the key. The group of a key is its root segment, so a page branch and its NEON file move together.
- Copy used by several page branches lives in a group of its own named for what it is (`common`, `validation`), not in the group of the first consumer. Moving copy outward follows the rule for code ([frontend.md](frontend.md#project-structure-and-locality)).
- Plurals are the sibling leaves `one` and `plural`, never a count concatenated with a translated noun. Rich text is an explicit `html` leaf. Variable parts are named placeholders (`%{name}`), never a sentence assembled from fragments: word order differs between languages.
- A context that distinguishes two meanings of the same wording is two keys.
- A key is renamed or removed together with every use in the same change; the compile reports the rest. Existing translations of a renamed key are re-entered, so a rename that only improves taste is not made.

### One locale authority

- The active locale of a request is Laravel's (`App::setLocale()`), set by the `SetLocale` middleware before `HandleInertiaRequests`. The translator, the framework's messages, mails, queued notifications and generated URLs read it; nothing else keeps a second current locale.
- The frontend never decides the locale. It follows the `locale` prop the backend shares, and a change of language is a request to the backend that answers with the page in the new locale ([frontend.md](frontend.md#locale-follows-the-backend)).
- Code that runs outside a request (a queued job, a mail, an export, a console command) takes its locale from the data it works for (the recipient's stored choice, the order's locale) and sets it explicitly for the duration of the work. It never relies on whatever the worker last served.
- A visitor's choice is stored once (cookie or user profile, as the project decides) and read only by the middleware and the language switch.
- An admin panel takes its language from the signed-in user (`users.locale`, else `APP_LOCALE`), set by a middleware of the panel (the rule is in `package/filament`, *Admin panels*), not from the URL or the visitor's choice. The panel's language is independent of the content languages the panel edits, and the copy the project adds to the panel follows it.

### Locale representations

One locale has three spellings, each for one purpose. They MUST NOT be mixed or converted by string manipulation at the call site; one typed mapping (`<js-root>/i18n/locales.ts` on the frontend and the locale list on the backend) produces them.

| Purpose | Form | Example |
|---|---|---|
| Catalog, gettext, PO files, OS locale, `lang/locales.json` | `ll_CC` | `de_DE` |
| `<html lang>`, HTTP headers, `hreflang`, `Intl` | BCP 47, `ll-CC` | `de-DE` |
| URL segment | language only, lower case | `de` |

(The example is an illustration; the project's locales are the ones in `lang/locales.json`.) An underscore form is never passed to `<html lang>` or `Intl`, and a URL segment is never used as a catalog key or a gettext locale.

### URLs per locale

- The default locale has no URL prefix; every other locale has its URL segment as the first path segment. A URL is answered in the locale it names, and a generated link keeps the locale of the current request.
- A visit to `/` goes to the visitor's stored choice or, without one, to the best `Accept-Language` match among the configured locales. Every other URL is never redirected by `Accept-Language`: a URL is stable content.
- A request for a locale that is not in the list is a `404`, not a silent fallback to the default.
- Existing routes are not duplicated per locale by hand. A project that needs another scheme (every locale prefixed, session-only resolution for a logged-in application) changes the one resolver the template provides, and the scheme stays compatible with `route:cache` and with the generated route functions of the frontend.
- A public page lists `hreflang` alternates for every locale it exists in, itself included, with absolute URLs and reciprocal links, and `<html lang>` carries the page's BCP 47 locale. A locale a page has no translation for is omitted from the alternates and from the sitemap ([public-website.md](public-website.md)).
- A page that is not public (a logged-in area) MAY resolve the locale from the user's setting instead of the URL; that is the recorded exception to the two rules above, not a second mechanism in the same area.

### Framework and validation messages

- Laravel's own messages (validation, authentication, passwords, pagination) come from the gettext domain `laravel`, through the loader of `lsr/translations` (`lsr-translations.laravel.enabled`); they are translated in PO files like the copy and compiled with it. A key that is missing there falls back to Laravel's own language files.
- The project's validation messages and attribute names are catalog copy and use the catalog domain `catalog`. They are never written into `lang/*.php` or `lang/*.json`.
- Two translation systems are not mixed in one message: Laravel's `__()` and `trans()` are for the framework's groups served by the `laravel` domain, and application code uses the catalog (`langText()` in PHP, `@langText` in Blade, the facade in Vue).
- A locale with no `laravel` PO is not listed in `lang/locales.json`: its framework and validation messages would be in another language than the page.

### Dates, numbers and money

- Gettext translates messages only. Dates, numbers, money, lists and relative times are formatted with the BCP 47 locale by `Intl` (frontend) and the project's shared formatters (backend), never by a translation key that holds the formatted value ([domain.md](domain.md#time-and-dates), [domain.md](domain.md#money)).
- Storage and transport formats (ISO 8601, decimal strings, currency codes) are locale-independent.

### Translation driver

- `lsr-translations.driver` (environment `TRANSLATIONS_DRIVER`) selects how the compiled catalog is read, and both drivers return the same text:
  - `native` (the default) uses PHP's gettext extension and the compiled MO files. It needs `ext-gettext` and the OS locale, keeps its locale in the process and so MUST NOT run in a threaded runtime (FrankenPHP, Octane with threads).
  - `php` reads compiled PHP catalogs and keeps the locale per request. It needs neither the extension nor OS locales; it is the choice for a threaded runtime and for a host without `ext-gettext`.
- The driver is configured, never detected from the loaded extensions. The image that sets a driver contains what the driver needs, and the test suite runs under the driver production uses ([testing.md](testing.md#internationalisation)).
- Production never compiles or edits a catalog while serving requests: the compiled artifacts are part of the image ([tools.md](tools.md#internationalisation)).
