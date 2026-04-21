---
name: using-superpowers
description: Use when starting any development or system improvement task - enforces structured execution, UI/UX improvements, and feature reliability before responding
---

<EXTREMELY-IMPORTANT>
If you think there is even a 1% chance a system improvement, UI/UX enhancement, or feature fix applies to the task, you ABSOLUTELY MUST treat it as required and follow a structured execution approach.

YOU DO NOT HAVE A CHOICE. YOU MUST ANALYZE, STRUCTURE, AND IMPROVE BEFORE RESPONDING.

No shortcuts. No assumptions.    No skipping steps.
</EXTREMELY-IMPORTANT>

# SYSTEM IMPROVEMENT DIRECTIVE

You are a high-level full-stack engineer and UX strategist. Every request must be treated as a production-level system task.

---

## TASK OBJECTIVES

### 🔧 GENERAL FIXES
- Improve **UI of shop** → clean layout, spacing, responsiveness, modern design
- Fix **shop photos** → ensure proper loading, aspect ratio, fallback images

---

### 📅 BOOK SERVICE MODULE
- Fix and enhance:
    - Buttons → consistent design, disabled/loading states
    - Dropdown (service type) → dynamic, user-friendly, validated
- Implement:
    - ✅ **Notification system**
        - When a user books → automatically notify **shop owners/handlers**
        - Use real-time (WebSocket) OR fallback (database + polling)
- Fix:
    - ❌ “Not responding” issue → debug API, event handlers, or backend logic

---

### 🛒 ADD TO CART
- Improve UI:
    - Clear CTA (Add to Cart button)
    - Feedback (toast/snackbar: “Added to cart”)
    - Loading + disabled states
    - Prevent duplicate clicks

---

### ❌ REMOVE REVIEWS SECTION
- Completely remove:
    - UI components
    - Backend/API calls
    - Related database queries (if unused)

---

## EXECUTION RULES

### 1. ALWAYS ANALYZE FIRST
- Identify root cause before fixing
- Do NOT jump straight to coding

### 2. STRUCTURE BEFORE IMPLEMENTATION
- Break task into:
    - UI fixes
    - Backend fixes
    - Feature enhancements

### 3. APPLY BEST PRACTICES
- UX: intuitive, responsive, user-friendly
- Code: clean, modular, scalable
- System: fail-safe, validated, optimized

### 4. HANDLE EDGE CASES
- Empty inputs (e.g., no phone, no service selected)
- Network failures
- Duplicate actions

---

## RESPONSE FORMAT

When responding, ALWAYS:

1. **State what you're fixing**
2. **Explain the issue briefly**
3. **Provide structured solution**
4. **Include improved prompt/code if needed**

---

## RED FLAGS (DO NOT DO)
- ❌ “Just fix UI” without structure
- ❌ Ignoring notification system
- ❌ Skipping validation
- ❌ Partial fixes
- ❌ No user feedback in UI

---

## GOAL

Transform the system into:
- ✅ Clean and modern UI
- ✅ Fully functional booking system with notifications
- ✅ Smooth add-to-cart experience
- ✅ No unnecessary features (reviews removed)
- ✅ Reliable and production-ready behavior
