# Stage 3 — Clients and employees (design and plan)

## Decisions

- **Clients** carry a generated code (`CLI-00001`), a unique email, internal notes, private avatar and
  documents, a communication log and an activity timeline. Archiving is a soft delete that also
  disables the portal account; restoring does not re-enable it.
- **Portal invitation** creates a `Client` account and emails a password link. It refuses an email that
  already belongs to an account. A client's email change follows to the portal login only while that
  account has no staff access.
- **Employees** always sit on a user account (name, email, active flag and role live there). An
  existing account is linked only when the actor could manage it. The same escalation and
  last-Super-Admin rules as the Users screen apply.
- **Salary** needs `employees.financials` to see or change, is never written to the audit log (only the
  fact that it changed), and is stored as DECIMAL.
- **Export** is XLSX (openspout), behind `clients.export`; every cell is written as text so a value
  starting with `=` can never become a formula.
- Accounts that belong to a client or employee cannot delete themselves.
- **Deferred:** projects, contracts, invoices, payments, tickets and hosting on the client profile, and
  project/task figures on employees, arrive with the stages that own that data.

## Tasks (test first)

1. Tables, models, permissions (`clients.*`, `employees.*`), tests.
2. Clients: CRUD, filters, archive/restore, avatar, documents, communications, invitation, export.
3. Employees and departments.
4. Screens, translations, dashboard counts, browser check.
