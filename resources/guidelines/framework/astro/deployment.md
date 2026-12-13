---
title: Deployment and runtime
order: 140
summary: Delivery of a static Astro site (deployStaticSite, or the publisher of a CMS site deployed by Jenkins through Komodo), the shared pipeline steps, the publish flow (DEPLOY_SCHEME, failures, rollback), incremental builds, the internal CMS API, sites and their tokens, build arguments, preview protection, one NGINX site with the backend, proxy and headers.
---
# Project guidelines - Deployment and runtime

Astro runtime detail added to the deployment scheme. The `Jenkinsfile` is one call of the shared `astroPipeline` step ([Pipeline steps](#pipeline-steps)), which runs the checks of [tools.md](tools.md#jenkins-checks-stage) first and then delivers on the deploy branches. A site is **static**: what goes live is a built `dist/` directory, installed as a release, and the host NGINX serves it. On a site with a CMS the site's publisher builds it on the server; Jenkins builds and deploys only the code.

## Delivery paths

Two paths, chosen by whether the site has a CMS. Both end in the same server layout: `releases/<id>/` below the stack's release root holds the complete build and `current` is a link that is switched atomically, so the previous version stays live until the new one is complete. No path puts a container on the request path: NGINX serves the files of `current`.

### Site with a CMS: the publisher

The default (`C-headless`): a static Astro site and a Laravel/Filament backend that publishes it. The two halves come from the templates `astro-cms-frontend` and `laravel-cms`, tied together by the root template `astro-cms` ([Repository layout](architecture.md#repository-layout)). The site is built on the server by its **publisher**, a long-running container of the frontend's Komodo stack (shape `static-publisher`). Jenkins builds and deploys the publisher's code, never content.

```text
push to a branch with a deploy rule
  └─ Jenkins (the frontend repository), astroPipeline in mode publisher
       ├─ Checks stage, on the fixture
       ├─ publisher image from publisher/Dockerfile (GIT_COMMIT = the commit) → rg.fr-par.scw.cloud/app-images/<app>
       └─ deployKomodoStack → the site's stack
            └─ the new publisher builds the current export and installs it; the post-deploy hook waits for that release

Save (DEPLOY_SCHEME=auto) or Publish (manual) in the backend
  └─ POST /publishes to publisher-<site key>:8787 on the project network
       └─ astro build (export over FastCGI) → verify-dist → static-site-release.sh install → current
```

- **Process 1 of the publisher** is a small Go listener from the template (`publisher/`): it idles at a few MB and spawns the build (`scripts/publish-build.sh`) only when the backend asks for one. It runs without an init process, reaps the orphans of its builds and makes itself not dumpable, so a build (third-party code, the same user) reads neither its tokens nor its memory. A project keeps it that way and changes it only together with its Go tests.
- **No image carries a built `dist/`.** The publisher image holds the source, `node_modules` and the release script, never a built site or a secret, so a code deploy can never overwrite newer content. A project MUST NOT add a step that deploys a `dist/` built elsewhere to a site with a publisher. `publisher/Dockerfile.dockerignore` keeps host `node_modules`, `.env`, runtime data, `docs/`, source photos and tests out of the build context; native modules are installed inside the build, for the target platform.
- **A code deploy reaches the site through the publisher's start.** The new publisher builds the current export in full (`astro build --force`), verifies it and installs it. The stack's post-deploy hook waits up to 11 minutes until `/.well-known/release` names a release of the deployed commit (`r<UTC time>-<7 hex of the commit>`); otherwise it fails the deploy and the previous release stays live. A code deploy while the backend is down therefore fails and changes nothing.
- **Every build** runs `astro build`, `scripts/verify-dist.mjs` and `static-site-release.sh install`: the same release layout, script and lock as `deployStaticSite`, so the hashed `_astro` files are shared between releases. A failed step leaves `current` untouched; a build over 10 minutes (`PUBLISHER_BUILD_TIMEOUT`) is killed with all its processes and reported failed.
- **State.** The named volume at `node_modules/.astro` holds Astro's cache and the publisher's state file, kept across deploys; a publish cut off by a restart is built again. The site holds no other state: the CMS media are the backend's public directory ([Reverse proxy and TLS](#reverse-proxy-and-tls)), mounted read-only into the publisher for its checks.
- **Limits:** `mem_limit` 1 GiB and 1 CPU, 2 allowed by the manifest's `cpus`. Logs are JSON lines on stdout, collected into Loki.

### Site with a CMS: Jenkins fallback

`CMS_BUILD_TRIGGER=jenkins` in the backend is an opt-in, recorded with its reason in the project's decisions: a publish starts the frontend's Jenkins job instead of the publisher. It needs `DEPLOY_SCHEME=manual` (the backend refuses to start with `auto`), `astroPipeline` in mode `image` and a `static-image` stack. The mode and the manifest change together, because neither stack runs the other's image.

- The root `Dockerfile` builds and verifies the site in its build stage (`pnpm install --frozen-lockfile`, `pnpm build`, `pnpm verify`, with the real export read with the export token, a Jenkins credential) and copies only that verified `dist/` into a final stage `FROM scratch`: no operating system, no server, no source, no secret. The stack's deploy hook copies the assets into a new `releases/<id>/` and switches `current`; a failed copy leaves the previous release live.
- One publish of a site at a time: concurrent builds of the job are disabled, because two publishes would overwrite each other's release. The job reports the result to the backend's callback, best effort; it never fails the build.
- The job reads the export over the backend's public address, so the backend keeps `/cms-api/` open and **`CMS_API_ALLOWED_IPS` MUST contain the build agent's address**, recorded in `README.md`. A changed agent address makes the export answer 403 and blocks every publish until the list is updated.
- **Rollback** is redeploying the previous image (`previous-<stack>`, [Environments and releases](#environments-and-releases)). **Target.** A deploy hook that copies the assets by hand does not share the hashed `_astro` files between releases, so a page opened before the switch gets a `404` for a lazy chunk until a reload; the hook SHOULD run `static-site-release.sh install`. Which hook a stack runs is recorded in its manifest.

### Site without a CMS: static release

For `A-static`, a truly static site. There is no image and no Komodo stack.

A push to a branch with a deploy rule starts the Jenkins job: install, the checks (which include `pnpm build` and `pnpm verify`), then `deployStaticSite` uploads `dist/` to a new `releases/<id>/` directory of the server, shares the hashed `_astro` files between releases, switches the `current` link atomically and prunes old releases. A failed build leaves the previous version live; `rollbackStaticSite` re-points `current` to the previous or a named release. The manifest uses the `static-release` shape.

### Exceptions: SSR and `D-static-api`

`B-admin` (SSR on Node) has the `astro-ssr` template and `D-static-api` has none; the ADR of either names how it is delivered. An SSR image follows the scheme like any application image, and the `astro-ssr` template implements it:

- It is built with `dockerBuildMultiArch` and deployed with `deployKomodoStack`; the image holds only what runs, runs as an unprivileged user under an init process, has a healthcheck and stops gracefully on `SIGTERM`.
- Where the host NGINX serves client files, the deploy hook copies them out of the image into the run directory (`./client`) on **every** deploy, so a new image never leaves the old site behind.
- Settings validation runs before the server listens, and an invalid setting exits the container. Migrations run next and a failing migration does not stop the container ([production start entrypoint](#the-production-start-entrypoint)): the start logs `MIGRATION FAILED` on standard error and the server listens anyway. The start never runs the seeds; a developer runs them by hand in the container (`node src/server/seed.ts`; the image holds no pnpm).
- Persistent state (database, uploads, form backups, logs) is bind-mounted from the stack's run directory (`./data` in the `node-http` shape) and listed in `README.md`; the infrastructure's backups cover it.

### Pipeline steps

The steps live in the shared Jenkins libraries (eSoul-cz/jenkins-libraries); each has a `.txt` with its parameters, stage names and validation.

- `astroPipeline` (`pipelines` library): the whole `Jenkinsfile`, in one call. Mode `static` runs the checks and then `deployStaticSite` for a site without a CMS; mode `publisher` runs the checks on the fixture, builds the publisher image from `publisher/Dockerfile` (`dockerBuildMultiArch`) and redeploys the stack (`deployKomodoStack`); mode `image`, the [Jenkins fallback](#site-with-a-cms-jenkins-fallback), verifies the build, builds the `FROM scratch` image from the verified `dist/` and redeploys the stack, with the report of a CMS publish back to the backend (the `cms` callback). A site configures only what differs from its defaults. A build that changes only documentation (`docs/`, Markdown at the top of the repository, `.github/`, agent and tool files; not content under `src/`) runs only the `Guidelines check` and, on a deploy branch, builds and deploys nothing (`changeFilter`, on by default); a CMS publish through the Jenkins fallback and `Build Now` always run everything.
- `Guidelines check`: a stage of `astroPipeline`, on by default when the project has `esoul-guidelines.lock` (`guidelinesCheck: false` opts out); it runs `esoul-guidelines check` with the installer version the lock records, so a Node-only repository needs no PHP project around it.
- `deployStaticSite` (`deploy` library): the atomic release of the path without a CMS. With `verify` it checks the live site after the switch (the release marker of the new release, the HTML and hashed-asset cache headers: HTML `no-cache`, hashed assets immutable) and switches back to the previous release when the check fails.
- `rollbackStaticSite` (`deploy` library): re-points `current` atomically to the previous release or a named one, on a site of either path; nothing is deleted.
- One server layout and one release script (`static-site-release.sh`) for every path: `deployStaticSite`, `rollbackStaticSite`, the publisher and the Komodo copy hook of an image run the same file.
- `astroCmsPipeline` is not a step: a CMS site is `astroPipeline` in mode `publisher` (`image` for the Jenkins fallback).

### Publish flow (archetype `C-headless`)

A publish is not a code change: it builds the deployed code with the current content and needs no pull request ([How an application reaches production](#how-an-application-reaches-production)). The backend's `CMS_BUILD_TRIGGER=publisher` (the default) sends it to the site's publisher, with no Jenkins build; the opt-in alternative is the [Jenkins fallback](#site-with-a-cms-jenkins-fallback).

- **The trigger.** The backend posts the publish to `CMS_PUBLISHER_URL` (default `http://publisher-{site}:8787`) with the site's publisher token. A publish may start while another one runs: the publisher builds one at a time and coalesces what arrives during a build into the next one, so the latest content wins and every publish of a batch gets the result of its build. The wire contract is `docs/contract.md` of the monorepo, "Publisher API".
- **`DEPLOY_SCHEME`**, in the backend's environment (its manifest):
  - `auto`, the template's default: every accepted change publishes the sites it affects once no change came for `CMS_AUTO_PUBLISH_DEBOUNCE` seconds (3), but at most `CMS_AUTO_PUBLISH_MAX_WAIT` seconds (30) after the first. Accepted changes are a page saved, created, deleted or restored; a revision approved or restored; a change of a page's sites, order or menu flag; site settings; a shared block; from the admin and the AI connector alike. A draft, a pending assistant proposal and a save that leaves the site's export hash equal to its last successful publish publish nothing. Debouncing needs a real queue connection (`database`, `redis`).
  - `manual`: the **Publish** button, next to the changes accepted since the site's last successful publish.
  - With `auto`, editing is publishing: a site whose content MUST be reviewed before it goes live uses `manual`. `auto` needs the publisher, so the backend refuses to start with `CMS_BUILD_TRIGGER=jenkins`.
  - Content a project adds to the export changes through the model events that call `ContentChanges::touch()`, so that both schemes see it.
- **What the editor sees.** In `auto`, a save that changes what a site shows answers "Saved. Publishing…", and a database notification says live or failed when the build reports. The Publish page shows each site live (with the time of its release), publishing (with whose change started it) or failed (with the end of the build log); the history names each publish's trigger (`auto`, `manual`, or `start`, the build at a publisher's start), and administrators get **Rebuild now**, a manual publish of the current content. In `manual`, the Publish button starts the publish and the page shows its state. Either way a publish is live in seconds.
- **Failures.** The previous release stays live in every one:
  - export problems (no home page, an image without alt text): nothing is published; the backend names the problems (to the editor after the save in `auto`, on the Publish page in `manual`), and the next valid change publishes;
  - a failed build: the publish is marked failed with the end of the build log, and the editor and the administrators are notified. It is not retried, since the same content fails again: the next change or **Rebuild now** tries again;
  - the publisher unreachable: the backend retries after 10 s, 60 s and 5 min, then marks the publish failed and notifies;
  - a lost callback: **Refresh status** asks the publisher (`GET /publishes/{id}`; a publish it does not know is failed), and a publish with no result after `CMS_PUBLISH_TIMEOUT` minutes (default 10) is marked failed;
  - a publisher restarted mid-build builds the cut-off publish again from its state file, instead of reporting it failed.
- **Rollback:**
  - files: `rollbackStaticSite` with `deployPath` set to `<run directory>/site`, or the release script's `rollback`, re-points `current` to the previous release. The backend is not told, so the next publish (in `auto`, the next accepted change) builds the current content again;
  - code: redeploy the previous image (`previous-<stack>`); the publisher starts with the old code and builds the current content;
  - content: restore a page revision in the backend and publish (in `auto` the restore publishes itself).
- In the publisher and in CI the build fails when the export is unreachable or invalid; it never falls back to a fixture or to old data ([content.md](content.md#c-headless-edited-in-a-separate-backend)).
- The backend is reached on a subdomain (RECOMMENDED) or under a path such as `/admin`; the project records which in `CONTEXT.md` ([Reverse proxy and TLS](#reverse-proxy-and-tls)). The publish path is the same in both: it never leaves the project network.

### Incremental builds (archetype `C-headless`)

- **Off by default** while Astro's `experimental.incrementalBuild` is experimental. `PUBLISHER_INCREMENTAL=1` in the publisher stack's `env` turns them on for one site; turn them on only for a site whose warm build takes more than about 5 s, since a small site gains nothing.
- **The cache key.** A page is copied from the previous build when its key and its code are unchanged. The key (`src/lib/cms/site.ts`) is the digest of the page's export entry, where shared blocks are inlined, and a hash of what every page renders besides its own content: the site, its language's settings and menu, its language links and `hreflang`. A wrong key ships a stale page without an error, so a change to what a page renders MUST change `pageKey` too. The sitemap, `llms.txt`, `robots.txt` and the 404 pages render on every build.
- **The guards:**
  - the build at the publisher's start (each code deploy) and one build every `PUBLISHER_FORCE_INTERVAL` (default 24 h, the nightly full build) render everything (`astro build --force`);
  - the compare guard: when idle, at most every `PUBLISHER_COMPARE_INTERVAL` (default a week), the publisher builds the content of the live incremental release in full and compares the two (`scripts/publish-build.sh --compare`). A difference is logged as an error ("the incremental release differs from a forced build"), which Grafana alerts on, and the next build is forced, which repairs the site.

### The CMS API stays internal (archetype `C-headless`)

- **The project network.** The backend and its publishers share a Docker network of their own, `prj-<project>` (manifest key `project_network`): the backend joins it as `cms`, each publisher as `publisher-<site key>`. A publisher is on no other network and publishes no port, so neither another app's container nor the internet reaches it.
- **The publisher reads the backend over FastCGI** (`cms:9000`, the protocol of its php-fpm), with no web server in between. The build's `CMS_API_URL` points at the publisher's own gateway (`127.0.0.1:8788`), which forwards only reads of `/cms-api/` and serves `/_cms/` (the build's media checks) from the backend's media directory, mounted read-only. The callbacks use the same client.
- **The backend's public NGINX site refuses `/cms-api/`** with a 404 (manifest key `nginx.refuse_cms_api`), so the export and the callbacks answer only on the project network. Every backend whose sites publish through publishers MUST have it; only the [Jenkins fallback](#site-with-a-cms-jenkins-fallback), which reads the export over the public address, leaves it off.
- **The tokens are the control.** `CMS_API_ALLOWED_IPS` is no control over FastCGI (the gateway sets the client address), so it stays empty.
- Nothing else reads the live export: the Jenkins checks build from the fixture, and a local build reads a local backend.

### Sites and their tokens (archetype `C-headless`)

One backend publishes one or more sites (**Sites** in its admin); one site is the N=1 case. Each site is built by a publisher of its own.

- **One stack per site.** Each site has its own `static-publisher` stack with its own domains, release root and publisher (manifest key `publisher.site`: the site key), so one site's failed build or queue never delays another. Sites MAY share one frontend repository and image: the stack sets `SITE_KEY`, and a build of another site's export fails. A site MAY have a repository of its own instead.
- **Tokens per site, in the backend's environment.** `<KEY>` is the site key in upper case, with `-` replaced by `_`:

  | Backend variable | Publisher variable | Use |
  | --- | --- | --- |
  | `CMS_SITE_<KEY>_EXPORT_TOKEN` | `CMS_API_TOKEN` | the site's export, read by its build |
  | `CMS_SITE_<KEY>_CALLBACK_TOKEN` | `CMS_CALLBACK_TOKEN` | the result of a build |
  | `CMS_SITE_<KEY>_PUBLISHER_TOKEN` | `PUBLISHER_TOKEN` | the backend's trigger to the publisher |
  | `CMS_SITE_<KEY>_JENKINS_JOB_URL` | | only with the Jenkins fallback |

- **The token chooses the site.** The export (`GET /cms-api/v1/export`) and the callback keep one URL for every site; a request's token decides which site it reads or reports, so a publisher can never read another site. A site without its tokens cannot be exported (404) or published, and the Publish page names the missing variables.
- Each pair holds the same value and is a secret of both stacks, listed in their manifests ([Configuration and secrets](#configuration-and-secrets)). A site added in the admin needs its tokens and its stack before its first publish.

## Build arguments

A static build bakes public values in at build time, so they come from the build's environment, never from a runtime `.env`: the `Jenkinsfile` for a site without a CMS and for the checks, the publisher stack's `env` (its manifest) for a site with a publisher. The process environment wins over a local `.env`, so neither needs a file:

| Build argument      | Source                            | Meaning                                                       |
| ------------------- | --------------------------------- | ------------------------------------------------------------- |
| `SITE_URL`          | `Jenkinsfile` or publisher `env`  | Canonical origin (feeds `site` in `astro.config.mjs`)         |
| `PUBLIC_NOINDEX`    | `Jenkinsfile` or publisher `env`  | `true` while the preview is protected                         |
| `PUBLIC_<NAME>`     | `Jenkinsfile` or publisher `env`  | Any other public value (analytics id, form endpoint URL); documented in `.env.example` |

- An empty analytics or consent id means the script is not included at all.
- Secrets (SMTP, database, captcha secret, API tokens) are **never** build arguments and never baked into an image or the build output. They belong to the backend's stack at runtime ([security-and-data.md](security-and-data.md#secrets)); a token the build itself needs, such as the export token, is a secret of the publisher's stack (a Jenkins credential in the Jenkins fallback).
- `.env.example` lists every variable with a placeholder.

## Preview protection

Until launch, the deployed site is a protected preview, as [public-website.md](public-website.md#preview-gate) requires. The Astro implementation:

- **HTTP basic auth** in the web server. The password is a secret: its home is a manifest secret, that is a Komodo variable ([Configuration and secrets](#configuration-and-secrets)), never the repository, the manifest or a rendered file; the NGINX site only enforces the authentication. It is a barrier against accidental visitors, but it is still a credential. `robots.txt` stays reachable without auth.
- **`PUBLIC_NOINDEX=true`** is the one switch: it puts `noindex` on every page, makes `robots.txt` disallow everything and builds no sitemap.
- The preview URL is recorded in `README.md`.

Switching protection off on the production stack is the launch step in the project's launch checklist: remove basic auth, set `PUBLIC_NOINDEX=false`, deploy, then verify headers, sitemap and indexability. Nothing else changes in the same deploy. The staging stack stays protected.

## Reverse proxy and TLS

- TLS ends at the load balancer; the site is HTTPS-only with HSTS, and `www` and non-`www` redirect to the canonical host. A static site has no upstream: the host NGINX serves `current` itself. An SSR site on Node is one of the specific cases the host NGINX reaches over plain HTTP (the `node-http` shape).
- **One NGINX site definition serves the frontend and the backend.** The backend is on a subdomain (**RECOMMENDED** and the default of the templates, for example `admin.<domain>`) or under a path of the site's domain (such as `/admin`, the documented exception); the project decides per application and records it in `CONTEXT.md`. The backend is reached over FastCGI like every PHP application; on a path, only the backend's own paths are routed to it (`/admin`, `/forms`, `/livewire*`, `/up`) and everything else is the static site. `/cms-api/` is refused in both variants ([The CMS API stays internal](#the-cms-api-stays-internal-archetype-c-headless)), except on a backend whose site publishes through the [Jenkins fallback](#site-with-a-cms-jenkins-fallback).
- The backend's session cookie is host-only: it is never scoped to the parent domain. On a **subdomain** that keeps the admin session away from the public site. Under a **path** of the site's domain a host-only cookie is still sent with every request to that host, so the cookie MUST be scoped to the backend's path (`Path=/admin`) or the backend moves to a subdomain.
- The proxy sends `X-Forwarded-Host`, `X-Forwarded-Proto: https` and an `X-Forwarded-For` that it **replaces**, not appends; an SSR site trusts forwarded headers only for its own domains (`security.allowedDomains`). Rate limits depend on the client address being right.
- The **Content-Security-Policy of a static site comes from Astro's `security.csp`** at build time (a `<meta>` tag per page; the build computes the hashes of inline scripts and styles, so no `unsafe-inline` is needed). `frame-ancestors` does not work in `<meta>`.
- nginx sets the other response headers on every response, static files included: `X-Frame-Options` (or `frame-ancestors` in a header CSP), `X-Content-Type-Options: nosniff`, `Referrer-Policy` and HSTS. In nginx, a `location` with its own `add_header` repeats the shared header snippet, because nginx drops inherited headers. HTML is served `no-cache`; hashed assets (`/_astro/*` and the media path) get a long, immutable cache.
- On `D-static-api`, a runtime API call from the browser needs the backend paths in `connect-src` of `security.csp`.
- On `C-headless`, NGINX serves the media under `/_cms/` from the backend's bind-mounted public directory on the same host (under the backend's run directory). The site makes no runtime call to the backend, but its media depend on that directory being readable by NGINX.
- A site with more than one language lists its non-default language codes in the manifest key `locales`, so that NGINX answers a missing page under `/<code>/` with that language's `/<code>/404.html`. A language missing from the key gets the default language's `/404.html`.
- Redirects from an old site live in this NGINX site, handed over in the pull request's deploy notes ([public-website.md](public-website.md#redirects-from-an-old-site)). A `B-admin` site MAY keep them in the application instead, managed in its admin ([architecture.md](architecture.md#server-code)).

## Forms in production

- The form's captcha keys are registered for the production domain, SMTP is configured from the backend's stack, and a test submission is sent and received after every launch-relevant deploy.
- The retention period for stored submissions is recorded in the project's decisions ([security-and-data.md](security-and-data.md#personal-and-client-data)); submissions kept in the database, the backup table or the last-resort file are all covered by it.
