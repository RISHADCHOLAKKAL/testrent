# DFD Level 2 – Detailed Subprocess Diagrams (Processes 1.0 – 9.0)

**System:** Smart Home – AI-Powered Property Rental & Management System  
**Scope:** Full Level 2 decomposition of all **9 Level 1 processes (`1.0`–`9.0`)** into **36 atomic subprocesses (`1.1`–`9.4`)**, maintaining strict flow and store consistency with `DFD_Level_0` and `DFD_Level_1`.

---

## Subprocess 1.0 – Auth, Profile & ID Verification

| Subprocess | Actual PHP Source Files | Data Stores Accessed |
| :--- | :--- | :--- |
| **1.1 Registration & Dual-Role Setup** | `auth/register.php`, `service_provider/register.php` | `D1: users`, `D35: service_providers` |
| **1.2 Rate-Limited Login & Session Tracking** | `auth/login.php`, `auth/logout.php` | `D1: users`, `D4: user_sessions`, `D5: security_audit_logs` |
| **1.3 Password Reset & Profile / Prefs** | `auth/forgot_password.php`, `auth/reset_password.php`, `auth/profile.php` | `D1: users`, `D3: password_resets`, `D4: user_sessions`, `D5: security_audit_logs` |
| **1.4 Protected ID KYC & Doc Streaming** | `auth/verification.php`, `api/secure_doc.php` | `D1: users`, `D2: user_verifications`, `D35: service_providers`, `D33: notifications` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f

    P1_EG["Guest"]:::entity
    P1_EU["Owner / Tenant / SP"]:::entity
    P1_1(("1.1<br/>Registration &<br/>Dual-Role Setup")):::process
    P1_2(("1.2<br/>Rate-Limited Login<br/>& Session Tracking")):::process
    P1_3(("1.3<br/>Password Reset &<br/>Profile / Prefs")):::process
    P1_4(("1.4<br/>Protected ID KYC<br/>& Doc Streaming")):::process
    P1_D1[("D1: users")]:::store
    P1_D2[("D2: user_verifications")]:::store
    P1_D3[("D3: password_resets")]:::store
    P1_D4[("D4: user_sessions")]:::store
    P1_D5[("D5: security_audit_logs")]:::store
    P1_D33[("D33: notifications")]:::store
    P1_D35[("D35: service_providers")]:::store

    P1_EG -->|"Signup form & SP category/docs"| P1_1
    P1_1 -->|"Create hashed account"| P1_D1
    P1_1 -->|"Create SP record"| P1_D35
    P1_EG -->|"Login credentials"| P1_2
    P1_2 <-->|"Verify password & status"| P1_D1
    P1_2 <-->|"Create/revoke session"| P1_D4
    P1_2 -->|"Failed/success login audit"| P1_D5
    P1_EU <-->|"Forgot/reset, profile edit, revoke session"| P1_3
    P1_3 <-->|"Issue/consume reset token"| P1_D3
    P1_3 <-->|"Update profile & notify prefs"| P1_D1
    P1_3 -->|"Revoke other sessions"| P1_D4
    P1_3 -->|"Security event log"| P1_D5
    P1_EU <-->|"Upload KYC files / stream secure doc"| P1_4
    P1_4 <-->|"Store private file path & status"| P1_D2
    P1_4 <-->|"Sync KYC badge & SP doc"| P1_D1
    P1_4 <-->|"Update SP certification path"| P1_D35
    P1_4 -->|"Notify admin/user"| P1_D33
```

---

## Subprocess 2.0 – Property Listing, KSEB Blocker & Lifecycle

| Subprocess | Actual PHP Source Files | Data Stores / External Services |
| :--- | :--- | :--- |
| **2.1 Property Create, KSEB Check & Geocode** | `owner/add_property.php` | `OSM Nominatim`, `D6`, `D7`, `D8`, `D9`, `D10`, `D33` |
| **2.2 Photo Edit & Rent Revision** | `owner/edit_property.php` | `D6`, `D7`, `D10`, `D16`, `D29`, `D33` |
| **2.3 Lifecycle Transition & 15-Day Confirm** | `owner/properties.php` | `D6`, `D10` |
| **2.4 Scheduled Daily Expiry & Overdue Cron** | `cron/daily_tasks.php` | `Daily Cron Scheduler`, `D6`, `D10`, `D16`, `D19`, `D33` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f
    classDef ext fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px,color:#581c87,font-weight:bold

    P2_EO["Property Owner"]:::entity
    P2_GEO["OSM Nominatim"]:::ext
    P2_CRON["Daily Cron Scheduler"]:::ext
    P2_1(("2.1<br/>Property Create,<br/>KSEB Check & Geocode")):::process
    P2_2(("2.2<br/>Photo Edit &<br/>Rent Revision")):::process
    P2_3(("2.3<br/>Lifecycle Transition<br/>& 15-Day Confirm")):::process
    P2_4(("2.4<br/>Scheduled Daily<br/>Expiry & Overdue Cron")):::process
    P2_D6[("D6: properties")]:::store
    P2_D7[("D7: property_images")]:::store
    P2_D8[("D8: lookup_categories")]:::store
    P2_D9[("D9: property_amenities")]:::store
    P2_D10[("D10: property_history_logs")]:::store
    P2_D16[("D16: rental_agreements")]:::store
    P2_D19[("D19: rent_payments")]:::store
    P2_D29[("D29: favorites")]:::store
    P2_D33[("D33: notifications")]:::store

    P2_EO -->|"Listing fields, 13-digit KSEB no & photos"| P2_1
    P2_1 <-->|"Address query / lat-lng"| P2_GEO
    P2_1 -->|"Read amenities lookup"| P2_D8
    P2_1 <-->|"Check unique KSEB & insert property"| P2_D6
    P2_1 -->|"Save multi-images & cover flag"| P2_D7
    P2_1 -->|"Link amenities"| P2_D9
    P2_1 -->|"Initial history log"| P2_D10
    P2_1 -->|"Admin review alert"| P2_D33

    P2_EO -->|"Add/delete photos & update rent"| P2_2
    P2_2 <-->|"Update rent & property details"| P2_D6
    P2_2 <-->|"Delete/replace/add images"| P2_D7
    P2_2 -->|"Record rent change reason"| P2_D10
    P2_2 -->|"Find favorited users & active tenant"| P2_D29
    P2_2 -->|"Check active agreement"| P2_D16
    P2_2 -->|"Send price-drop / rent-change alerts"| P2_D33

    P2_EO <-->|"Still Available click / pause / sold-out"| P2_3
    P2_3 <-->|"Update availability & confirmation date"| P2_D6
    P2_3 -->|"Append lifecycle log"| P2_D10

    P2_CRON -->|"Run cron/daily_tasks.php"| P2_4
    P2_4 <-->|"Hide unconfirmed >15d listings"| P2_D6
    P2_4 -->|"Log expiry transitions"| P2_D10
    P2_4 -->|"Check expiring leases"| P2_D16
    P2_4 <-->|"Flag overdue rent bills"| P2_D19
    P2_4 -->|"Dispatch expiry & overdue reminders"| P2_D33
```

---

## Subprocess 3.0 – Search, Compare, Watchlist & Locality

| Subprocess | Actual PHP Source Files | Data Stores / External Services |
| :--- | :--- | :--- |
| **3.1 AJAX Multi-Filter Search & Map View** | `public/browse.php`, `api/search.php` | `Leaflet Map Tiles`, `D1`, `D6`, `D7`, `D30`, `D31` |
| **3.2 Property Details, 360 Tour & Compare** | `public/property_details.php`, `public/compare.php` | `D6`, `D7`, `D8`, `D9`, `D10`, `D14`, `D34` |
| **3.3 Watchlist Favorites & Price-Drop Track** | `api/favorites.php`, `tenant/favorites.php` | `D6`, `D7`, `D29` |
| **3.4 Locality Guide & Abuse Reports** | `public/locality_info.php`, `public/property_details.php` | `D13`, `D34` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f
    classDef ext fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px,color:#581c87,font-weight:bold

    P3_EU["Guest / Tenant"]:::entity
    P3_GEO["Leaflet Map Tiles"]:::ext
    P3_1(("3.1<br/>AJAX Multi-Filter<br/>Search & Map View")):::process
    P3_2(("3.2<br/>Property Details,<br/>360 Tour & Compare")):::process
    P3_3(("3.3<br/>Watchlist Favorites<br/>& Price-Drop Track")):::process
    P3_4(("3.4<br/>Locality Guide<br/>& Abuse Reports")):::process
    P3_D1[("D1: users")]:::store
    P3_D6[("D6: properties")]:::store
    P3_D7[("D7: property_images")]:::store
    P3_D8[("D8: lookup_categories")]:::store
    P3_D9[("D9: property_amenities")]:::store
    P3_D10[("D10: property_history_logs")]:::store
    P3_D13[("D13: property_reports")]:::store
    P3_D14[("D14: property_views")]:::store
    P3_D29[("D29: favorites")]:::store
    P3_D30[("D30: saved_searches")]:::store
    P3_D31[("D31: search_logs")]:::store
    P3_D34[("D34: locality_information")]:::store

    P3_EU <-->|"Filters, sort, save preset & map browse"| P3_1
    P3_1 <-->|"Render markers & nearby POIs"| P3_GEO
    P3_1 -->|"Query approved properties"| P3_D6
    P3_1 -->|"Load primary images"| P3_D7
    P3_1 -->|"Verify owner badge"| P3_D1
    P3_1 -->|"Log search criteria"| P3_D31
    P3_1 <-->|"Store/load saved searches"| P3_D30

    P3_EU <-->|"Select property or up to 4 compare IDs"| P3_2
    P3_2 -->|"Read specs, rules & rent"| P3_D6
    P3_2 -->|"Read gallery & 360 media"| P3_D7
    P3_2 -->|"Read amenity names"| P3_D8
    P3_2 -->|"Read property amenities"| P3_D9
    P3_2 -->|"Read rent & status history"| P3_D10
    P3_2 -->|"Record property view"| P3_D14
    P3_2 -->|"Read locality hazard info"| P3_D34

    P3_EU <-->|"Toggle heart & view watchlist"| P3_3
    P3_3 <-->|"Add/remove favorite & initial rent"| P3_D29
    P3_3 -->|"Fetch current rent & availability"| P3_D6
    P3_3 -->|"Fetch cover photos"| P3_D7

    P3_EU <-->|"Browse district info or report listing"| P3_4
    P3_4 -->|"Read verified/unverified guides"| P3_D34
    P3_4 -->|"Submit flagged listing report"| P3_D13
```

---

## Subprocess 4.0 – Messaging, Property Q&A, Notices & Notifications

| Subprocess | Actual PHP Source Files | Data Stores Accessed |
| :--- | :--- | :--- |
| **4.1 Direct Owner-Tenant AJAX Chat & Block** | `includes/chat_view.php`, `api/chat.php` | `D1`, `D6`, `D27`, `D28`, `D33` |
| **4.2 Ask Information Property Q&A** | `api/property_qa.php`, `owner/questions.php` | `D1`, `D6`, `D12`, `D33` |
| **4.3 Digital Notice Board** | `owner/notice_board.php`, `tenant/notice_board.php` | `D16`, `D33`, `D39` |
| **4.4 Notification Center & Read Tracking** | `auth/notifications.php` | `D1`, `D33` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f

    P4_ET["Tenant"]:::entity
    P4_EO["Property Owner"]:::entity
    P4_1(("4.1<br/>Direct Owner-Tenant<br/>AJAX Chat & Block")):::process
    P4_2(("4.2<br/>Ask Information<br/>Property Q&A")):::process
    P4_3(("4.3<br/>Digital Notice<br/>Board")):::process
    P4_4(("4.4<br/>Notification Center<br/>& Read Tracking")):::process
    P4_D1[("D1: users")]:::store
    P4_D6[("D6: properties")]:::store
    P4_D12[("D12: property_questions")]:::store
    P4_D16[("D16: rental_agreements")]:::store
    P4_D27[("D27: conversations")]:::store
    P4_D28[("D28: messages")]:::store
    P4_D33[("D33: notifications")]:::store
    P4_D39[("D39: notice_board")]:::store

    P4_ET <-->|"Poll threads, send msg/file, block"| P4_1
    P4_EO <-->|"Poll threads, reply msg/file, block"| P4_1
    P4_1 <-->|"Thread lookup & block flag"| P4_D27
    P4_1 <-->|"Store messages, files & is_read"| P4_D28
    P4_1 -->|"Check online last_activity"| P4_D1
    P4_1 -->|"Validate property context"| P4_D6
    P4_1 -->|"Push new message alert"| P4_D33

    P4_ET <-->|"Ask question & view replies"| P4_2
    P4_EO <-->|"View questions & post answer"| P4_2
    P4_2 <-->|"Insert/update Q&A rows"| P4_D12
    P4_2 -->|"Resolve property owner"| P4_D6
    P4_2 -->|"Check sender details"| P4_D1
    P4_2 -->|"Notify question/reply"| P4_D33

    P4_EO -->|"Post announcement or maintenance notice"| P4_3
    P4_ET -->|"Read notices & acknowledge"| P4_3
    P4_3 <-->|"Save/update notices"| P4_D39
    P4_3 -->|"Find active tenants"| P4_D16
    P4_3 -->|"Broadcast notice alert"| P4_D33

    P4_ET <-->|"Read alerts & mark opened"| P4_4
    P4_EO <-->|"Read alerts & mark opened"| P4_4
    P4_4 <-->|"Query & mark is_read=1"| P4_D33
    P4_4 -->|"Check user prefs"| P4_D1
```

---

## Subprocess 5.0 – Visits, Applications, QC & E-Sign Agreements

| Subprocess | Actual PHP Source Files | Data Stores Accessed |
| :--- | :--- | :--- |
| **5.1 Visit Booking & Overlap Guard** | `tenant/visits.php`, `owner/visits.php` | `D6`, `D10`, `D11`, `D33` |
| **5.2 Rental Application & Atomic Approval** | `tenant/apply.php`, `tenant/applications.php`, `owner/applications.php` | `D6`, `D10`, `D11`, `D15`, `D16`, `D19`, `D27`, `D28`, `D33`, `D40` |
| **5.3 Mutual Final Visit & QC Check Gate** | `public/final_quality_check.php` | `D6`, `D16`, `D18`, `D33` |
| **5.4 Digital E-Sign Agreement & Police Form** | `public/agreement_esign.php`, `owner/agreements.php`, `tenant/agreements.php`, `owner/police_verification.php`, `public/rental_flow.php` | `D1`, `D6`, `D10`, `D15`, `D16`, `D17`, `D18`, `D33` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f

    P5_ET["Tenant"]:::entity
    P5_EO["Property Owner"]:::entity
    P5_1(("5.1<br/>Visit Booking &<br/>Overlap Guard")):::process
    P5_2(("5.2<br/>Rental Application<br/>& Atomic Approval")):::process
    P5_3(("5.3<br/>Mutual Final Visit<br/>& QC Check Gate")):::process
    P5_4(("5.4<br/>Digital E-Sign Agreement<br/>& Police Form")):::process
    P5_D1[("D1: users")]:::store
    P5_D6[("D6: properties")]:::store
    P5_D10[("D10: property_history_logs")]:::store
    P5_D11[("D11: property_visits")]:::store
    P5_D15[("D15: rental_applications")]:::store
    P5_D16[("D16: rental_agreements")]:::store
    P5_D17[("D17: agreement_documents")]:::store
    P5_D18[("D18: final_quality_checks")]:::store
    P5_D19[("D19: rent_payments")]:::store
    P5_D27[("D27: conversations")]:::store
    P5_D28[("D28: messages")]:::store
    P5_D33[("D33: notifications")]:::store
    P5_D40[("D40: system_settings")]:::store

    P5_ET <-->|"Request/cancel/reschedule visit"| P5_1
    P5_EO <-->|"Approve/reject/complete visit"| P5_1
    P5_1 <-->|"Check slot overlap & save visit"| P5_D11
    P5_1 <-->|"Toggle VISIT_SCHEDULED"| P5_D6
    P5_1 -->|"Log visit status history"| P5_D10
    P5_1 -->|"Send visit alerts"| P5_D33

    P5_ET <-->|"Submit application after approved visit"| P5_2
    P5_EO <-->|"Review, request info, approve/reject"| P5_2
    P5_2 -->|"Verify approved visit gate"| P5_D11
    P5_2 <-->|"Save/lock application"| P5_D15
    P5_2 -->|"Lock property OCCUPIED"| P5_D6
    P5_2 -->|"Log occupancy change"| P5_D10
    P5_2 -->|"Create draft lease"| P5_D16
    P5_2 -->|"Generate advance bill"| P5_D19
    P5_2 <-->|"Deliver owner info request via chat"| P5_D27
    P5_2 -->|"Append app thread msg"| P5_D28
    P5_2 -->|"Read billing defaults"| P5_D40
    P5_2 -->|"Notify approval/rejection"| P5_D33

    P5_ET <-->|"Log/confirm items check"| P5_3
    P5_EO <-->|"Log/confirm opposite check"| P5_3
    P5_3 <-->|"Enforce dual-party confirmation"| P5_D18
    P5_3 -->|"Check active lease & property"| P5_D16
    P5_3 -->|"Verify property reference"| P5_D6
    P5_3 -->|"Notify partner confirmation"| P5_D33

    P5_ET <-->|"Submit move-out notice / draw e-signature"| P5_4
    P5_EO <-->|"Draw e-signature / download police form"| P5_4
    P5_4 <-->|"Verify both QC checks completed"| P5_D18
    P5_4 <-->|"Save Canvas signatures & dates"| P5_D16
    P5_4 <-->|"Store signed PDF docs"| P5_D17
    P5_4 <-->|"Set NOTICE_PERIOD or OCCUPIED"| P5_D6
    P5_4 -->|"Log agreement lifecycle"| P5_D10
    P5_4 -->|"Read application details"| P5_D15
    P5_4 -->|"Read KYC party details"| P5_D1
    P5_4 -->|"Notify e-sign & move-out"| P5_D33
```

---

## Subprocess 6.0 – Rent, HRA Receipts, Roommates & Inspections

| Subprocess | Actual PHP Source Files | Data Stores Accessed |
| :--- | :--- | :--- |
| **6.1 Advance & Monthly Rent Ledger** | `tenant/rent.php`, `owner/rent.php` | `D6`, `D16`, `D19`, `D20`, `D33` |
| **6.2 HRA-Compliant Rent Receipts** | `tenant/rent_receipt.php` | `D1`, `D6`, `D16`, `D19`, `D20` |
| **6.3 Roommate Rent & Utility Split** | `tenant/roommates.php` | `D16`, `D21`, `D22` |
| **6.4 Move-In/Out Logs & Deposit Settlement** | `owner/inspections.php`, `tenant/inspections.php`, `includes/inspections_view.php` | `D16`, `D19`, `D24`, `D25`, `D26` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f

    P6_ET["Tenant"]:::entity
    P6_EO["Property Owner"]:::entity
    P6_1(("6.1<br/>Advance & Monthly<br/>Rent Ledger")):::process
    P6_2(("6.2<br/>HRA-Compliant<br/>Rent Receipts")):::process
    P6_3(("6.3<br/>Roommate Rent<br/>& Utility Split")):::process
    P6_4(("6.4<br/>Move-In/Out Logs &<br/>Deposit Settlement")):::process
    P6_D1[("D1: users")]:::store
    P6_D6[("D6: properties")]:::store
    P6_D16[("D16: rental_agreements")]:::store
    P6_D19[("D19: rent_payments")]:::store
    P6_D20[("D20: payment_records")]:::store
    P6_D21[("D21: roommates")]:::store
    P6_D22[("D22: roommate_expenses")]:::store
    P6_D24[("D24: property_inspections")]:::store
    P6_D25[("D25: inspection_items")]:::store
    P6_D26[("D26: inspection_images")]:::store
    P6_D33[("D33: notifications")]:::store

    P6_ET <-->|"Submit UTR / receipt proof"| P6_1
    P6_EO <-->|"Generate monthly rent & verify payment"| P6_1
    P6_1 <-->|"Update rent & advance status"| P6_D19
    P6_1 <-->|"Append transaction ledger"| P6_D20
    P6_1 -->|"Read lease rent amount & due day"| P6_D16
    P6_1 -->|"Read property title"| P6_D6
    P6_1 -->|"Notify verification result"| P6_D33

    P6_ET <-->|"Request printable HRA PDF receipt"| P6_2
    P6_2 -->|"Verify paid rent row"| P6_D19
    P6_2 -->|"Fetch transaction ref"| P6_D20
    P6_2 -->|"Fetch lease dates"| P6_D16
    P6_2 -->|"Fetch property address"| P6_D6
    P6_2 -->|"Fetch owner PAN & tenant name"| P6_D1

    P6_ET <-->|"Add roommates, KSEB/water bills & mark paid"| P6_3
    P6_3 <-->|"Manage roommate percentages"| P6_D21
    P6_3 <-->|"Calculate & track shared bills"| P6_D22
    P6_3 -->|"Link to active agreement"| P6_D16

    P6_ET <-->|"Record move-in/out items & photos"| P6_4
    P6_EO <-->|"Compare damage & settle deposit"| P6_4
    P6_4 <-->|"Create inspection session"| P6_D24
    P6_4 <-->|"Save room condition & repair cost"| P6_D25
    P6_4 <-->|"Save condition photos"| P6_D26
    P6_4 -->|"Fetch advance deposit amount"| P6_D16
    P6_4 -->|"Cross-check advance paid"| P6_D19
```

---

## Subprocess 7.0 – Service Providers, Complaints & Razorpay

| Subprocess | Actual PHP Source Files | Data Stores / External Services |
| :--- | :--- | :--- |
| **7.1 Service Provider Jobs, Quotes & Earnings** | `service_provider/index.php`, `jobs.php`, `earnings.php`, `reviews.php`, `profile.php`, `public/services.php` | `D8`, `D35`, `D36`, `D37`, `D38` |
| **7.2 Owner Complaints & Provider Forwarding** | `owner/complaints.php` | `D6`, `D8`, `D33`, `D35`, `D36` |
| **7.3 Razorpay Order, HMAC Verify & Receipts** | `api/razorpay_verify.php`, `owner/service_receipt.php` | `Razorpay Gateway Test`, `D33`, `D35`, `D36`, `D37`, `D38`, `D40` |
| **7.4 Tenant Maintenance Tickets** | `tenant/maintenance.php`, `owner/maintenance.php` | `D6`, `D23`, `D33`, `D35` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f
    classDef ext fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px,color:#581c87,font-weight:bold

    P7_EO["Property Owner"]:::entity
    P7_ET["Tenant"]:::entity
    P7_SP["Service Provider"]:::entity
    P7_RZP["Razorpay Gateway Test"]:::ext
    P7_1(("7.1<br/>Service Provider<br/>Jobs, Quotes & Earnings")):::process
    P7_2(("7.2<br/>Owner Complaints &<br/>Provider Forwarding")):::process
    P7_3(("7.3<br/>Razorpay Order, HMAC<br/>Verify & Receipts")):::process
    P7_4(("7.4<br/>Tenant Maintenance<br/>Tickets")):::process
    P7_D6[("D6: properties")]:::store
    P7_D8[("D8: lookup_categories")]:::store
    P7_D23[("D23: maintenance_tickets")]:::store
    P7_D33[("D33: notifications")]:::store
    P7_D35[("D35: service_providers")]:::store
    P7_D36[("D36: owner_complaints")]:::store
    P7_D37[("D37: service_quotations")]:::store
    P7_D38[("D38: service_payments")]:::store
    P7_D40[("D40: system_settings")]:::store

    P7_SP <-->|"Accept/reject, send quote, update status, view reviews"| P7_1
    P7_1 <-->|"Read/update provider stats & availability"| P7_D35
    P7_1 <-->|"Update assigned job status"| P7_D36
    P7_1 <-->|"Create estimated quotation"| P7_D37
    P7_1 -->|"Read payout history"| P7_D38
    P7_1 -->|"Filter service categories"| P7_D8

    P7_EO <-->|"File complaint, approve/reject quote, rate SP"| P7_2
    P7_2 <-->|"Save complaint & confirmation"| P7_D36
    P7_2 -->|"Validate owner property"| P7_D6
    P7_2 <-->|"Update rating & total jobs"| P7_D35
    P7_2 -->|"Read category list"| P7_D8
    P7_2 -->|"Notify admin & SP"| P7_D33

    P7_EO <-->|"Approve quote & pay via Razorpay"| P7_3
    P7_3 <-->|"Create order & verify HMAC-SHA256"| P7_RZP
    P7_3 <-->|"Mark quotation approved/paid"| P7_D37
    P7_3 <-->|"Record transaction ID & receipt"| P7_D38
    P7_3 -->|"Advance complaint payment state"| P7_D36
    P7_3 -->|"Credit provider earnings"| P7_D35
    P7_3 -->|"Read test API key/secret"| P7_D40
    P7_3 -->|"Notify payment confirmation"| P7_D33

    P7_ET <-->|"Submit ticket & review resolution"| P7_4
    P7_EO <-->|"Assign tech & resolve ticket"| P7_4
    P7_4 <-->|"Insert/update maintenance tickets"| P7_D23
    P7_4 -->|"Link property"| P7_D6
    P7_4 -->|"Lookup optional SP"| P7_D35
    P7_4 -->|"Notify owner/tenant"| P7_D33
```

---

## Subprocess 8.0 – AI/ML Prediction, Recommendation & Calculators

| Subprocess | Actual PHP / Python Source Files | Data Stores / External Services |
| :--- | :--- | :--- |
| **8.1 AI Fair Rent Prediction** | `classes/MLClient.php`, `ml/app.py`, `ml/predict.py` | `Python Flask ML :5001`, `D6`, `D32` |
| **8.2 AI Hazard Condition Risk Check** | `classes/MLClient.php`, `ml/app.py`, `ml/predict_hazard.py` | `Python Flask ML :5001`, `D6`, `D34` |
| **8.3 Smart Recommender, NL Search & AI Desc** | `api/ai_tools.php`, `public/smart_recommend.php`, `public/calculators.php`, `ml/app.py` | `Python Flask ML :5001`, `D6`, `D9`, `D29`, `D31` |
| **8.4 Tenant Trust Score Calculation** | `classes/TrustScore.php` | `D1`, `D16`, `D19`, `D24`, `D25` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f
    classDef ext fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px,color:#581c87,font-weight:bold

    P8_EU["Guest / Tenant / Owner"]:::entity
    P8_ML["Python Flask ML :5001"]:::ext
    P8_1(("8.1<br/>AI Fair Rent<br/>Prediction")):::process
    P8_2(("8.2<br/>AI Hazard Condition<br/>Risk Check")):::process
    P8_3(("8.3<br/>Smart Recommender,<br/>NL Search & AI Desc")):::process
    P8_4(("8.4<br/>Tenant Trust Score<br/>Calculation")):::process
    P8_D1[("D1: users")]:::store
    P8_D6[("D6: properties")]:::store
    P8_D9[("D9: property_amenities")]:::store
    P8_D16[("D16: rental_agreements")]:::store
    P8_D19[("D19: rent_payments")]:::store
    P8_D24[("D24: property_inspections")]:::store
    P8_D25[("D25: inspection_items")]:::store
    P8_D29[("D29: favorites")]:::store
    P8_D31[("D31: search_logs")]:::store
    P8_D32[("D32: ml_logs")]:::store
    P8_D34[("D34: locality_information")]:::store

    P8_EU <-->|"Submit specs / get fair rent range"| P8_1
    P8_1 <-->|"HTTP /predict_rent & fallback CSV"| P8_ML
    P8_1 -->|"Read property features & avg rents"| P8_D6
    P8_1 -->|"Log predicted vs actual rent"| P8_D32

    P8_EU <-->|"Request property hazard prediction"| P8_2
    P8_2 <-->|"HTTP /predict_hazard & CSV fallback"| P8_ML
    P8_2 -->|"Read flood/landslide/district attrs"| P8_D6
    P8_2 -->|"Read locality risk profile"| P8_D34

    P8_EU <-->|"NL query, preferences, calculators, auto-desc"| P8_3
    P8_3 <-->|"HTTP /nl_search & /generate_description"| P8_ML
    P8_3 -->|"Match active listings"| P8_D6
    P8_3 -->|"Match amenity scores"| P8_D9
    P8_3 -->|"Read saved favorites context"| P8_D29
    P8_3 -->|"Read recent search history"| P8_D31

    P8_EU <-->|"View tenant reliability score"| P8_4
    P8_4 -->|"Check KYC verified status"| P8_D1
    P8_4 -->|"Calculate on-time rent ratio"| P8_D19
    P8_4 -->|"Check move-out inspections"| P8_D24
    P8_4 -->|"Check damage ratings"| P8_D25
    P8_4 -->|"Check lease completion record"| P8_D16
```

---

## Subprocess 9.0 – Admin Moderation, Analytics & Settings

| Subprocess | Actual PHP Source Files | Data Stores Accessed |
| :--- | :--- | :--- |
| **9.1 Admin KPI, Demand Analytics & CSV Export** | `admin/index.php` | `D1`, `D6`, `D13`, `D15`, `D19`, `D23`, `D31` |
| **9.2 User, KYC & SP Moderation** | `admin/users.php`, `admin/verifications.php`, `admin/service_providers.php` | `D1`, `D2`, `D5`, `D8`, `D33`, `D35` |
| **9.3 Property, Reports, Complaints & Locality** | `admin/properties.php`, `admin/reports.php`, `admin/complaints.php`, `admin/locality.php` | `D5`, `D6`, `D13`, `D33`, `D34`, `D35`, `D36` |
| **9.4 Security Audit Trail, ML Logs & Settings** | `admin/audit_logs.php` | `D5`, `D32`, `D40` |

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f

    P9_EA["Administrator"]:::entity
    P9_1(("9.1<br/>Admin KPI, Demand<br/>Analytics & CSV Export")):::process
    P9_2(("9.2<br/>User, KYC & SP<br/>Moderation")):::process
    P9_3(("9.3<br/>Property, Reports,<br/>Complaints & Locality")):::process
    P9_4(("9.4<br/>Security Audit Trail,<br/>ML Logs & Settings")):::process
    P9_D1[("D1: users")]:::store
    P9_D2[("D2: user_verifications")]:::store
    P9_D5[("D5: security_audit_logs")]:::store
    P9_D6[("D6: properties")]:::store
    P9_D8[("D8: lookup_categories")]:::store
    P9_D13[("D13: property_reports")]:::store
    P9_D15[("D15: rental_applications")]:::store
    P9_D19[("D19: rent_payments")]:::store
    P9_D23[("D23: maintenance_tickets")]:::store
    P9_D31[("D31: search_logs")]:::store
    P9_D32[("D32: ml_logs")]:::store
    P9_D33[("D33: notifications")]:::store
    P9_D34[("D34: locality_information")]:::store
    P9_D35[("D35: service_providers")]:::store
    P9_D36[("D36: owner_complaints")]:::store
    P9_D40[("D40: system_settings")]:::store

    P9_EA <-->|"View Chart.js dashboards & export CSV"| P9_1
    P9_1 -->|"Count users"| P9_D1
    P9_1 -->|"Count listings by district & status"| P9_D6
    P9_1 -->|"Count open reports"| P9_D13
    P9_1 -->|"Count applications"| P9_D15
    P9_1 -->|"Sum monthly revenue"| P9_D19
    P9_1 -->|"Count open tickets"| P9_D23
    P9_1 -->|"Aggregate demand trends"| P9_D31

    P9_EA <-->|"Suspend user, approve KYC, manage SP & categories"| P9_2
    P9_2 <-->|"Update user account status & badge"| P9_D1
    P9_2 <-->|"Approve/reject KYC with reason"| P9_D2
    P9_2 <-->|"Approve/deactivate SP"| P9_D35
    P9_2 <-->|"CRUD service categories"| P9_D8
    P9_2 -->|"Notify approval/rejection"| P9_D33
    P9_2 -->|"Record admin audit"| P9_D5

    P9_EA <-->|"Approve listings, assign SP to complaint, verify locality"| P9_3
    P9_3 <-->|"Approve/reject/flag properties"| P9_D6
    P9_3 <-->|"Resolve/dismiss property reports"| P9_D13
    P9_3 <-->|"Assign SP to owner complaint"| P9_D36
    P9_3 -->|"Query matching SP by category/location"| P9_D35
    P9_3 <-->|"Verify/update locality guides"| P9_D34
    P9_3 -->|"Notify property/complaint updates"| P9_D33
    P9_3 -->|"Record moderation audit"| P9_D5

    P9_EA <-->|"Inspect audit logs, ML logs & update settings"| P9_4
    P9_4 -->|"Read security audit trail"| P9_D5
    P9_4 -->|"Read ML prediction & recommendation logs"| P9_D32
    P9_4 <-->|"Update Razorpay, expiry days & rules"| P9_D40
```

