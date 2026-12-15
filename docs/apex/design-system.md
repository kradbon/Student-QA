# Design system

Use native links for destinations and forms for mutations. The existing x-nav-icon allowlist uses currentColor and 1.8px strokes. Give the containing control an accessible name. Keep private content out of local storage. See screens/ for the guest baseline.

## Implementation

resources/css/study.css is imported by the Tailwind 4 entry. The light canvas, paper, ink, secondary, line and action tokens are #f7f7f5, #fff, #18181b, #52525b, #dededb and #b83b0b. The dark equivalents are #101113, #181a1e, #f4f4f5, #b4b7bf, #383c43 and #ff944d. The action foreground changes from white to charcoal. #f97316 marks selection and the original two-dialogue brand. Success uses teal with a check and text. Tailwind exposes paper, ink and action. Legacy surfaces still use the older palette variables.

Segoe UI falls back to system sans. Windows GlyphTypeface verified ғ, ӣ, қ, ӯ, ҳ and ҷ in segoeui.ttf with nonzero glyph indexes 698, 1597, 702, 1607, 712 and 1564. Use system fonts without redistribution, tabular figures, Consolas or monospace code, 76ch reading width and 12–16px labels and body. Heading scale is 20–44px. Default spacing is 24px, compact 16px. Cards use 12px corners. Motion respects reduced motion.

- x-brand and layouts.topbar supply the skip link, role navigation, theme, language, account and native dialog. Ctrl/Cmd+K outside editing surfaces opens search. Arrows move through destinations, Enter activates and Escape closes. Submit text to search. Theme and density use nonsensitive local preferences.
- x-question-row combines topic, status, date, excerpt, author, score and save. The compact preference hides excerpts. The narrow layout moves navigation into a menu. x-save-post submits an idempotent PUT or links to the library.
- x-editor provides labels, hints, keyboard bold, code fences, preview, optional tab-only draft handling and a plain textarea fallback. Preview and published Markdown share the server converter. Raw HTML is escaped. Remote images are removed. HTTP(S) links only.
- study-panel, study-tabs and study-row support empty, private, pending and review states. Native details reveals a card. The numbered atlas links have an equivalent ordered list. A standalone error template avoids querying the database on failure.
- The screenshot set is the current visual reference. A live component gallery, broader legacy icon cleanup and screen-reader review remain pending.
