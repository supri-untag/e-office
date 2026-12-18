---
name: anti-slop
description: Improve UI and product copy when the user requests anti-slop, a less generic design, visual polish, or clearer writing. Apply to the requested screen or text; do not redesign unrelated pages or trigger on backend-only work.
---

# Anti-slop

Start from the user's reference, existing brand, audience and actual task. Preserve explicit style choices; do not impose a universal minimalist or decorative style.

For UI work:
- Inspect the rendered screen when browser tools are available, nearby templates, shared styles and existing components before editing. Find the concrete issue: weak hierarchy, excessive whitespace, repetitive cards, poor contrast, unclear status, cramped forms or missing next actions.
- Choose a coherent visual direction grounded in the product. Use a restrained type scale, consistent spacing and meaningful color hierarchy. Reuse installed icon libraries and tokens before adding assets or dependencies.
- Do not fill empty space with arbitrary gradients, oversized headings, decorative badges, fake charts or generic hero sections. Each addition should help the user understand content or perform an action.
- Show real status from application data. Do not invent notification counts, completion percentages, testimonials, statistics or verification badges. Distinguish saved state from unsaved form changes.
- Use icons with understandable text labels; provide accessible names for icon-only controls. Keep focus states, validation errors, loading and empty states legible. Do not rely on color alone.
- Preserve routes, authorization, validation and form behavior. Check mobile wrapping, long names, empty data and disabled controls. Shared styling should not accidentally change unrelated public or authentication screens.

For copy:
- Use concrete labels and short explanations tailored to the action. Remove unsupported claims, filler, repeated introductions and exaggerated marketing language.
- Match the product's language and terminology. Do not silently translate the whole interface or alter factual dates, amounts or requirements.

Verify the relevant build and existing tests. Inspect desktop and mobile rendering when possible; report clearly when visual inspection was unavailable. Summarize observable changes rather than claiming the result is polished without evidence.
