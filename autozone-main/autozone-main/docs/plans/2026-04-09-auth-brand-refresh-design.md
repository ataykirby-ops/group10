# Auth Brand Refresh Design

**Date:** 2026-04-09

## Goal

Redesign the login and registration experience so it feels premium, consistent, and modern, while removing every remaining legacy brand reference across the project.

## Approved Direction

**Premium Service Lounge**

- Deep navy backgrounds with warmer metallic highlights.
- Stronger typography and spacing for a calmer, more premium first impression.
- One shared auth visual language across unified login, admin login, customer login, registration, and password recovery pages.
- Cleaner brand copy centered on `Cavite Auto Supplies & Services`.

## Visual Thesis

The auth flow should feel like a refined automotive service brand: confident, polished, and trustworthy. Instead of flat white cards floating on a dark background, the experience should use layered surfaces, softer gradients, controlled glow, and a more deliberate editorial hierarchy.

## Content Direction

- Brand lead: `Cavite Auto Supplies & Services`
- Admin-facing copy: `Operations Portal`, `Team Access`, `Owner Setup`, `Password Recovery`
- Customer-facing copy: `Customer Access`, `Create Your Service Account`, `Return to Your Dashboard`
- Remove every old-brand label, placeholder, page title, report header, sidebar label, and ordering label.

## UX Scope

### Auth refresh

- [C:\xampp\htdocs\jc\views\auth\unified_login.php](C:\xampp\htdocs\jc\views\auth\unified_login.php)
- [C:\xampp\htdocs\jc\views\auth\admin_login.php](C:\xampp\htdocs\jc\views\auth\admin_login.php)
- [C:\xampp\htdocs\jc\views\auth\customer_login.php](C:\xampp\htdocs\jc\views\auth\customer_login.php)
- [C:\xampp\htdocs\jc\legacy_modules\register.php](C:\xampp\htdocs\jc\legacy_modules\register.php)
- [C:\xampp\htdocs\jc\legacy_modules\customer_register.php](C:\xampp\htdocs\jc\legacy_modules\customer_register.php)
- [C:\xampp\htdocs\jc\legacy_modules\customer_register_simple.php](C:\xampp\htdocs\jc\legacy_modules\customer_register_simple.php)
- [C:\xampp\htdocs\jc\legacy_modules\admin_register.php](C:\xampp\htdocs\jc\legacy_modules\admin_register.php)
- [C:\xampp\htdocs\jc\legacy_modules\forgot_password.php](C:\xampp\htdocs\jc\legacy_modules\forgot_password.php)
- [C:\xampp\htdocs\jc\legacy_modules\reset_password.php](C:\xampp\htdocs\jc\legacy_modules\reset_password.php)
- Shared auth styling in [C:\xampp\htdocs\jc\assets\css\style.css](C:\xampp\htdocs\jc\assets\css\style.css) or a dedicated auth stylesheet if cleaner.

### Brand cleanup

- Replace the legacy brand token in headers, titles, docs, seeded emails, ordering labels, and report copy.
- Rename the old ordering label to neutral product language such as `Direct Ordering` where appropriate.

## Interaction Direction

- Soft entrance motion for hero and form containers.
- Strong focus states on inputs.
- Tab transitions that feel responsive without being noisy.
- Hover states that add depth rather than color clutter.

## Constraints

- Preserve existing form actions, routes, and PHP behavior.
- Keep pages responsive for mobile and desktop.
- Do not introduce purple accents or generic SaaS card-grid styling.
- Maintain simple markup where possible because these pages are a mix of MVC views and legacy PHP templates.

## Verification

- Add a regression script that fails while any legacy brand string remains in the repository.
- Syntax-check all touched PHP files.
- Visually verify the updated auth screens in a browser after implementation.
