# Daycare / ECC SaaS — Engineer product specification

**Audience:** Engineering (complements UI mockups).  
**Stack direction:** Laravel (API + jobs) + React (Vite); optional Inertia + React. Single backend for domain logic unless a later phase adds dedicated realtime infrastructure.

---

## Table of contents

1. [Product summary](#1-product-summary)
2. [Personas, RBAC matrix, row-level rules](#2-personas-rbac-matrix-row-level-rules)
3. [Functional requirements (bounded contexts)](#3-functional-requirements-bounded-contexts)
4. [Non-functional requirements](#4-non-functional-requirements)
5. [Data model (high level)](#5-data-model-high-level)
6. [State machines](#6-state-machines)
7. [Integrations](#7-integrations)
8. [API design principles](#8-api-design-principles)
9. [Domain events](#9-domain-events)
10. [Billing: two flows](#10-billing-two-flows)
11. [Product modules (prioritized)](#11-product-modules-prioritized)
12. [Multi-branch model](#12-multi-branch-model)
13. [Super admin impersonation](#13-super-admin-impersonation)
14. [UI / UX direction](#14-ui--ux-direction)
15. [Frontend surfaces](#15-frontend-surfaces)
16. [Observability and operations](#16-observability-and-operations)
17. [Testing and definition of done](#17-testing-and-definition-of-done)
18. [Milestones](#18-milestones)
19. [Open decisions (TBD)](#19-open-decisions-tbd)

---

## 1. Product summary

**Ages:** 1–6 (early childhood / preschool context).  
**Primary roles:** center staff (teachers, principals/admins), parents, platform super admin; optional finance and registrar.  
**Goals:** family-level money flows where it matters; clear **consent** with versioning and enforcement; **parent-visible operational truth** (attendance, who acted, announcements); **closed-loop workflows** (tickets, incidents); **exportable** and **API-accessible** data for schools that need it.

---

## 2. Personas, RBAC matrix, row-level rules

### 2.1 Role summary

| Role | Scope | Responsibilities (typical) |
|------|--------|----------------------------|
| **Super admin** | Platform (all tenants) | Create/configure **tenants** (schools). **SaaS subscription billing** (platform → school). Global policies. **May impersonate** center admin for support (see §13). |
| **Center admin / principal** | One **school (tenant)** — org and/or branch | **Provisioning:** branches, users (teachers, finance, branch admins, registrar). Operational data: rooms, children, families, staff; **announcements**; **school → parent** billing configuration; reports; consent configuration; workflows. |
| **Branch admin / principal** | One **branch** (if delegated) | Full ops **inside** `branch_id`: rooms, local staff assignments, branch reports, incidents/tickets; may join **message threads** with parents for that branch. |
| **Teacher** | **Room-scoped** (assigned rooms, branch-scoped) | Parent-first **attendance** + **assisted** check-in/out; diary; incidents; **appraisals**; **curriculum** updates; **message threads** for assigned children/classes. No school-wide parent-fee finance. |
| **Parent** | **Own children only** | Pay **school** invoices; consent; **threaded messaging** with teacher/principal; tickets; transparency views; announcements. |
| **Finance** | **That school only** (tenant) | **School → parent** invoices, payments, credits, reconciliation, statements. **Not** the platform SaaS invoice (that is super admin ↔ school billing contact). No pedagogy unless explicitly expanded. |
| **Registrar / student records** (optional) | School (org- or branch-scoped) | CRUD on **children/enrollments**, guardian links, documents—without full center-admin powers. Collapse into center admin in MVP if preferred. |
| **Org / group admin** (optional) | All branches under org | Cross-branch roll-up; omit in MVP if not needed. |

### 2.2 Row-level rules (examples)

- **Parent:** any `child_id` must satisfy `child_id ∈ guardian.linked_children` (via `FamilyMembership` / `ChildGuardian` graph).
- **Teacher:** `room_id ∈ assigned_rooms` and `branch_id` matches enrollment.
- **Finance:** all money operations scoped to `tenant_id`; optional further scope to `branch_id` if split billing per site.
- **Branch admin:** `branch_id` fixed to assigned branch(es).

### 2.3 RBAC matrix (resource × action × role)

Legend: **Y** = allowed, **—** = denied, **P** = partial / scoped (see notes), **S** = super admin only.

| Resource / action | Super admin | Center admin | Branch admin | Teacher | Parent | Finance | Registrar |
|-------------------|------------|--------------|--------------|---------|--------|---------|-----------|
| **Tenant** create/update/suspend | S | — | — | — | — | — | — |
| **Branch** CRUD | — | Y | P (own branch) | — | — | — | P |
| **Room** CRUD | — | Y | Y | — | — | — | P |
| **User / invite** (staff) | — | Y | P | — | — | — | — |
| **Child + enrollment** | — | Y | Y | P (read assigned) | P (own) | P (billing fields) | Y |
| **Guardian / family** | — | Y | Y | P (read) | P (own household) | P (billing) | Y |
| **Attendance** create (parent path) | — | — | — | — | Y (own) | — | — |
| **Attendance** create (teacher assist) | — | — | — | Y (assigned rooms) | — | — | — |
| **Appraisal** draft/publish | — | Y (templates) | P | Y (assigned) | R (published, own child) | — | — |
| **Curriculum / weekly plan** | — | Y (policy) | P | Y (assigned) | R | — | — |
| **Parent fee Invoice** | — | Y | P | — | R (own) | Y | — |
| **Payment** (parent gateway) | — | Y | P | — | Y (pay own) | Y | — |
| **SaaS subscription / platform invoice** | S | R (billing contact) | — | — | — | — | — |
| **Announcement** publish | — | Y | Y | — | R | — | — |
| **Message thread** | — | Y | Y | Y (assigned) | Y (own child threads) | — | — |
| **Incident / ticket** | — | Y | Y | Y (create, room) | Y (own, limited) | — | — |
| **Consent** type config | — | Y | P | R | Y (grant/withdraw own) | — | — |
| **Waitlist / lead** | — | Y | Y | R | — | — | Y |
| **Menu / allergy** admin | — | Y | Y | R | R | — | P |
| **Media gallery** upload/release | — | Y | P | Y | R (if consent) | — | — |
| **Audit / export** (PII) | S | Y (tenant) | P | — | — | P (financial export) | P |
| **Impersonation** | S | — | — | — | — | — | — |

**Notes**

- **P** always means “within scope” (tenant, branch, room, or own children).
- **R** = read-only where applicable.
- Fine-grained policies (e.g. finance **branch-scoped** vs org-wide) are locked in §19.

**Deliverable for engineering:** implement policies as Laravel Gates/Policies + query scopes; add automated policy tests per resource.

---

## 3. Functional requirements (bounded contexts)

Each module should ship with **testable acceptance criteria** (bullets below are minimum expectations).

### 3.1 Identity and access

- Login (email/phone per product choice); optional **MFA**; session timeout and refresh policy.
- Device/session list and **logout** (remote revoke optional).
- Password reset; rate limiting; audit of admin actions.

**Acceptance:** unauthorized API returns 401; forbidden scope returns 403 with stable error codes; sessions revocable.

### 3.2 Family and children

- CRUD for **Child**, **Guardian**, **Family**, relationships, **FamilyMembership**, **ChildGuardian** (custody, pickup rights).
- Merge duplicate guardians; archive or **withdraw** child with data handling per retention policy.

**Acceptance:** parent sees only linked children; staff see only tenant/branch/room scope.

### 3.3 Consent

- **ConsentType** with **versioning**; **ConsentRecord** (child + guardian + version + timestamps).
- **Enforcement:** features that need consent (e.g. media gallery) check active consent before expose.

**Acceptance:** revoke/withdraw updates effective date; audit trail immutable.

### 3.4 Attendance and pickup

- **AttendanceSession** / **AttendanceEvent**; **AuthorizedPickupPerson**.
- **Parent-first** check-in/out; **teacher-assisted** with `actor_role`, timestamp, optional reason; parent-visible truth.
- Exceptions (late, absent) and reports.

**Acceptance:** every event has actor + timestamp; teacher cannot act outside assigned rooms/branch.

### 3.5 Billing (two ledgers — see §10)

- **Parent fee:** plans, proration rules, **invoices** (family-level default with line items per child if siblings), **payments**, **credits**, **family statements**.
- **Platform SaaS:** subscription per tenant; metering (branches, children, seats); suspension on non-payment.

**Acceptance:** idempotent payment webhooks; reconciliation job; no mixing of Stripe customers for SaaS vs parent gateway in MVP.

### 3.6 Workflows

- **State machines** on invoice, incident, ticket, consent (see §6).
- Notifications on transitions; **immutable audit** on critical transitions.

### 3.7 Communications

- **Announcements** (targeting: org, branch, room; staff vs parent).
- **In-app messaging** (threads: parent ↔ teacher ↔ principal) — see §11.

### 3.8 Transparency (parent-facing)

- Define **exact** aggregates and fields (list in §19 until finalized).
- Minimum expectation: attendance summary, assisted check-in visibility, published appraisals/curriculum per policy, fee balance.

### 3.9 Open data

- Versioned API `/v1/...`; scopes; export formats; retention labels on exports.

---

## 4. Non-functional requirements

| Area | Requirement |
|------|----------------|
| **Security** | TLS everywhere; encryption at rest for PII where supported; secrets in vault/env; OWASP ASVS-style checklist for **auth** and **file uploads**. |
| **Privacy** | Retention policy; **delete child** workflow; distinguish backup retention vs live deletion. |
| **Performance** | e.g. p95 API &lt; 300ms for common reads; **pagination** on all list endpoints. |
| **Availability** | e.g. **99.5%** MVP target. |
| **Localization** | BM / EN; date and currency formatting (Malaysia default if applicable). |
| **Compliance** | PDPA (Malaysia) / GDPR if EU; **e-invoice / LHDN** only in a **named phase** if committed. |

---

## 5. Data model (high level)

**Core**

- `Organization` (tenant: school)  
- `Branch`, `Room`  
- `User`, `StaffProfile`  
- `Guardian`, `Family`, `FamilyMembership`, `ChildGuardian`  
- `Child`, `Enrollment` (child + branch + room + dates)

**Consent**

- `ConsentType`, `ConsentRecord` (child + guardian + version)

**Attendance**

- `AttendanceSession`, `AttendanceEvent`, `AuthorizedPickupPerson`

**Billing**

- `FeePlan`, `Invoice`, `InvoiceLine`, `Payment`, `CreditNote`, optional `LedgerEntry` (double-entry)  
- **Rule:** invoices belong to **Family** with **lines per Child** when sibling discounts apply (recommended default).

**Workflows**

- `Workflow` / `Ticket` / `IncidentReport` — status, transitions, attachments

**Audit and notifications**

- `AuditLog` (append-only)  
- `Notification`, `NotificationPreference`

**SaaS**

- `Subscription` / `Plan` (tenant-level), usage counters for metering

---

## 6. State machines

Transitions; **who can trigger** should be enforced in policy layer.

### 6.1 Invoice (parent fee)

```mermaid
stateDiagram-v2
  direction LR
  [*] --> draft
  draft --> issued : center_admin_or_finance
  issued --> partially_paid : payment_recorded
  partially_paid --> paid : balance_zero
  issued --> void : center_admin_or_finance
  partially_paid --> void : center_admin_or_finance
  paid --> [*]
  void --> [*]
```

### 6.2 Incident

```mermaid
stateDiagram-v2
  direction LR
  [*] --> draft
  draft --> submitted : teacher_or_admin
  submitted --> parent_notified : system_or_staff
  parent_notified --> acknowledged : parent
  acknowledged --> closed : staff_or_admin
  closed --> [*]
```

### 6.3 Concern ticket

```mermaid
stateDiagram-v2
  direction LR
  [*] --> open
  open --> in_progress : staff
  in_progress --> resolved : staff
  resolved --> closed : parent_or_staff
  closed --> [*]
```

### 6.4 Consent record

```mermaid
stateDiagram-v2
  direction LR
  [*] --> pending
  pending --> granted : guardian
  pending --> withdrawn : guardian
  granted --> withdrawn : guardian
  withdrawn --> granted : guardian
  note right of granted : effective_date stored
```

---

## 7. Integrations

- **Payment gateway (parent fees):** webhooks **idempotent**; reconciliation job; dead-letter for failures.
- **Payment gateway (SaaS):** Stripe (or similar) with tenant as customer; subscription webhooks.
- **Email / SMS / push** providers; template management.
- **File storage (S3-compatible)** for photos/docs; **virus scan** if uploads allowed.

---

## 8. API design principles

- Versioned **REST** `/v1/...` (or GraphQL with strict schema if chosen later).
- **OAuth2** or **API keys** with scoped permissions.
- **Pagination**, filtering, sorting on list endpoints.
- **`Idempotency-Key`** on POST for payments and invoice-creating operations.
- **Webhook signing secret**, retry policy, **dead-letter queue** for inbound partner webhooks.

---

## 9. Domain events

Use internal domain events to drive notifications and outbound webhooks:

- `ChildCheckedIn`, `ChildCheckedOut`
- `InvoiceIssued`, `PaymentCaptured`, `SubscriptionInvoicePaid`, `SubscriptionPastDue`
- `IncidentClosed`, `TicketResolved`
- `AppraisalPublished`, `MediaReleased`, `MessagePosted`
- `ConsentGranted`, `ConsentWithdrawn`

---

## 10. Billing: two flows

Do **not** mix ledgers or payment customers without clear naming and accounting separation.

```mermaid
flowchart LR
  subgraph platform [Platform SaaS]
    SuperAdmin[Super admin]
  end
  subgraph schoolTenant [School tenant]
    CenterAdmin[Center admin]
    FinanceRole[Finance]
    Parents[Parents]
  end
  SuperAdmin -->|SaaS subscription invoice| CenterAdmin
  FinanceRole -->|Parent fee invoices| Parents
```

1. **Platform → school:** SaaS **subscription** invoice to the school (billing contact). Failure → **suspend** or read-only per policy.  
2. **School → parent:** **Fee invoices** inside tenant using the school’s **parent** payment configuration (separate from platform Stripe customer in MVP).

**Implementation notes:** Laravel Cashier (Stripe) or equivalent for SaaS; tenant usage metering (`branch_count`, `active_children_count`, staff seats).

---

## 11. Product modules (prioritized)

### 11.1 Waitlist and enrollment pipeline

- Stages: e.g. `inquiry → tour → offered → enrolled | withdrawn`.
- `Lead` / `Inquiry`; link to `Child` on conversion; **pipeline per branch**.
- Convert to enrollment + room assignment; optional **deposit** invoice on offer.

### 11.2 Menu and allergies

- Weekly **menu** per branch; publish to parents; optional BM/EN.
- **Allergy/dietary** flags on child; staff see warnings; optional parent acknowledgment.

### 11.3 Photo / video day — consent-gated gallery

- Album/event per class/day; storage in object storage; consent type `media_publish`.
- Bulk upload; parents see only when consent valid; audit release; revoke behavior per retention policy.

### 11.4 Report cards / PDF (appraisals)

- Generate PDF from `Appraisal` + template (logo, period).
- Immutable version or hash stored for disputes.

### 11.5 In-app messaging (threads)

- `Conversation` / `Thread` with `tenant_id` + recommended **`child_id`** for context.
- Participants: parent, teacher(s), principal/branch admin; no parent-to-parent in v1 unless added later.
- Retention, export for disputes; push + in-app; audit staff access.

### 11.6 Announcements

- Center admin publishes; targeting org / branch / room; staff vs parent audiences; audit trail.

### 11.7 Teacher: appraisal and curriculum

- `AppraisalTemplate`, `Appraisal` with lifecycle draft → published → parent visible.
- Weekly curriculum/activity updates; optional branch-admin approval before parent visibility.

---

## 12. Multi-branch model

- `Organization` → `Branch` → `Room`.
- **Center admin** can manage **all branches** (branch switcher) or delegate **branch admin**.
- Children/staff primarily scoped to **branch**; finance may be org-wide or per-branch (§19).

---

## 13. Super admin impersonation

- Explicit **start/end**; persistent **banner** in UI.
- Audit: `impersonator_id`, `impersonated_user_id`, `tenant_id`, timestamps, optional support ticket id.
- Least privilege: only impersonated user’s abilities (or **read-only** mode optional).
- PDPA/GDPR: log access to child data during impersonation.

---

## 14. UI / UX direction

- **Premium, calm, warm** — not cold corporate; not overly childish.
- **Mobile:** bottom navigation (3–5 items), thumb-friendly targets, sticky primary actions.
- Shared **design tokens**; BM + EN; accessible contrast.

**Deliverable:** moodboard + component library (e.g. React + Tailwind / shadcn-style).

---

## 15. Frontend surfaces

- **Admin web** (responsive).
- **Teacher** web and/or mobile.
- **Parent** mobile-first **PWA** (native later); offline as stretch goal.

---

## 16. Observability and operations

- Structured logging; error tracking (e.g. Sentry); metrics (requests, queue failures, payment webhooks).
- Backups; **restore drill**; separate **dev / staging / prod**.

---

## 17. Testing and definition of done

- **Unit:** proration, state transitions, authorization policies.
- **Integration:** payment webhooks (SaaS + parent), critical API paths.
- **UAT scripts** per phase (e.g. parent pays sibling invoice and sees family statement; teacher-assisted check-in visible to parent).

---

## 18. Milestones

Delivery is split into **named phases** (see [PHASES.md](PHASES.md)). High-level product milestones:

- **MVP:** Phase 0–1 foundation + Phase 2 minimal attendance + parent read-only transparency + basic **school → parent** billing **or** reorder per business priority + SaaS subscription skeleton.
- **v1:** workflows (tickets/incidents), messaging, announcements (full).
- **v1.5:** curriculum/diary depth, appraisals, gallery.
- **v2:** open API, full export automation, integrations marketplace.

---

## 19. Open decisions (TBD)

Product must finalize the following; this section replaces scattered “finalize later” notes.

| Topic | Decision needed |
|-------|------------------|
| **Transparency** | Exact parent-visible aggregates and field list (name each field). |
| **Parent fee invoice** | Header at **Family** vs **Child** (recommend family + per-child lines for siblings). |
| **Multi-branch** | Org-wide vs per-branch **finance** and **admin**; include **org/group admin** in MVP or not. |
| **Finance vs center admin** | Overlap rules; finance **branch-scoped** vs org-wide. |
| **MFA** | Optional vs required for staff/parents; rollout policy. |
| **Teacher-assisted check-in** | Required reason codes; parent notification (immediate vs digest). |
| **Impersonation** | Read-only default vs full; max duration; mandatory support ticket ID. |
| **Appraisal** | Rubrics by age; edit after publish; parent notification. |
| **SaaS plan limits** | Behavior at cap (hard stop vs overage invoice). |
| **Announcements** | Full audience matrix (org vs branch vs room; staff vs parent). |
| **Messaging** | Thread model (per `child_id` vs class); principal always in vs invite-on-escalation; retention; file attachments allowed or not. |
| **Registrar vs center admin** | Split responsibilities; MVP may use center admin only. |
| **LHDN / e-invoice** | Only commit in a **named phase** with integration scope. |

---

## Document control

| Version | Date | Notes |
|---------|------|--------|
| 0.1 | — | Initial engineer spec from product plan |

Copy this file into **Notion**, **Confluence**, or **Google Docs** for stakeholders; keep the Git-tracked `docs/PRODUCT_SPEC.md` as the engineering source of truth.
