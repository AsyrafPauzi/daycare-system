# Delivery phases

Work proceeds **in order**. Complete and sign off each phase before starting the next. Details in [PRODUCT_SPEC.md](PRODUCT_SPEC.md).

| Phase | Name | Scope (summary) | Status |
|-------|------|-----------------|--------|
| **0** | Tooling & skeleton | Laravel, Vite, React, `/v1/health`, tests pipeline | Done |
| **1** | Foundation & identity | Multi-tenant schema, Sanctum auth, roles, org/branch/room APIs, announcements (read), parent **my children**, policies, seeded demo | Done |
| **2** | Attendance & transparency | `attendance_events` (parent + staff assist), actor audit, assisted reason for staff, sequence rules, parent/teacher UI, room roster API | Done |
| **3** | School ↔ parent billing | Fee plans, invoices, payments (gateway + webhooks), family statements | Done |
| **4** | SaaS billing (platform ↔ school) | Tenant subscription, metering, suspend on non-payment | Done |
| **5** | Workflows & comms | Tickets/incidents, in-app threads, richer announcements | Done |
| **6** | Curriculum & media | Diary, appraisals, consent-gated gallery, PDF report cards | Done |
| **7** | Open API & exports | Partner API tokens (scopes), CSV exports | Done |

### Phase 1 — Definition of done

- [x] Users belong to an organization (tenant) with `UserRole`, or platform `super_admin`.
- [x] API: login/logout/me, register-school (onboarding).
- [x] API: organizations (super admin), branches & rooms (school staff), announcements list (scoped).
- [x] API: **GET** `.../my-children` for **parent** — read-only enrolled children + branch/room.
- [x] Laravel **policies** for organization access.
- [x] React shell: login, org context, announcements, **my children** when parent.
- [x] Seeded demo accounts documented in README.

### Phase 2 — Definition of done

- [x] Table **`attendance_events`**: organization, child, branch, room, actor user, **actor_role**, **event_type** (`check_in` / `check_out`), **occurred_at**, **assisted_reason** (staff).
- [x] **Sequence rules**: cannot double check-in; check-out requires open check-in (same calendar day, app timezone).
- [x] **Policies**: `ChildPolicy` (view/record attendance), `RoomPolicy` (`viewRoster`).
- [x] API: **GET|POST** `/organizations/{org}/children/{child}/attendance-events` (paginated history).
- [x] API: **GET** `.../branches/{branch}/rooms/{room}/enrolled-children` for staff roster.
- [x] Staff (teacher/admin) must pass **`assisted_reason`** on assisted actions; parents do not.
- [x] React: parent check-in/out + recent log; teacher roster + assisted actions.
- [x] Tests: `Phase2AttendanceTest`.

### Phase 3 — Definition of done

- [x] Tables **`fee_plans`**, **`invoices`**, **`invoice_lines`**, **`payments`** (manual + future gateway; `idempotency_key` on payments).
- [x] **Policies:** `OrganizationPolicy` (`manageSchoolParentBilling`, `viewSchoolParentBilling`, `viewMyFamilyInvoices`), `InvoicePolicy` (staff vs parent family scope).
- [x] API: fee plans (CRUD for billing roles), invoices (draft → lines → issue → void), **POST** payments (manual), **GET** `.../my-invoices` for parents.
- [x] **POST** `/v1/webhooks/payments/stripe` — stub (signature verification deferred).
- [x] Service **`InvoiceBillingService`**: invoice numbers, totals, issue, void (blocked when payments exist), **`recordPayment`** with idempotent replay before status checks.
- [x] React: **Billing** tab — parent **My invoices**, staff **School invoices** list.
- [x] Tests: `Phase3BillingTest`.

### Phase 4 — Definition of done

- [x] **`saas_plans`** table + org columns: `saas_plan_id`, `saas_stripe_customer_id`, `saas_current_period_end`; **`subscription_status`** as `SubscriptionStatus` enum (`trial`, `active`, `past_due`, `suspended`, `canceled`).
- [x] **`TenantMeteringService`**: branch / active enrolled children / staff user counts; **plan limit violations**; **`assertCanAddBranch`** enforcement on new branches.
- [x] **`OrganizationSubscriptionService`** + **POST `/v1/webhooks/saas/stripe`** stub (body: `organization_id`, `event_type`, optional `suspend`) — separate from parent-payment webhook.
- [x] **API:** **GET** `/v1/saas-plans` (super admin); **GET|PATCH** `/v1/organizations/{org}/saas-subscription` (center admin read / super admin manage).
- [x] **Middleware** `subscription.organization`: when **suspended**, block tenant routes except **GET** `organizations.show` and **GET** `saas-subscription` (super admin bypasses).
- [x] **`/auth/me` & login** include `organization.subscription_status` and optional `saas_plan` summary.
- [x] React: suspended **banner**; `loadOrgFeed` skips blocked calls when suspended.
- [x] Tests: `Phase4SubscriptionTest`.

### Phase 5 — Definition of done

- [x] **`incidents`** — states `draft` → `submitted` → `parent_notified` → `acknowledged` → `closed` (`IncidentWorkflowService`); staff create; parents see post-notification; teacher scope by room.
- [x] **`concern_tickets`** — parent `open` → staff `in_progress` → `resolved` → `closed` (`ConcernTicketWorkflowService`).
- [x] **`message_threads`** + **`thread_messages`** + **`message_thread_participants`** — child-scoped threads; participants = guardians + room teachers + creator (`MessageThreadService`).
- [x] **Announcements:** `room_id` targeting; **POST|PATCH|DELETE** for center/branch admin; parent audience filter by branch/room vs child enrollments.
- [x] **Policies:** `IncidentPolicy`, `ConcernTicketPolicy`, `MessageThreadPolicy`, `AnnouncementPolicy`; `OrganizationPolicy` helpers (`operateIncidents`, `createConcernTicket`, `manageConcernTickets`, `useMessageThreads`, `manageAnnouncements`).
- [x] React **Comms** tab — incidents (staff), concern tickets (parent), threads.
- [x] Tests: `Phase5WorkflowsTest`.

### Phase 6 — Definition of done

- [x] **`diary_entries`**, **`curriculum_posts`**, **`appraisals`** (with `content_hash` on publish), **`consent_types`** + **`consent_records`**, **`gallery_albums`** + **`gallery_items`**.
- [x] **Consent:** `media_publish` consent type; gallery visible to parents only when album is **released** and guardian has **active** media consent for a child enrolled in that room (`ConsentService`).
- [x] **API:** CRUD + publish for diary, curriculum, appraisals; **GET** appraisal **PDF** (DomPDF); gallery albums + items (file on `public` disk); consent types + child consent upsert.
- [x] **Policies:** `DiaryEntryPolicy`, `CurriculumPostPolicy`, `AppraisalPolicy`, `GalleryAlbumPolicy`, `GalleryItemPolicy`, `ConsentRecordPolicy`.
- [x] React **Learn** tab — diary + curriculum + appraisals + gallery metadata (parent + teacher).
- [x] Seeder: sample consent, published diary/curriculum/appraisal, released gallery with placeholder file.
- [x] Tests: `Phase6CurriculumMediaTest`.

### Phase 7 — Definition of done

- [x] **`organization_api_tokens`** — per-tenant keys (`token_hash` SHA-256 of `dcc_pat_*` secret), JSON **abilities**, optional **revoke** (`revoked_at`).
- [x] **Scopes (MVP):** `children_read`, `attendance_export` (names use underscores so route middleware params are unambiguous).
- [x] **Center admin** (or super admin): **GET|POST** `.../organizations/{org}/partner-tokens`, **DELETE** `.../partner-tokens/{id}` — plain token returned **once** on create.
- [x] **Partner routes** (Bearer only, no Sanctum user): **GET** `.../partner/organizations/{org}/children` (paginated); **GET** `.../partner/organizations/{org}/exports/attendance` (CSV stream, optional `from` / `to` dates).
- [x] **Middleware:** `partner.token` (validate + org match), `partner.subscription` (block suspended tenant), `partner.ability:{scope}`.
- [x] Tests: `Phase7PartnerApiTest`.

Roadmap in [PRODUCT_SPEC.md](PRODUCT_SPEC.md) may add OAuth2, webhooks, and more scopes in later iterations.
