---
title: Frontend
---
# Project guidelines - Frontend

## Tailwind CSS

- A Filament panel is themed with a Filament theme: a CSS file built by Vite and registered on the panel (`viteTheme()`), generated with `php artisan make:filament-theme --pm=pnpm` (without the option Filament uses npm and creates an npm lockfile). The panel keeps Tailwind CSS whichever styling layer the project has (`package/tailwind-shadcn`, `package/design-system` or none). The theme and the application's own Blade views follow these Tailwind token rules: Tailwind CSS is configured CSS-first, with no JavaScript Tailwind configuration; the tokens are declared in the Tailwind entry (`app.css` in a project with `package/tailwind-shadcn`, the theme's own CSS otherwise) as semantic colours; no hex values and no arbitrary values where a token or a standard utility exists. The design-system and Vue rules do not apply to them.
- Colours come from the panel's colour configuration and the semantic design tokens, not from hex values in the theme; a utility class does not override a Filament component's internals where a panel option, a colour or a theme token exists.
