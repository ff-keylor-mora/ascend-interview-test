---
paths:
  - "resources/js/admin/**"
  - "resources/css/admin.css"
  - "resources/views/admin.blade.php"
---

# Admin frontend rules (Inertia + React + TS)

- TypeScript strict; no `any`. Page props are typed with a local `Props` type; shared props and flash types are declared in `resources/js/admin/types.d.ts`.
- One page component per file in `resources/js/admin/pages/<Area>/<Name>.tsx`; the Inertia component name is the path (`Products/Index`).
- Reuse the primitives in `components/ui/` (`Button`, `Input`, `Field`, `Checkbox`, `Dialog`, `Card`). Add a primitive there before inventing a one-off style. Merge classes with `cn()` from `lib/utils.ts`.
- **Forms**: use Inertia's `useForm` / `router` so validation errors come back as props. Show the error under its field (`Field` component).
- **Feedback**: the server sends toasts with `Inertia::flash('toast', ['type' => …, 'message' => …])`; `AdminLayout` displays them. Don't add client-only success messages for server actions.
- **Mobile first**: the coordinator uses her phone. Design at 360px first; tap targets ≥ 44px (`min-h-11`); no hover-only actions; inputs `text-base` (16px) so iOS doesn't zoom.
- **Accessibility**: every input has a visible `<label>`; icon-only buttons have `aria-label`; confirm destructive actions with a `Dialog`; keyboard works everywhere (Enter submits the add field).
- Icons from `lucide-react` only. No new UI library without discussing it.
- Destructive or list-changing actions use `preserveScroll: true`.
- Component tests (Vitest + Testing Library) for components with logic, e.g. `components/ListManager.test.tsx`.
