# DFD Level 1 – System Overview Diagram

**System:** Smart Home – AI-Powered Property Rental & Management System  
**Scope:** Decomposes Process `0.0` into **9 major functional processes (`1.0`–`9.0`)**, interacting with **9 external entities** and all **40 MySQL data stores (`D1`–`D40`)** in `smart_home_db`.

## Major Processes Summary

| Process ID | Process Name | Primary PHP / Python Modules | Connected Data Stores |
| :--- | :--- | :--- | :--- |
| **1.0** | Auth, Profile & ID Verification | `auth/register.php`, `auth/login.php`, `auth/forgot_password.php`, `auth/reset_password.php`, `auth/profile.php`, `auth/verification.php`, `api/secure_doc.php`, `service_provider/register.php` | `D1`, `D2`, `D3`, `D4`, `D5`, `D33`, `D35` |
| **2.0** | Property Listing, KSEB Blocker & Lifecycle | `owner/add_property.php`, `owner/edit_property.php`, `owner/properties.php`, `cron/daily_tasks.php` | `D6`, `D7`, `D8`, `D9`, `D10`, `D16`, `D29`, `D33` |
| **3.0** | Search, Comparison, Watchlist & Locality | `public/browse.php`, `api/search.php`, `public/property_details.php`, `public/compare.php`, `api/favorites.php`, `tenant/favorites.php`, `public/locality_info.php` | `D6`, `D7`, `D8`, `D9`, `D10`, `D13`, `D14`, `D29`, `D30`, `D31`, `D34` |
| **4.0** | Chat, Q&A, Notices & Notifications | `includes/chat_view.php`, `api/chat.php`, `api/property_qa.php`, `owner/questions.php`, `owner/notice_board.php`, `tenant/notice_board.php`, `auth/notifications.php` | `D1`, `D6`, `D12`, `D16`, `D27`, `D28`, `D33`, `D39` |
| **5.0** | Visits, Applications, QC & E-Sign Agreements | `tenant/visits.php`, `owner/visits.php`, `tenant/apply.php`, `tenant/applications.php`, `owner/applications.php`, `public/final_quality_check.php`, `public/agreement_esign.php`, `owner/agreements.php`, `tenant/agreements.php`, `owner/police_verification.php`, `public/rental_flow.php` | `D1`, `D6`, `D10`, `D11`, `D15`, `D16`, `D17`, `D18`, `D19`, `D27`, `D28`, `D33`, `D40` |
| **6.0** | Rent, HRA Receipts, Roommates & Inspections | `tenant/rent.php`, `owner/rent.php`, `tenant/rent_receipt.php`, `tenant/roommates.php`, `owner/inspections.php`, `tenant/inspections.php`, `includes/inspections_view.php` | `D1`, `D6`, `D16`, `D19`, `D20`, `D21`, `D22`, `D24`, `D25`, `D26`, `D33` |
| **7.0** | Service Providers, Complaints & Razorpay | `owner/complaints.php`, `service_provider/index.php`, `service_provider/jobs.php`, `service_provider/earnings.php`, `service_provider/reviews.php`, `service_provider/profile.php`, `public/services.php`, `api/razorpay_verify.php`, `owner/service_receipt.php`, `tenant/maintenance.php`, `owner/maintenance.php` | `D6`, `D8`, `D23`, `D33`, `D35`, `D36`, `D37`, `D38`, `D40` |
| **8.0** | AI/ML Prediction, Recommendation & Calculators | `classes/MLClient.php`, `classes/TrustScore.php`, `api/ai_tools.php`, `public/smart_recommend.php`, `public/calculators.php`, `ml/app.py`, `ml/predict.py`, `ml/predict_hazard.py` | `D1`, `D6`, `D9`, `D16`, `D19`, `D24`, `D25`, `D29`, `D31`, `D32`, `D34` |
| **9.0** | Admin Moderation, Analytics & Settings | `admin/index.php`, `admin/users.php`, `admin/verifications.php`, `admin/service_providers.php`, `admin/properties.php`, `admin/reports.php`, `admin/complaints.php`, `admin/locality.php`, `admin/audit_logs.php` | `D1`, `D2`, `D5`, `D6`, `D8`, `D13`, `D15`, `D19`, `D23`, `D31`, `D32`, `D33`, `D34`, `D35`, `D36`, `D40` |

## Editable Mermaid Source

```mermaid
flowchart LR
    classDef entity fill:#e0f2fe,stroke:#0369a1,stroke-width:2px,color:#0c4a6e,font-weight:bold
    classDef process fill:#dcfce7,stroke:#15803d,stroke-width:2px,color:#14532d,font-weight:bold
    classDef store fill:#fef3c7,stroke:#b45309,stroke-width:1.5px,color:#78350f
    classDef ext fill:#f3e8ff,stroke:#7e22ce,stroke-width:2px,color:#581c87,font-weight:bold

    E_GUEST["Guest / Public Seeker"]:::entity
    E_TENANT["Tenant"]:::entity
    E_OWNER["Property Owner"]:::entity
    E_SP["Service Provider"]:::entity
    E_ADMIN["Administrator"]:::entity
    E_GEO["OpenStreetMap Nominatim & Leaflet"]:::ext
    E_RZP["Razorpay Gateway Test Mode"]:::ext
    E_ML["Python Flask ML Service :5001"]:::ext
    E_CRON["Daily Cron Scheduler"]:::ext

    P1(("1.0<br/>Auth, Profile &<br/>ID Verification")):::process
    P2(("2.0<br/>Property Listing,<br/>KSEB & Lifecycle")):::process
    P3(("3.0<br/>Search, Compare,<br/>Watchlist & Locality")):::process
    P4(("4.0<br/>Chat, Q&A, Notices<br/>& Notifications")):::process
    P5(("5.0<br/>Visits, Applications,<br/>QC & E-Sign Agreements")):::process
    P6(("6.0<br/>Rent, HRA Receipts,<br/>Roommates & Inspections")):::process
    P7(("7.0<br/>Service Providers,<br/>Complaints & Razorpay")):::process
    P8(("8.0<br/>AI/ML Prediction,<br/>Recommend & Calculators")):::process
    P9(("9.0<br/>Admin Moderation,<br/>Analytics & Settings")):::process

    subgraph DS_AUTH["Identity, Auth & Security Stores"]
        direction TB
        D1[("D1: users")]:::store
        D2[("D2: user_verifications")]:::store
        D3[("D3: password_resets")]:::store
        D4[("D4: user_sessions")]:::store
        D5[("D5: security_audit_logs")]:::store
    end

    subgraph DS_PROP["Property & Discovery Stores"]
        direction TB
        D6[("D6: properties")]:::store
        D7[("D7: property_images")]:::store
        D8[("D8: lookup_categories")]:::store
        D9[("D9: property_amenities")]:::store
        D10[("D10: property_history_logs")]:::store
        D13[("D13: property_reports")]:::store
        D14[("D14: property_views")]:::store
        D29[("D29: favorites")]:::store
        D30[("D30: saved_searches")]:::store
        D31[("D31: search_logs")]:::store
        D34[("D34: locality_information")]:::store
    end

    subgraph DS_COMM["Communication & Notification Stores"]
        direction TB
        D12[("D12: property_questions")]:::store
        D27[("D27: conversations")]:::store
        D28[("D28: messages")]:::store
        D33[("D33: notifications")]:::store
        D39[("D39: notice_board")]:::store
    end

    subgraph DS_LEASE["Rental Workflow, Finance & Inspection Stores"]
        direction TB
        D11[("D11: property_visits")]:::store
        D15[("D15: rental_applications")]:::store
        D16[("D16: rental_agreements")]:::store
        D17[("D17: agreement_documents")]:::store
        D18[("D18: final_quality_checks")]:::store
        D19[("D19: rent_payments")]:::store
        D20[("D20: payment_records")]:::store
        D21[("D21: roommates")]:::store
        D22[("D22: roommate_expenses")]:::store
        D24[("D24: property_inspections")]:::store
        D25[("D25: inspection_items")]:::store
        D26[("D26: inspection_images")]:::store
    end

    subgraph DS_SVC["Service Provider, Maintenance, ML & Config Stores"]
        direction TB
        D23[("D23: maintenance_tickets")]:::store
        D32[("D32: ml_logs")]:::store
        D35[("D35: service_providers")]:::store
        D36[("D36: owner_complaints")]:::store
        D37[("D37: service_quotations")]:::store
        D38[("D38: service_payments")]:::store
        D40[("D40: system_settings")]:::store
    end

    E_GUEST -->|"Registration & login credentials"| P1
    E_TENANT <-->|"Profile, sessions & ID docs"| P1
    E_OWNER <-->|"Profile, dual-role & ID docs"| P1
    E_SP <-->|"Provider registration & docs"| P1
    P1 <-->|"Account & prefs"| D1
    P1 <-->|"KYC files & status"| D2
    P1 <-->|"Reset tokens"| D3
    P1 <-->|"Active sessions"| D4
    P1 -->|"Auth audit events"| D5
    P1 <-->|"Provider KYC"| D35
    P1 -->|"KYC alerts"| D33

    E_OWNER <-->|"Property details, KSEB no, photos & 15d confirm"| P2
    P2 <-->|"Address lookup & lat/lng"| E_GEO
    E_CRON -->|"Trigger daily expiry & reminders"| P2
    P2 <-->|"Listings & lifecycle status"| D6
    P2 <-->|"Gallery photos"| D7
    P2 -->|"Categories & amenities"| D8
    P2 <-->|"Amenity mappings"| D9
    P2 -->|"Status & rent history"| D10
    P2 -->|"Price-drop & expiry alerts"| D33

    E_GUEST <-->|"Search filters, compare & map browse"| P3
    E_TENANT <-->|"Saved searches, watchlist & reports"| P3
    P3 <-->|"Map tiles & coordinates"| E_GEO
    P3 <-->|"Active properties"| D6
    P3 -->|"Thumbnails"| D7
    P3 -->|"Amenities & categories"| D9
    P3 -->|"View counters"| D14
    P3 <-->|"Favorites watchlist"| D29
    P3 <-->|"Saved filter presets"| D30
    P3 -->|"Search analytics"| D31
    P3 <-->|"Locality hazards & amenities"| D34
    P3 -->|"Listing abuse reports"| D13

    E_TENANT <-->|"Chat messages, Q&A & notices"| P4
    E_OWNER <-->|"Replies, Q&A answers & notices"| P4
    P4 <-->|"Thread metadata & blocks"| D27
    P4 <-->|"Chat messages & attachments"| D28
    P4 <-->|"Property Q&A"| D12
    P4 <-->|"Owner-tenant notices"| D39
    P4 <-->|"In-app notifications"| D33
    P4 -->|"Read/unread & online state"| D1

    E_TENANT <-->|"Visit request, rental apply, QC check & e-sign"| P5
    E_OWNER <-->|"Visit approve, app review, QC confirm & e-sign"| P5
    P5 <-->|"Visit slots"| D11
    P5 <-->|"Rental applications"| D15
    P5 <-->|"Mutual QC checklist"| D18
    P5 <-->|"Agreements & signatures"| D16
    P5 <-->|"Signed agreement PDFs"| D17
    P5 <-->|"Auto-lock property status"| D6
    P5 -->|"Lifecycle audit"| D10
    P5 -->|"Workflow notifications"| D33

    E_TENANT <-->|"Rent payment refs, roommates & move-in/out logs"| P6
    E_OWNER <-->|"Verify payments, deposit deduction & inspections"| P6
    P6 <-->|"Rent & advance ledger"| D19
    P6 <-->|"Payment receipts & history"| D20
    P6 <-->|"Roommate roster"| D21
    P6 <-->|"Shared bills & splits"| D22
    P6 <-->|"Inspection headers"| D24
    P6 <-->|"Room condition items"| D25
    P6 <-->|"Inspection photos"| D26
    P6 -->|"Active lease & rent terms"| D16
    P6 -->|"Payment notifications"| D33

    E_OWNER <-->|"Complaints, maintenance & quote approval"| P7
    E_TENANT <-->|"Maintenance tickets & feedback"| P7
    E_SP <-->|"Accept/reject jobs, submit quote & mark complete"| P7
    P7 <-->|"Order creation & HMAC verify"| E_RZP
    P7 <-->|"Maintenance tickets"| D23
    P7 <-->|"Owner complaints"| D36
    P7 <-->|"Quotations"| D37
    P7 <-->|"Service payments & receipts"| D38
    P7 <-->|"Provider status & ratings"| D35
    P7 -->|"Job & payment alerts"| D33

    E_GUEST <-->|"Calculators & AI search"| P8
    E_TENANT <-->|"NL search, recommendations & trust score"| P8
    E_OWNER <-->|"Fair rent estimate, hazard risk & AI description"| P8
    P8 <-->|"ML inference requests & predictions"| E_ML
    P8 -->|"Listing features & history"| D6
    P8 -->|"Locality hazards"| D34
    P8 -->|"Search & favorite context"| D31
    P8 -->|"Payment & inspection trust signals"| D19
    P8 -->|"Prediction telemetry"| D32

    E_ADMIN <-->|"Approve KYC/listings, assign SP, analytics & settings"| P9
    P9 <-->|"User status"| D1
    P9 <-->|"ID approvals"| D2
    P9 <-->|"Provider approvals"| D35
    P9 <-->|"Property moderation"| D6
    P9 <-->|"Abuse reports"| D13
    P9 <-->|"Complaint assignment"| D36
    P9 <-->|"Locality verification"| D34
    P9 <-->|"Categories & amenities"| D8
    P9 <-->|"System settings & Razorpay keys"| D40
    P9 <-->|"Security audit logs"| D5
    P9 -->|"Admin action alerts"| D33
```

