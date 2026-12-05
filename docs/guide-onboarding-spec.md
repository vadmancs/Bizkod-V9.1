# Spec: Guide registration, verification and admin panel

This spec is for a developer (human or AI) building one part of a hackathon app. Build exactly what is described here; where something is marked **DEMO**, a simplified/mock version is fine.

## 1. Context

- The app is a two-sided marketplace in **Serbia** connecting tourists with **licensed local tour guides**. Tourists find guides (swipe/matching), book tours, pay in the app.
- Business model: the platform takes **10% commission** from each tour payment. The guide is paid **24 hours after the tour**. Guides never pay the platform directly and never enter a credit card.
- In Serbia, guiding requires a **tourist guide licence** (state exam, the guide carries an ID card called *legitimacija*). There is **no public online register** we can query, so verification is: guide's declaration (checkbox) + document photos + a short **video call** with an admin.
- Legally, guides must invoice through a **registered sole-trader business (PIB)** or a **guides' association** — this is collected before the first payout, not at sign-up.

## 2. Roles

| Role | Can do |
|---|---|
| `tourist` | Sign up (email + phone verification only), browse, book, pay. Out of scope for this spec. |
| `guide` | Register, upload documents, book a verification call, set up profile/tours, receive payouts once verified. |
| `admin` | Platform staff. Sets call availability, reviews applications, approves/rejects, sees audit log. Sees all cities. |
| `agency_admin` | A partner local tourism agency. Same review powers as `admin` but **only for guides in its own city**. |

## 3. Guide verification statuses (state machine)

```
REGISTERED          -> account created, email/phone not yet verified
CONTACT_VERIFIED    -> email and phone verified
DOCUMENTS_UPLOADED  -> ID + licence photos and licence data submitted
CALL_BOOKED         -> verification video call slot booked
VERIFIED            -> approved by admin; tours can go live
NEEDS_RESUBMISSION  -> admin asked for a new document (back to DOCUMENTS_UPLOADED flow)
REJECTED            -> rejected with a reason (guide sees the reason)
SUSPENDED           -> was verified, now blocked after a report (tours hidden)
LICENCE_EXPIRED     -> licence expiry date passed (tours hidden until new licence verified)
```

Rules:
- Only `VERIFIED` guides have tours visible to tourists.
- From `CALL_BOOKED` onward the guide can create profile and tours as **drafts** (not visible).
- Every status change is written to the **audit log** (who, when, old status, new status, reason).

## 4. Guide registration flow (guide-facing)

### Page 1 — Account
Fields (all required):
- Full legal name (first + last, must match their ID)
- Username
- Email
- Phone number (Serbian format, e.g. +381…)
- Password + repeat password (min 8 chars, must match)
- **Declaration checkbox** (required, text below)
- **Terms of use checkbox** (required, links to terms)
- Short info box: "Next steps: verify email and phone → upload your ID and guide licence → book a 5-minute video call → we confirm and your tours go live."

**Declaration checkbox text — English:**
> ☐ I declare that I hold a valid tourist guide licence of the Republic of Serbia and that all documents I upload are genuine and belong to me. I understand that I bear full legal and financial responsibility if this declaration is false, and that my account will then be permanently banned.

**Declaration checkbox text — Serbian (latinica):**
> ☐ Izjavljujem da posedujem važeću licencu turističkog vodiča Republike Srbije i da su svi dokumenti koje postavljam autentični i da pripadaju meni. Upoznat/upoznata sam da snosim punu pravnu i finansijsku odgovornost ako je ova izjava netačna i da će u tom slučaju moj nalog biti trajno ugašen.

**Optional consent checkbox (Ministry check) — English:**
> ☐ I consent to [platform name] sending my first name, surname and tourist guide ID card number to the Ministry of Tourism and Youth of the Republic of Serbia, only to confirm that my tourist guide ID card is valid. I can withdraw this consent at any time by writing to [email]; if I do, the "Confirmed by the Ministry" badge may be removed from my profile.

**Optional consent checkbox — Serbian (latinica):**
> ☐ Saglasan/saglasna sam da [naziv platforme] dostavi moje ime, prezime i broj legitimacije turističkog vodiča Ministarstvu turizma i omladine Republike Srbije, isključivo radi provere da li je moja legitimacija turističkog vodiča važeća. Upoznat/upoznata sam da ovu saglasnost mogu u svakom trenutku povući pisanim putem na [e-mail adresa] i da u tom slučaju oznaka „Potvrđeno od strane Ministarstva" može biti uklonjena sa mog profila.

Store for each checkbox: `accepted = true`, timestamp, IP, text version id.

→ status `REGISTERED`

### Page 2 — Verify contact
- Email: verification link sent on registration.
- Phone: 6-digit SMS code, input field, "resend code" after 60 s.
- Both done → status `CONTACT_VERIFIED`, continue to page 3.
- **DEMO:** mock the SMS (show the code on screen / log it).

### Page 3 — Documents
Uploads (images, JPG/PNG/HEIC, max ~10 MB each):
- Personal ID card — front
- Personal ID card — back
- Guide ID card (legitimacija) — front
- Guide ID card (legitimacija) — back

Typed fields:
- Guide ID card number (text)
- Guide ID card expiry date (date) — must be in the future, else show error
- City where they guide (dropdown)
- Languages they guide in (multi-select)
- Local guide? (yes/no; if yes, which city — some cities issue a separate local licence)

→ status `DOCUMENTS_UPLOADED`

### Page 4 — Book the verification video call
- Show the admin's free **5-minute slots** (generated from availability the admin set in the admin panel, see 5.3). Guide picks **one specific slot** (Calendly-style), not a time range.
- Show only slots of admins/agency admins responsible for the guide's city.
- On booking: email confirmation with date, time and call link; reminder email 1 hour before; guide can reschedule up to 2 hours before.
- **Must be a video call** (admin needs to see the face and the physical card).
- **DEMO:** generate a Jitsi Meet link (`https://meet.jit.si/<random-room-id>`) instead of building video.

→ status `CALL_BOOKED`

### Waiting screen
- Shows status "Waiting for verification" and the booked slot.
- Guide can already build profile and tours as drafts (section 7).
- After the admin decision the guide gets an email:
  - Approved → "You're verified — your tours are now live."
  - Rejected → reason shown.
  - Needs resubmission → which document to upload again (returns to page 3 for that document only).

## 5. Admin panel

### 5.1 Applications list
Table: guide name, city, status, submitted date, booked call time. Filters by status and city. `agency_admin` sees only own city.

### 5.2 Application detail
- Uploaded photos side by side (personal ID front/back, guide card front/back), zoomable.
- Typed data next to them: full name, guide card number, expiry date, city, languages.
- Automatic checks shown as ✓/✗: email verified, phone verified, expiry date in the future, declaration accepted, (Ministry consent given yes/no).
- Admin checklist during the call (ticked manually): face matches personal ID; guide showed physical guide card on camera; name on guide card matches personal ID; card number matches typed number.
- Notes field (internal).
- Buttons:
  - **Approve** → status `VERIFIED`, send email, make tours visible.
  - **Reject** → reason required → status `REJECTED`, send email.
  - **Ask for new document** → pick which document + message → status `NEEDS_RESUBMISSION`, send email.
  - (Optional) **Mark "Confirmed by the Ministry"** → adds a badge; only enabled if the consent checkbox was given.

### 5.3 Call calendar
- Admin sets weekly availability (e.g. Mon–Fri 15:00–20:00), sliced into 5-minute slots; can block days off.
- List/calendar of booked calls with a "Join call" button.

### 5.4 After approval — data minimisation
- After `VERIFIED`: **delete the four ID/licence photos**; keep only: verification result, guide card number, expiry date, who approved and when.
- Same deletion after `REJECTED` (keep only the reason and audit log).

### 5.5 Monitoring
- List of licences expiring in the next 60 days (guide gets automatic reminder emails at 60 and 14 days).
- Daily job: expiry date passed → status `LICENCE_EXPIRED`, tours hidden, email sent.
- Reported/suspended guides list. A report from a tourist can set `SUSPENDED` immediately (tours hidden) pending review.

### 5.6 Audit log
Every action: timestamp, admin id, guide id, action, old → new status, reason/note. Read-only, filterable. This is our proof of due diligence.

## 6. Payout setup (PIB options) — required before the first payout, NOT before verification

The guide chooses one option:

| Option | Fields | Validation |
|---|---|---|
| **Registered sole trader** (*preduzetnik*) | PIB (tax number), registration number (*matični broj*), business name, business bank account | PIB = exactly 9 digits; matični broj = exactly 8 digits; bank account = 18 digits (Serbian format, e.g. `160-0000000000000-00`, store digits only) |
| **Through a guides' association** | Association name, association PIB, association registration number, upload of the guide–association contract (PDF/image), association bank account | Same digit checks; contract file required. Payout goes to the association's account. |
| **Neither yet** | — | Show a short explanation of both options. Guide can be verified and accept bookings, but payouts are **held** until option 1 or 2 is completed. Show a banner "Complete payout details to receive your earnings". |

- Admin can manually confirm PIB/name in APR's public business register (out of scope to automate).
- **DEMO:** digit-count validation only.

## 7. What the guide sets up after verification

No credit card. Commission is deducted automatically from tourist payments.

1. **Profile:** profile photo, short bio, languages (from verification), city/area, interest tags for matching (history, food, street art, nightlife, nature, …), 3–10 photos or short clips of favourite places ("moments" that tourists swipe on), optional intro video.
2. **At least one tour:** title, description, duration, price (RSD/EUR), max group size, meeting point (map pin + photo), what's included / not included, suitability (kids, accessibility, physical difficulty), instant booking ON or OFF (if OFF the guide must accept requests within 12 hours), optional building blocks for custom programmes.
3. **Availability calendar:** recurring weekly hours + exceptions; optional "available today" toggle.
4. **Payout details:** section 6 (before first payout).
5. **Guide terms checkbox:** "I accept the 10% commission, payout 24 hours after the tour, and the platform's cancellation and dispute rules."

Profile + one tour + availability are required for tours to go live (in addition to `VERIFIED`).

## 8. Notes for implementation

- Store ID/licence images in private storage (not public URLs), encrypted at rest, accessible only to admins of the guide's city; signed short-lived URLs for viewing.
- All emails: verification link, call booked, call reminder, approved, rejected, needs resubmission, licence expiring, licence expired, suspended.
- **DEMO simplifications allowed:** mocked SMS, Jitsi link for calls, emails can be logged to console or shown in an in-app "outbox", Stripe in test mode for payments, no real Ministry integration.
- Out of scope for this spec: tourist flows, matching/swipe, booking/payment/dispute logic.
