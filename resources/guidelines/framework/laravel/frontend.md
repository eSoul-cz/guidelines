---
title: Frontend
order: 150
summary: Vite and asset builds, pnpm and the frontend commands that hold for every Laravel user interface.
---
# Project guidelines - Frontend

## Stack

Vite builds the frontend assets on Node with pnpm. `package.json` and its lockfile are authoritative for versions ([tools.md](tools.md#versions)).

A Filament admin panel is a separate user interface: the Inertia and Vue rules do not apply to it. Only the Vite and command rules of this file hold for its theme; the theme's CSS follows the Filament layer.

## Vite and bundling

- Vite builds the frontend assets with the Laravel plugin (`@vite` in Blade views, the Laravel Vite entry points); `pnpm build` is part of CI.

## Frontend commands

- pnpm is the only package manager ([dependencies.md](dependencies.md#pnpm-repositories)).
- Vite builds the assets: `pnpm dev` serves them during development and `pnpm build` produces the production build that CI runs ([deployment.md](deployment.md#pipeline)).
