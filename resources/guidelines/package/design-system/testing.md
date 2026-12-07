---
title: Testing
---
# Project guidelines - Testing

## Design-system tests

A test belongs where the behaviour is written. A widget's behaviour is tested by its spec; a component that only composes other components has none.

- **A copied widget carries its spec.** Each widget of the kit (dialog, menu, combobox, date picker and the like) comes with `<Name>.a11y.spec.ts` beside it: a Playwright test of the keyboard contract of its APG pattern (Tab, arrows, Home and End, Escape, Enter and Space, focus return) and an `@axe-core/playwright` scan of every story state (closed, open, disabled, invalid). `pnpm test:a11y` runs the specs in Chromium, Firefox and WebKit against the built Storybook (`pnpm storybook:build` first). They run on a developer's machine, **never in the project's CI** (Jenkins) and never from a Jenkinsfile.
- **A project that changes a widget's behaviour re-runs its spec locally** and records the result in the pull request (what ran, in which engines, pass or fail). Behaviour means the keyboard map, focus management, roles, states and properties; a change of look only needs the visual review below. A behaviour the project adds to the widget gets a case in the spec.
- **A project's own widget is tested the same way** ([Project interactive components](frontend.md#project-interactive-components)): its `<Name>.a11y.spec.ts` holds the keyboard contract of the WAI-ARIA pattern it implements (the keys, the focus movement and the focus return the pattern lists) and an axe scan of each state its stories show.
- **A pure composition has no keyboard or axe test.** A component that only composes other components or native elements, narrows an API, sets a variant, arranges or adds markup shows the behaviour of what it composes or of the browser. Its story is its catalogue entry. A project does not test the markup, variants or styling of a copied component.
- **Every component and every variant has a story**, copied or own, in each state that differs (default, disabled, invalid, loading, empty where they exist). The stories are the catalogue, not tests, and the scans above run over them. A pull request that adds a component or a variant without a story is incomplete.
- **Visual review is against the design.** The built result is compared with the Pencil screenshots of the same frames at **390 and 1440 px**, side by side, before a person reviews it; the comparison states what differs and why. A deliberate difference is recorded on its row in `docs/design-system/` ([Design to component map](frontend.md#design-to-component-map)).
- A visual review is not an automated screenshot assertion: no test compares pixels against the design, and no test asserts a token value, a class name or a computed style.
- A failing axe scan or a failing keyboard case of a copied widget is a defect of the project's copy: it is fixed there, not hidden with a disabled rule ([Design-system exceptions](frontend.md#design-system-exceptions)), and a fix that is general is offered back to `app-templates`.
