# Satusehat-Inspired Public Theme Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restyle the complete public theme with an expressive, lightweight, SATUSEHAT-inspired visual system while preserving existing routes and behavior.

**Architecture:** Keep Laravel Blade templates and dynamic data intact. Add reusable visual classes/tokens in `resources/css/app.css`, then replace shared shell and page-level composition across the default theme.

**Tech Stack:** Laravel Blade, Tailwind CSS v4, Vite, Pest frontend feature tests.

**Spec:** This conversation and approved design: bright expressive layout, pale-teal/white bands, Instrument Sans, teal/lime palette, doctor search as primary hero action, emergency access prominent.

## Global Constraints

- Preserve existing routes, dynamic variables, form submissions, SEO metadata, JSON-LD, CMS pages, and admin behavior.
- No dependencies or external SATUSEHAT assets.
- Maintain 44px minimum touch targets, keyboard focus, 4.5:1 text contrast, reduced-motion support, and responsive 375/768/1024/1440 layouts.
- Use existing Blade/Tailwind conventions and Instrument Sans.

## Review Focus

- Mobile navigation and sticky header remain usable at 375px.
- Empty states and CMS entries render without assumptions.
- Emergency and doctor actions remain visible and correctly linked.
- Existing forms retain validation and submission behavior.
- SEO and JSON-LD remain valid after markup changes.

---

### Task 1: Establish theme tokens and shared shell

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/themes/default/layouts/app.blade.php`
- Test: `tests/Feature/Frontend/FrontendTest.php`
- Test: `tests/Feature/Frontend/SeoTest.php`

- [ ] **Step 1:** Add a Pest assertion that the public layout renders the mobile menu controls, active navigation semantics, emergency phone, and existing home JSON-LD.
- [ ] **Step 2:** Run `php artisan test --compact tests/Feature/Frontend/FrontendTest.php tests/Feature/Frontend/SeoTest.php`; expect the new assertion to fail until the shared shell markup is present.
- [ ] **Step 3:** Update global CSS tokens and reusable surface/header/footer utilities.
- [ ] **Step 4:** Refine header, mobile menu, footer, skip link, and divider markup while preserving routes.
- [ ] **Step 5:** Run the frontend tests and `npm run build`; expect both to pass.

### Task 2: Restyle primary public task pages

**Files:**
- Modify: `resources/views/themes/default/home.blade.php`
- Modify: `resources/views/themes/default/doctors/index.blade.php`
- Modify: `resources/views/themes/default/doctors/show.blade.php`
- Modify: `resources/views/themes/default/services/index.blade.php`
- Modify: `resources/views/themes/default/services/show.blade.php`
- Modify: `resources/views/themes/default/registration.blade.php`
- Test: `tests/Feature/Frontend/FrontendTest.php`

- [ ] **Step 1:** Add assertions for primary doctor-search copy, IGD access, schedule, service, and registration content.
- [ ] **Step 2:** Run the frontend test; expect new assertion to fail only if the expressive composition is missing.
- [ ] **Step 3:** Introduce pale-teal hero bands, bolder left-aligned hierarchy, restrained motifs, and consistent cards/tables/forms.
- [ ] **Step 4:** Run the frontend test and `npm run build`; expect both to pass.

### Task 3: Align remaining public pages and partials

**Files:**
- Modify: `resources/views/themes/default/about.blade.php`
- Modify: `resources/views/themes/default/careers-partners.blade.php`
- Modify: `resources/views/themes/default/archive.blade.php`
- Modify: `resources/views/themes/default/entry.blade.php`
- Modify: `resources/views/themes/default/search.blade.php`
- Modify: `resources/views/themes/default/errors/404.blade.php`
- Modify: `resources/views/themes/default/partials/post-card.blade.php`
- Modify: `resources/views/themes/default/partials/blocks.blade.php`
- Test: `tests/Feature/Frontend/FrontendTest.php`

- [ ] **Step 1:** Add assertions covering contact submission, article rendering, search results, and 404 recovery actions.
- [ ] **Step 2:** Run the frontend test; expect it to pass or expose a behavior regression to fix.
- [ ] **Step 3:** Apply the same bands, cards, typography, forms, states, and recovery actions without changing behavior.
- [ ] **Step 4:** Run frontend/SEO tests and `npm run build`; expect all to pass.
