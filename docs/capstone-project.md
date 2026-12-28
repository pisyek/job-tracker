# 2-Week AI-Assisted Booking System Development Plan
**Project:** Booking System + BayarCash Payment Gateway + Laravel Reverb  
**Duration:** 14 days (2 phases)  
**Approach:** 1 experienced Laravel developer + AI coding agent (Claude Code / OpenCode)  
**Target:** Production-ready MVP, subject to successful payment gateway onboarding and UAT.
## Tech Stack
| Component | Technology |
|---|---|
| Backend | Laravel |
| Frontend | Livewire + Tailwind CSS |
| Database | MySQL |
| Real-time | Laravel Reverb + Laravel Echo |
| Queue & Cache | Redis |
| Payment Gateway | BayarCash |
| AI Coding | Claude Code / OpenCode |
| Testing | Pest PHP + Playwright |
| Deployment | Ubuntu VPS + Nginx + Supervisor |
## MVP Scope
**Customer:** Browse services, choose available slot, submit booking, pay through BayarCash, receive confirmation, view booking status.
**Admin:** Login, manage services and slots, view/manage bookings, monitor payment status, receive real-time booking updates.
**Out of scope:** Coupons, loyalty points, multi-vendor marketplace, mobile app, advanced reporting, complex refund automation, live chat.
---
## Phase 1: Week 1 — Core Booking System + Real-Time Features
**Goal:** Customer boleh buat booking, lihat slot availability secara real-time, dan admin boleh monitor booking tanpa refresh.
| Day | Development Tasks | Deliverables |
|---|---|---|
| **Day 1** | Finalize MVP requirements, database schema, Laravel setup, configure Redis, Reverb & Echo. Semak BayarCash API documentation dan credentials. | Project setup + real-time infrastructure |
| **Day 2** | AI-assisted UI development: service listing, booking form, availability calendar. | Functional frontend |
| **Day 3** | Develop authentication, admin dashboard, user roles. | Admin dashboard |
| **Day 4** | Develop service management, slot management, booking availability API. | Booking management module |
| **Day 5** | Implement booking engine, slot reservation, booking expiry & concurrency protection. | Functional booking workflow |
| **Day 6** | Implement real-time slot updates, booking events, admin notifications using Reverb. | Real-time booking functionality |
| **Day 7** | Integration testing, WebSocket testing, bug fixing. | Phase 1 completed |
### Week 1 Deliverables
- [ ] Customer booking interface
- [ ] Admin dashboard
- [ ] Service & slot management
- [ ] Booking reservation system
- [ ] Real-time slot availability
- [ ] Real-time booking notifications
- [ ] Double-booking protection
---
## Phase 2: Week 2 — BayarCash Integration + Real-Time Payment + Deployment
**Goal:** Complete booking-to-payment workflow menggunakan BayarCash dengan real-time status updates.
| Day | Development Tasks | Deliverables |
|---|---|---|
| **Day 8** | Integrate BayarCash API, implement payment initiation, store payment references & transaction records. | BayarCash payment initiation |
| **Day 9** | Implement BayarCash callback/webhook handling, payment verification, idempotency & error handling. | Secure payment processing |
| **Day 10** | Integrate booking confirmation with verified BayarCash payment. Broadcast payment status through Reverb, send confirmation email. | Complete booking + payment workflow |
| **Day 11** | End-to-end testing: successful payment, failed payment, expired booking, duplicate callbacks, concurrent bookings. | Tested payment workflow |
| **Day 12** | Security review, authorization, rate limiting, database optimization, Reverb connection testing. | Production release candidate |
| **Day 13** | Deploy Laravel, Redis, Reverb, queue workers, SSL & Nginx. Configure BayarCash production credentials and callback URL. | Production deployment |
| **Day 14** | UAT, final bug fixing, production payment verification, monitoring & documentation. | Production-ready MVP |
### Week 2 Deliverables
- [ ] BayarCash payment integration
- [ ] Automated payment status verification
- [ ] Real-time payment confirmation
- [ ] Real-time admin dashboard
- [ ] Email booking confirmation
- [ ] Production deployment
---
## Real-Time Events
| Event | Trigger | Behaviour |
|---|---|---|
| `SlotReserved` | Customer reserves a slot | Update availability across connected users |
| `SlotReleased` | Reservation expires or is cancelled | Restore available slot |
| `BookingCreated` | New booking created | Notify admin dashboard |
| `PaymentConfirmed` | BayarCash payment verified | Update booking status in real-time |
| `BookingCancelled` | Booking cancelled | Update admin dashboard and availability |
## Booking + BayarCash Payment Flow
1. Customer selects a service and available time slot.
2. Laravel validates availability and creates a temporary reservation.
3. Laravel Reverb broadcasts `SlotReserved`.
4. Customer proceeds to BayarCash payment.
5. BayarCash processes the payment.
6. BayarCash sends a callback/webhook, subject to its supported integration flow.
7. Laravel verifies the transaction using BayarCash's documented verification mechanism.
8. Booking status changes from `PENDING_PAYMENT` to `CONFIRMED`.
9. Laravel Reverb broadcasts `PaymentConfirmed`.
10. Customer receives confirmation and admin dashboard updates automatically.
> **Important:** Never confirm a booking based solely on a payment redirect URL. Use the verification mechanism documented by BayarCash. The database remains the source of truth for availability and payment state; Reverb only synchronizes UI updates.
## Definition of Done
- [ ] Customer boleh browse dan reserve booking slot.
- [ ] Slot availability dikemas kini secara real-time.
- [ ] Double booking dicegah.
- [ ] Customer boleh membuat payment melalui BayarCash.
- [ ] Payment status disahkan dengan selamat.
- [ ] Booking confirmation berlaku secara automatik.
- [ ] Admin menerima live booking notifications.
- [ ] Reverb, Redis dan queue workers berjalan di production.
- [ ] Critical automated tests lulus.
- [ ] Sistem deployed dan lulus UAT.
## AI-Assisted Daily Workflow
1. **Plan (30 min):** Define daily tasks and acceptance criteria; ask AI to break work into small implementation steps.
2. **Build (4–5 hours):** Use Claude Code / OpenCode to implement features incrementally; commit working changes.
3. **Review & Test (1–2 hours):** Run Pest and Playwright, inspect AI-generated code, fix issues.
4. **Wrap-up (30 min):** Update checklist, document blockers, prepare next prompts.
## Critical Delivery Rules
- Freeze MVP scope after Day 1.
- Start BayarCash account onboarding and documentation review on Day 1, not Day 8.
- Reserve slots temporarily (initial design target: 10–15 minutes), with expiry and database-level concurrency protection.
- Make payment callback processing idempotent; handle duplicate or delayed callbacks.
- Verify BayarCash API authentication, callback format, verification flow, and testing facilities against its official documentation before implementation.
- Test concurrent booking, failed/expired payments, duplicate callbacks, WebSocket reconnection, and unauthorized admin access.
- Keep real-time scope to slot availability, booking notifications, and payment status.
**Schedule assumption:** Approximately 6–8 focused development hours per day, with gateway access available in time for Week 2.
Displaying Download Booking System + BayarCash + Laravel Reverb Development Plan.md.