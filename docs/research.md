# Research: competitors

Every number here has a link. Rule from `PLAN.md`: no number without a source.

- **Collected:** 2026-12-05, by an automated multi-source search. Each claim was checked by three separate reviewers and kept only if at least two of them agreed it was correct.
- **Result:** 21 sources read, 25 claims checked, 23 confirmed, 2 rejected.
- **Be careful with:** most sources are the companies' own help and partner pages. Their **policies** are reliable. Their **user counts, review totals and reach numbers** are self-reported marketing figures that nobody has audited.
- Fees and commissions change often. Check a number again before putting it on a slide.

---

## 1. Fees and commissions

| Platform | Who pays | Amount | Source |
|---|---|---|---|
| Airbnb Experiences | Host | Typically **20%** of the price | [Airbnb help](https://www.airbnb.com/help/article/3164/airbnb-service-fees-for-experiences) |
| Withlocals | Guest | A service fee (percentage) added on top of the host's price; the host gets none of it. Includes 21% Dutch VAT | [Withlocals hosts](https://host-support.withlocals.com/hc/en-us/articles/21090287441436-Fees), [Withlocals guests](https://helpcenter.withlocals.com/en/articles/932761-what-is-the-service-fee) |
| GetYourGuide | Supplier | Commission only on successful bookings, no listing fee. The rate is **not published** and depends on the supplier's country | [GetYourGuide supply](https://getyourguide.supply/join/how-much-does-getyourguide-charge) |
| GuruWalk | Guide | Free "Hobby" plan (about 20 bookings a month), or "PRO": a fee for each adult who actually attends. Tourists pay nothing | [GuruWalk for guides](https://www.guruwalk.com/work-free-tour-guide) |
| **LocaLoop (us)** | Guide | **10%** of the price of the people who really came on the tour, taken out of the payout. Tourists pay no fee | `config/booking.php` (`platform_fee_rate`) |

Not confirmed. These come from third parties and should only be used with a caveat:

- GetYourGuide's rate for some operators reportedly rose from 20% to **30%** in July 2025 ([Arival](https://arival.travel/article/getyourguide-commission-increasing-for-some-operators)).
- Viator's basic supplier rate is said to be about **27%**.

**Takeaway:** 10% from the guide is half of Airbnb's typical 20%, and like GuruWalk PRO the guide pays only for people who attend. Tourists see the guide's price with nothing added. Section 8 asks whether 10% covers our costs.

---

## 2. Cancellation and refund rules

| Platform | Rule | Source |
|---|---|---|
| Viator | Its "Standard" policy (about 85% of products): full refund if cancelled **at least 24 h** before the start. Two other policy types exist: Custom and All sales final | [Viator partner resources](https://partnerresources.viator.com/travel-commerce/merchant/cancellation-policies/) |
| Withlocals | **Grace period**: full refund including the fee until 24 h after the host confirms or 24 h before the start, whichever comes first (only 1 h for last-minute bookings). After that: more than 7 days before → price refunded, fee kept; within 7 days → no refund | [Withlocals help](https://helpcenter.withlocals.com/en/articles/627941-cancellation-and-refund-policy) |
| ToursByLocals | Full refund including fees only **15+ days** before. Optional "Last-Minute Cancellation" add-on for **15%** of the tour price: refunds everything except the service fee up to the start time. If it is not used, it becomes a credit that expires after 1 year | [ToursByLocals policy](https://www.toursbylocals.com/policy/toursbylocals-cancellation-policy) |
| City Unscripted | Free cancellation up to **24 h** before; less than 24 h → no refund. Automatic refund for severe force majeure; refunds arrive in 7–10 business days | [City Unscripted FAQ](https://www.cityunscripted.com/faq?audience=guest) |
| **LocaLoop (us)** | Nothing is charged at booking (the price is only reserved on the card). Cancelling is free **48 h+** before; 24–48 h before, half of the price is charged; less than 24 h → the full price is charged. No grace period after booking | `config/booking.php` (`full_refund_hours`, `half_refund_hours`) |

**Takeaway:** the most common rule is free cancellation up to 24 hours before the start. A grace period right after booking (Withlocals) is a cheap way to build trust.

---

## 3. Reach and inventory: the big players' main advantage

- **Viator:** 300,000+ experiences in 200+ countries and 2,500 destinations ([Viator creators](https://partnerresources.viator.com/creator/)). "Countries" probably includes territories.
- **GetYourGuide:** tells suppliers they will appear on 30,000+ touchpoints and 2,500+ affiliate sites, including Emirates, Expedia and Hilton, and offers paid top-of-search placement ([GetYourGuide supply](https://getyourguide.supply/join/how-much-does-getyourguide-charge)).

Both figures are self-reported recruiting claims, not audited data.

---

## 4. How guides get paid

- **GetYourGuide:** pays out **monthly** for free (fulfilled bookings minus commission); a more frequent payout costs a small extra fee. Before the first payout the supplier must give a business registration number, tax ID and bank details ([GetYourGuide supply](https://getyourguide.supply/join/how-much-does-getyourguide-charge)).
- **Affiliates are also paid only for tours that took place:** Viator pays "after the experience is completed", and GetYourGuide pays "for all conducted tours".

**Takeaway:** paying the guide only after the tour is normal in this industry. We go one step further: the tourist's card is also charged only after the tour. Faster payout could later be a paid option for guides.

---

## 5. Features worth copying

### GuruWalk: free tours, pay what you want
- Tourists book for free and pay the guide whatever they choose at the end. GuruWalk says **99.8%** of them pay (its own figure).
- Guides on the PRO plan pay for each adult who attends; no-shows are refunded and tips stay with the guide.
- Reports **2.5M+ reviews** since 2017 with an average of **4.8/5**, and says **98%+** of the reviews it shows are linked to a real booking, after a three-step filter for suspicious reviews.
- Source: [GuruWalk: how it works](https://www.guruwalk.com/news/is-guruwalk-reliable-what-is-it-and-how-does-the-worlds-largest-free-tour-platform-work)

### City Unscripted: matching done by people
- Guests don't choose a host from a list. After booking they fill in a questionnaire, and staff called "Experience Planners" assign a host.
- Every experience is private (one person or up to 8). Guests can ask for a specific host or a host of a given gender, but it is not guaranteed.
- Source: [City Unscripted FAQ](https://www.cityunscripted.com/faq?audience=guest)
- **For our pitch:** they need paid staff to match people. Our swipe recommender does the same job automatically and explains its choices ("Because you like Wine & History").

### Klook: loyalty levels
- Members start as Explorer and move up to Gold and Platinum as they book more. They earn **KlookCash** to spend on later bookings.
- Source: [Klook FAQ](https://www.klook.com/faq/category-113-question-9599)
- Not confirmed: Gold at about US$500 spent, Platinum at about US$1,500; writing a review also earns KlookCash; 100 KlookCash = US$1.

---

## 6. How competitors win customers

| Channel | Example | Source |
|---|---|---|
| Affiliate program for creators and bloggers | Viator pays **8%** commission with a 30-day cookie, after the tour has taken place (4% when the partner joins through the Awin network) | [Viator creators](https://partnerresources.viator.com/creator/) |
| Affiliate network | GetYourGuide on Awin: **7%** base commission, 30-day cookie, paid only for tours that took place; higher rates for some partners | [Awin: GetYourGuide](https://ui.awin.com/merchant-profile/18925) |
| Partnerships with big travel brands | GetYourGuide's tours are also sold through Emirates, Expedia and Hilton | [GetYourGuide supply](https://getyourguide.supply/join/how-much-does-getyourguide-charge) |
| Free for one side | GuruWalk: free for tourists, free plan for guides | [GuruWalk for guides](https://www.guruwalk.com/work-free-tour-guide) |
| Loyalty program | Klook Rewards and KlookCash | [Klook FAQ](https://www.klook.com/faq/category-113-question-9599) |

---

## 7. Competitor weaknesses

**Less verified than sections 1–6.** This comes from four quick web searches and went through no three-reviewer check. Apart from the trade press and the BBB counts, most points are individual complaints from review sites. Use them as signs of a pattern, not as proven facts, and don't put them on a slide as numbers.

### 7.1 Refunds depend on the operator, and support is slow (Viator, GetYourGuide)
- Viator has **678 BBB complaints in 3 years** ([BBB](https://prod.bbb.org/us/ma/needham/profile/tour-operators/viator-inc-0021-541464/complaints?page=1)). A common pattern in the complaints: Viator asks the operator for a refund, the operator says no, and the customer gets nothing.
- Tours cancelled at the last minute, with the refund coming only after a newspaper consumer column stepped in ([Elliott](https://www.elliott.org/the-troubleshooter/viator-canceled-tour-missing-refund/)).
- GetYourGuide: a tour was shortened by three hours and the customer was refused a refund "based on policy". The site's rating there is 2.5★ from 874 reviews ([SmartCustomer](https://www.smartcustomer.com/reviews/getyourguide.com?page=3)).
- **Our answer:** nothing is charged until the booking ends, and `Settlement` decides what is captured or released, so the platform never has to ask the operator for the money back. Complaints become a dispute with an admin decision, and the check-in by both sides is the evidence.

### 7.2 High and rising commission for guides
- GetYourGuide raised some suppliers from 20% to **30%** in July 2025. Operators complained, and some managed to get the increase reversed ([Arival](https://arival.travel/article/getyourguide-commission-increasing-for-some-operators)).
- Viator is said to use a "net rate" model: the operator gives a wholesale price, and Viator sets the retail price and keeps the difference ([Finding the Universe](https://www.findingtheuniverse.com/best-tour-booking-sites/); an affiliate site, so treat it with caution).
- **Our answer:** 10% from the guide, and only for the people who really came. That is a third of GetYourGuide's reported 30%, and the tourist pays no fee on top.

### 7.3 Doubts about reviews
- An operator says real 5★ reviews disappeared while 1★ reviews from no-shows stayed, and support did not reply ([ComplaintsBoard](https://www.complaintsboard.com/getyourguide-review-manipulation-missing-5-stars-no-show-ratings-and-complete-silence-from-support-c2009122)).
- Travellers suspect that many glowing reviews are fake ([ProductReview](https://www.productreview.com.au/listings/getyourguide)). Both are single, unverified posts.
- **Our answer:** a review is possible only after both sides checked in, so a tourist who did not come can't leave one. That makes "100% verified reviews" true.

### 7.4 Hidden costs in "free" tours (GuruWalk)
- Guides pay a few euros per person, so some push tourists for tips. Travellers report guides asking for a "minimum" of 10 USD each ([GuruWalk guide page](https://guruwalk.com/gurus/o1ixl5cpwhep2s2xsunj), [Rick Steves forum](https://community.ricksteves.com/travel-forum/portugal/guruwalk-pay-as-you-wish-walking-tours-good-bad)).
- Tip income can be low, so guides leave the platform ([Pilot Plans](https://www.pilotplans.com/blog/guruwalk-review)).
- Licensed guide associations protest that unlicensed "free" guides are unfair competition. GuruWalk itself admits the controversy ([GuruWalk support](https://support.guruwalk.com/portal/en/kb/articles/free-walking-tour-concept-legal-and-tips)).
- **Our answer:** the price is shown before booking with no tip pressure, and the agency badge shows the guide has been checked.

### 7.5 Platforms fight over guides (Airbnb)
- In 2025 ToursByLocals and Withlocals accused Airbnb of using accounts on their platforms to message guides and pull them over to Airbnb Experiences. ToursByLocals found 14 such accounts ([Skift](https://skift.com/2025/06/10/airbnb-accused-of-poaching-tour-guides-from-rival-platforms-to-grow-experiences/)).
- It shows that the scarce side of this market is **good guides, not tourists**.
- **Our answer:** put the launch effort into winning guides in Vojvodina, through the agencies and the low fee.

### 7.6 Strict cancellation rules
- See section 2: Withlocals gives no refund within 7 days of the tour, and ToursByLocals gives a full refund only 15+ days before unless the tourist pays 15% extra.
- **Our answer:** free cancellation until 48 h before, half of the price 24–48 h before.

### Where competitors look fine
- ToursByLocals has only **3 BBB complaints in 3 years** ([BBB](https://prod.bbb.org/ca/bc/vancouver/profile/sightseeing-tours/toursbylocals-0037-1268086/complaints)).
- Withlocals reviews are mostly positive ([Trustpilot](https://ie.trustpilot.com/review/www.withlocals.com)).
- So the local-guide marketplace model works. Most of the complaints are about the big resellers.

**For the pitch:** the complaints map onto our three ideas.

| Complaint | Our idea that answers it |
|---|---|
| Refunds | Protected payment |
| Commission | Low guide fee |
| Reviews | Verified check-in |

---

## 8. Lessons for LocaLoop

1. **Claim "100% verified reviews".** A review is only possible after a booking where both sides checked in. That beats GuruWalk's 98%, and it is easy to prove.
2. **Publish one short cancellation rule with a grace period,** for example: "Free cancellation within 24 h of booking." Our rule (free cancellation until 48 h before, half of the price charged 24–48 h before) is already fairer than Withlocals' or ToursByLocals', but it has no grace period. Adding one would mean changing `config/booking.php` and the cancellation service, so agree on it as a team first.
3. **Charge the tourist and pay the guide only after the tour.** Viator and GetYourGuide pay their partners the same way. "You pay nothing until the tour is done" is a strong line for tourists.
4. **Add an affiliate or referral plan** to the business model, for example hostels and hotels in Novi Sad earning a commission. It can be paid at the moment the money is released to the guide.
5. **Use "matching by software instead of staff"** as the answer to "how is this different?" (see City Unscripted above).
6. **Check whether 10% is enough.** It has to cover card processing, dispute handling and a possible 7–8% affiliate cut. Because the fee is counted only on people who came, income is lower when guests do not show up. A card reservation also lasts only about 7 days at real providers, so for tours booked earlier the card must be saved and the reservation made a few days before the start.
7. **Watch for under-counting.** GuruWalk also charges per person who attends. A guide could count fewer people to pay a lower fee. The tourist sees the count on the booking page and every count is in the evidence log, but nobody has to confirm it yet.

---

## 9. Not found, and claims that were wrong

**No verified data was found for:**
- Civitatis and Context Travel
- How ToursByLocals and Withlocals check their guides
- Any **Serbian or Balkan** tour or guide platform
- App store ratings, total user counts, and spending on SEO or advertising

**Open questions:**
- Which regional tour or guide platforms are active in Serbia and the Balkans, and how many Vojvodina guides already list on GetYourGuide, Viator or GuruWalk?
- What steps (ID checks, interviews, licences) do ToursByLocals and Withlocals use to approve guides, and how does that compare with our agency badges?
- What do Civitatis and Context Travel charge, and how do they find customers?
- Does a 10% fee paid by the guide, only for people who came, cover our costs (see lesson 6)?

**Rejected by the check. Do not quote these:**
- "Withlocals takes 32% from hosts" (rejected 1 vs 2)
- "Withlocals refunds the service fee when the host cancels" (rejected 0 vs 3)
