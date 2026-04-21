# Auth Brand Refresh Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Redesign the auth experience with a premium shared visual system and remove every remaining legacy brand reference from the codebase.

**Architecture:** Keep the existing PHP routes and form handlers intact, but consolidate the auth UI around one reusable visual language. Use a lightweight regression script to enforce the branding cleanup, then update the highest-traffic auth templates and finally sweep the remaining repo strings so the search stays green.

**Tech Stack:** PHP templates, shared CSS, legacy inline styles, minimal JavaScript, CLI verification with XAMPP PHP

---

### Task 1: Add the failing branding regression check

**Files:**
- Create: `C:\xampp\htdocs\jc\scripts\test_no_legacy_brand_strings.php`

**Step 1: Write the failing test**

Create a PHP script that recursively scans the repository, skips `.git` and `node_modules`, and exits non-zero when any file still contains the deprecated brand token.

**Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_no_legacy_brand_strings.php`

Expected: FAIL and print current legacy-brand matches.

**Step 3: Keep the failure output as the cleanup checklist**

Use the failing matches to drive the replacement sweep.

### Task 2: Build the shared auth visual language

**Files:**
- Modify: `C:\xampp\htdocs\jc\assets\css\style.css`
- Optionally create: `C:\xampp\htdocs\jc\assets\css\auth-experience.css`

**Step 1: Define the new auth design tokens**

Add premium auth palette, surface, radius, shadow, and spacing tokens, plus upgraded typography and motion helpers.

**Step 2: Add shared auth layout classes**

Create reusable classes for:
- page shell
- background glow layers
- hero copy block
- form panel
- segmented tabs
- input groups
- helper links
- compact secondary actions

**Step 3: Keep changes scoped**

Avoid breaking dashboard and admin pages that already use the shared stylesheet.

### Task 3: Refresh the primary auth entry points

**Files:**
- Modify: `C:\xampp\htdocs\jc\views\auth\unified_login.php`
- Modify: `C:\xampp\htdocs\jc\views\auth\admin_login.php`
- Modify: `C:\xampp\htdocs\jc\views\auth\customer_login.php`
- Modify: `C:\xampp\htdocs\jc\app\Controllers\AuthController.php`

**Step 1: Update copy**

Replace legacy wording and old placeholders such as `admin@caviteauto.local` with neutral branded copy.

**Step 2: Rebuild structure**

Use the new shared auth shell and form panel structure, with admin and customer tabs feeling like one system.

**Step 3: Preserve behavior**

Keep existing actions, CSRF tokens, validation messages, remember-me handling, and password toggles.

### Task 4: Refresh the registration and recovery pages

**Files:**
- Modify: `C:\xampp\htdocs\jc\legacy_modules\register.php`
- Modify: `C:\xampp\htdocs\jc\legacy_modules\customer_register.php`
- Modify: `C:\xampp\htdocs\jc\legacy_modules\customer_register_simple.php`
- Modify: `C:\xampp\htdocs\jc\legacy_modules\admin_register.php`
- Modify: `C:\xampp\htdocs\jc\legacy_modules\forgot_password.php`
- Modify: `C:\xampp\htdocs\jc\legacy_modules\reset_password.php`

**Step 1: Unify visual treatment**

Bring these pages into the same auth design system with stronger spacing, hierarchy, and branded copy.

**Step 2: Keep forms functional**

Preserve existing field names, actions, and client-side validation behavior.

**Step 3: Improve the small details**

Tighten placeholder copy, button labels, helper text, and fallback links.

### Task 5: Sweep the remaining legacy brand references

**Files:**
- Modify all remaining text files flagged by the regression script

**Step 1: Replace brand strings**

Update titles, sidebar labels, report headers, supply ordering labels, docs, and composer metadata so the old brand token is fully removed.

**Step 2: Use context-aware replacements**

- Old ordering label -> `Direct Ordering`
- report/header branding -> `Cavite Auto Supplies & Services`
- seed emails -> neutral brand-safe emails

**Step 3: Re-run the repository scan**

Confirm that the string no longer exists anywhere in tracked text files.

### Task 6: Verify syntax and visuals

**Files:**
- Test: touched PHP and CSS files

**Step 1: Run the branding regression again**

Run: `C:\xampp\php\php.exe C:\xampp\htdocs\jc\scripts\test_no_legacy_brand_strings.php`

Expected: PASS

**Step 2: Run PHP syntax checks**

Run `C:\xampp\php\php.exe -l` against every touched PHP template and controller.

**Step 3: Open the auth pages in a browser**

Verify desktop and mobile layouts, spacing, tab state, and button visibility.

**Step 4: Record any residual risks**

Call out pages intentionally left untouched, if any.
