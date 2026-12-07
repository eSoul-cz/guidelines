---
title: Testing
---
# Project guidelines - Testing

## Design-system tests

A test belongs where the behaviour is written. The kit's suite tests the kit's widgets; a project tests the behaviour it writes itself, and nothing else of the design system.

- **Kit widgets are tested in the kit.** For each widget the kit has a Playwright test of the keyboard contract of its APG pattern (Tab, arrows, Home and End, Escape, Enter and Space, focus return) and an `@axe-core/playwright` scan of every story state (closed, open, disabled, invalid), run in Chromium, Firefox and WebKit against the built Storybook, on a developer's machine before a kit release or a kit pull request (never in the kit's CI, which runs lint, types, unit tests and the Storybook build); the pull request or release notes record the result. A project does not repeat these tests for a kit component and does not test the kit's markup, variants or styling.
- **A component that only composes kit components or native elements has no keyboard or axe test in the project**: it narrows an API, sets a variant, arranges or adds markup, and the behaviour it shows is the kit's or the browser's. Its story is its catalogue entry.
- **A project component with interactive behaviour of its own is tested like any code that does something** ([Project interactive components](frontend.md#project-interactive-components)): a Playwright test of the keyboard contract of the WAI-ARIA pattern it implements (the keys, the focus movement and the focus return the pattern lists) and an `@axe-core/playwright` scan of each state its stories show (closed, open, disabled, invalid), against the project's built Storybook. These tests run on a developer's machine, never in the project's CI (Jenkins); the pull request records the result (what ran, in which engines, pass or fail).
- **Every component and every variant has a story**, in the kit and in the project: each project composite and each variant it exposes has a story, in each state that differs (default, disabled, invalid, loading, empty where they exist). The stories are the catalogue, not tests, and the scans above run over them. A pull request that adds a composite or a variant without a story is incomplete.
- **Visual review is against the design.** The built result is compared with the Pencil screenshots of the same frames at **390 and 1440 px**, side by side, before a person reviews it; the comparison states what differs and why. A deliberate difference is recorded on its row in `docs/design-system/` ([Design to component map](frontend.md#design-to-component-map)).
- A visual review is not an automated screenshot assertion: no test compares pixels against the design, and no test asserts a token value, a class name or a computed style.
- The screen-reader pass that precedes the kit's 1.0 (combobox, date picker, menu, dialog) is the kit's. A project neither schedules nor repeats it, and reports a screen-reader problem of a kit component as an issue in the kit.
- A failing axe scan of a kit component in a project's Storybook is a kit defect, reported there; the project does not hide it with a disabled rule ([Design-system exceptions](frontend.md#design-system-exceptions)).
