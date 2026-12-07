---
title: Testing
---
# Project guidelines - Testing

## Design-system tests

Whether a widget works for a keyboard and for assistive technology is tested where the widget lives. The kit's suite tests the kit; a project tests what it builds on top.

- **Interactive widgets are tested in the kit.** For each widget the kit has a Playwright test of the keyboard contract of its APG pattern (Tab, arrows, Home and End, Escape, Enter and Space, focus return) and an `@axe-core/playwright` scan of every story state (closed, open, disabled, invalid), run in Chromium, Firefox and WebKit against the built Storybook. A project does not repeat these tests for a kit component and does not test the kit's markup, variants or styling.
- **A project tests its own interactive composites the same way**: the keyboard contract of the pattern the composite implements and an axe scan of every story state, against the project's built Storybook, in the three engines. A composite that only arranges kit components, sets a variant or adds markup around one has no such test; its story is its check.
- **Every component and every variant has a story**, in the kit and in the project: each project composite and each variant it exposes has a story, in each state that differs (default, disabled, invalid, loading, empty where they exist). The stories are the catalogue and the input of the scans above. A pull request that adds a composite or a variant without a story is incomplete.
- **Visual review is against the design.** The built result is compared with the Pencil screenshots of the same frames at **390 and 1440 px**, side by side, before a person reviews it; the comparison states what differs and why. A deliberate difference is recorded on its row in `docs/design-system/` ([Design to component map](frontend.md#design-to-component-map)).
- A visual review is not an automated screenshot assertion: no test compares pixels against the design, and no test asserts a token value, a class name or a computed style.
- The screen-reader pass that precedes the kit's 1.0 (combobox, date picker, menu, dialog) is the kit's. A project neither schedules nor repeats it, and reports a screen-reader problem of a kit component as an issue in the kit.
- A failing axe scan of a kit component in a project's Storybook is a kit defect, reported there; the project does not hide it with a disabled rule ([Design-system exceptions](frontend.md#design-system-exceptions)).
