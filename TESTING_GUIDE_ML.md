# Smart Home v2.0 – സമ്പൂർണ്ണ ഫീച്ചർ ടെസ്റ്റിംഗ് ഗൈഡ് (Complete Testing Guide in Malayalam)

ഈ പ്രോജക്റ്റിലെ **എല്ലാ ഫീച്ചറുകളും** (Core + v2.0 Upgrade) കൃത്യമായി പ്രവർത്തിക്കുന്നുണ്ടോ എന്ന് പരിശോധിക്കാനുള്ള സമ്പൂർണ്ണ ടെസ്റ്റിംഗ് ചെക്ക്‌ലിസ്റ്റ് താഴെ നൽകുന്നു.

---

## 0. പ്രാഥമിക സെറ്റപ്പ് (XAMPP & Database)
1. **XAMPP Control Panel** തുറന്ന് **Apache**, **MySQL** എന്നിവ **Start** ചെയ്യുക.
2. `http://localhost/phpmyadmin` തുറന്ന് `smart_home_db` ഡാറ്റാബേസിലേക്ക് താഴെ പറയുന്ന 3 SQL ഫയലുകൾ ക്രമത്തിൽ **Import** ചെയ്യുക:
   - `database/smart_home.sql`
   - `database/sample_data.sql`
   - `database/upgrade_v2.sql`
3. *(Python ML API പ്രവർത്തിപ്പിക്കാൻ)*: `c:\xampp\htdocs\rental_project\ml\` ഫോൾഡറിൽ ടെർമിനൽ തുറന്ന്:
   - `pip install -r requirements.txt`
   - `python train_model.py`
   - `python app.py` *(പോർട്ട് `5001`-ൽ റൺ ആകും. ഇത് ഓൺ അല്ലെങ്കിലും PHP fallback വഴി ബേസ്‌ലൈൻ പ്രവർത്തിക്കും)*.
4. ബ്രൗസറിൽ `http://localhost/rental_project/` തുറക്കുക.

### ഡെമോ അക്കൗണ്ടുകൾ (എല്ലാത്തിനും Password: `password`)
- **Admin**: `admin@smarthome.local`
- **Owner**: `rajesh.owner@smarthome.local`
- **Dual Role (Owner + Tenant)**: `priya.dual@smarthome.local`
- **Tenant**: `arjun.tenant@smarthome.local`

---

## 1. UI/UX, ആനിമേഷൻ, Dark Mode, ഭാഷ & PWA
1. **GreenNest UI & ആനിമേഷനുകൾ**:
   - ഹോം പേജ് (`index.php`) സ്ക്രോൾ ചെയ്യുമ്പോൾ കാർഡുകൾ smooth ആയി തെളിഞ്ഞുവരുന്നുണ്ടോ (Scroll Reveal) എന്ന് നോക്കുക.
   - KPI നമ്പറുകൾ 0-ൽ നിന്ന് count-up ആകുന്നുണ്ടോ, പ്രോപ്പർട്ടി കാർഡിൽ മൗസ് വെക്കുമ്പോൾ 3D-tilt ആകുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.
2. **Dark / Light Mode Toggle**:
   - നാവിഗേഷൻ ബാറിലെ **Moon/Sun** ഐക്കൺ ക്ലിക്ക് ചെയ്ത് Dark Mode മാറുന്നുണ്ടോ എന്ന് നോക്കുക. പേജ് Refresh ചെയ്താലും തീം മാറരുത്.
3. **English / മലയാളം Switcher**:
   - മുകളിലുള്ള **മലയാളം / English** ബട്ടൺ ക്ലിക്ക് ചെയ്ത് മെനുവും ഹോം പേജ് ടെക്സ്റ്റുകളും മലയാളത്തിലേക്ക് മാറുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.
4. **PWA (Progressive Web App)**:
   - Chrome/Edge അഡ്രസ് ബാറിൽ **Install Smart Home** ഐക്കൺ വരുന്നുണ്ടോ എന്ന് നോക്കുക (`manifest.json`, `sw.js`).

---

## 2. യൂസർ റോളുകൾ, ഓതന്റിക്കേഷൻ & സെക്യൂരിറ്റി
1. **Registration (`auth/register.php`)**:
   - പുതിയൊരു യൂസറെ രജിസ്റ്റർ ചെയ്യുക. *"Both Property Owner & Tenant"* എന്ന ഓപ്ഷൻ തിരഞ്ഞെടുത്ത് Dual-role ടെസ്റ്റ് ചെയ്യാം.
2. **Login & Rate Limiting (`auth/login.php`)**:
   - ശരിയായ പാസ്‌വേഡ് നൽകി ലോഗിൻ ചെയ്യുക.
   - തെറ്റായ പാസ്‌വേഡ് തുടർച്ചയായി നൽകിയാൽ Account Lock / Rate Limiting മുന്നറിയിപ്പ് വരുന്നുണ്ടോ എന്ന് പരിശോധിക്കാം.
3. **Role Switching**:
   - Dual-role അക്കൗണ്ടിൽ (`priya.dual@smarthome.local`) ലോഗിൻ ചെയ്ത് മുകളിലെ **Owner / Tenant** sliding pill ബട്ടൺ വഴി രണ്ട് പോർട്ടലുകളിലേക്കും മാറി നോക്കുക.
4. **Forgot & Reset Password (`auth/forgot_password.php`)**:
   - ഇമെയിൽ നൽകി **Generate Reset Link** ക്ലിക്ക് ചെയ്യുക. സ്ക്രീനിൽ വരുന്ന ലോക്കൽ ലിങ്ക് വഴി പുതിയ പാസ്‌വേഡ് സെറ്റ് ചെയ്യുക (`auth/reset_password.php`).
5. **Profile, PAN, Sessions & Login History (`auth/profile.php`)**:
   - പ്രൊഫൈൽ ഫോട്ടോ അപ്‌ലോഡ് ചെയ്യുക, **PAN Number** (HRA രസീതിനായി) സേവ് ചെയ്യുക.
   - **Verify Email & Mobile** ബട്ടൺ ക്ലിക്ക് ചെയ്ത് Verification Badges പച്ചയാകുന്നുണ്ടോ എന്ന് നോക്കുക.
   - **Active Sessions** ടേബിളിൽ **Revoke** ക്ലിക്ക് ചെയ്ത് സെഷൻ അവസാനിപ്പിക്കാൻ കഴിയുമോ എന്ന് നോക്കുക.
   - **Recent Login History** ടേബിളിൽ ലോഗിൻ വിവരങ്ങൾ കാണുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.
   - **Request Account Deletion** ബട്ടൺ വഴി ഡിലീഷൻ റിക്വസ്റ്റ് അയക്കാൻ സാധിക്കും.
6. **Owner Identity Verification (`owner/verification.php`)**:
   - Owner ആയി ലോഗിൻ ചെയ്ത് Aadhaar/PAN/Ownership Proof അപ്‌ലോഡ് ചെയ്യുക. തുടർന്ന് Admin അക്കൗണ്ടിൽ (`admin/verifications.php`) കയറി Approve ചെയ്താൽ Owner-ന് **Verified** ബാഡ്ജ് ലഭിക്കും.

---

## 3. പ്രോപ്പർട്ടി മാനേജ്‌മെന്റ്, KSEB ബ്ലോക്കർ & 4-Stage Lifecycle
1. **Add Property & AI Description (`owner/add_property.php`)**:
   - ജില്ല, Locality, BHK, വാടക, വെള്ളത്തിന്റെ സ്രോതസ്സ് (Well/Borewell/Pipeline), Flood/Landslide risk, Pet/Bachelor/Family/Student പോളിസികൾ എന്നിവ നൽകുക.
   - **"AI Auto-Write Description"** ബട്ടൺ ക്ലിക്ക് ചെയ്ത് വിവരണം തനിയെ ജനറേറ്റ് ആകുന്നുണ്ടോ എന്ന് നോക്കുക.
   - **360° Panorama URL** (`https://pannellum.org/images/alma.jpg`), **Video Reel** (MP4), ഒന്നിലധികം **Images** എന്നിവ അപ്‌ലോഡ് ചെയ്ത് Publish ചെയ്യുക.
2. **KSEB 13-Digit Duplicate Blocker**:
   - ഇതിനകം ഉപയോഗിച്ച 13-അക്ക KSEB നമ്പർ (ഉദാ: `1156789012341`) നൽകി പുതിയ പ്രോപ്പർട്ടി ആഡ് ചെയ്യാൻ ശ്രമിക്കുക. *"Duplicate Property Blocked"* എന്ന് എറർ വരണം.
   - പബ്ലിക് പേജിൽ KSEB നമ്പർ `XXXX-XXXX-X2341` എന്നിങ്ങനെ Masked ആയാണോ കാണിക്കുന്നത് എന്ന് ഉറപ്പാക്കുക.
3. **Suspicious & Duplicate Flagging**:
   - വാടക ₹1,500-ൽ കുറവോ ₹5,00,000-ൽ കൂടുതലോ നൽകി ഒരു പ്രോപ്പർട്ടി ആഡ് ചെയ്താൽ അത് `flagged` ആയി Admin-ന്റെ അടുത്തേക്ക് പോകും.
4. **4-Stage Lifecycle & Status History (`owner/properties.php`)**:
   - പ്രോപ്പർട്ടിയുടെ സ്റ്റാറ്റസ് `AVAILABLE` -> `VISIT_SCHEDULED` -> `OCCUPIED` -> `NOTICE_PERIOD` (കൂടാതെ `AVAILABLE_SOON`, `TEMPORARILY_UNAVAILABLE`, `SOLD_OUT`) എന്നിങ്ങനെ മാറ്റി നോക്കുക.
5. **15-Day Listing Expiry**:
   - `owner/properties.php`-ൽ **"Still Available"** ബട്ടൺ ക്ലിക്ക് ചെയ്ത് 15 ദിവസത്തേക്ക് കൂടി കാലാവധി നീട്ടുക.
6. **Rent Increase History (`owner/edit_property.php`)**:
   - പ്രോപ്പർട്ടിയുടെ വാടക മാറ്റി **Reason for Rent Change** നൽകി സേവ് ചെയ്യുക. `property_details.php`-ൽ **Rent Change History** കാണാം; വാടക കുറച്ചാൽ Watchlist-ലുള്ളവർക്ക് Price Drop നോട്ടിഫിക്കേഷനും പോകും.

---

## 4. അഡ്വാൻസ്ഡ് സെർച്ച്, AI NL Search, മാപ്പ് & Comparison
1. **AI Natural Language Search**:
   - ഹോം പേജിലോ `public/browse.php`-യിലോ ഉള്ള AI ബാറിൽ `"2BHK family house near Kakkanad under 20k with well water"` എന്ന് ടൈപ്പ് ചെയ്ത് **AI Search** ക്ലിക്ക് ചെയ്യുക. ഫിൽട്ടറുകൾ തനിയെ സെറ്റ് ആകുന്നത് കാണാം.
2. **AJAX Filtering & Skeleton Shimmer (`public/browse.php`)**:
   - പേജ് റീലോഡ് ആകാതെ ജില്ല, വാടക, BHK, Furnishing, Flood Risk, Verified Owner തുടങ്ങിയ ഫിൽട്ടറുകൾ മാറ്റി നോക്കുക. ലോഡ് ആകുമ്പോൾ Skeleton shimmer കാണണം.
   - **Save This Search** വഴി ഫിൽട്ടർ സേവ് ചെയ്യുക.
   - **Map View** ബട്ടൺ ക്ലിക്ക് ചെയ്ത് Leaflet മാപ്പിൽ പ്രോപ്പർട്ടി പിൻ (Markers) കാണുന്നുണ്ടോ എന്ന് നോക്കുക.
3. **Property Details, 360° Tour & Nearby Commute (`public/property_details.php`)**:
   - **360° Virtual Room Tour** (Pannellum) മൗസ് ഉപയോഗിച്ച് തിരിച്ചു നോക്കുക.
   - **Leaflet Map**-ന് താഴെ അടുത്തുള്ള Hospital, Bus Stand, Railway/Metro, School, Supermarket എന്നിവയുടെ ദൂരവും (km) ഡ്രൈവ് സമയവും (mins) കാണുന്നുണ്ടോ എന്ന് നോക്കുക.
   - വലതുവശത്ത് **AI Fair Rent Estimate** (Reasonable / High-priced / Low-priced) കാണുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.
   - താഴെയുള്ള **Report Suspicious/Duplicate Listing** ഫോം വഴി ഒരു റിപ്പോർട്ട് അയച്ചു നോക്കുക.
4. **4-Property Comparison (`public/compare.php`)**:
   - 2 മുതൽ 4 വരെ പ്രോപ്പർട്ടികളിൽ **+ Compare** ക്ലിക്ക് ചെയ്ത് താഴെ വരുന്ന Compare Bar വഴി `compare.php` തുറക്കുക. വ്യത്യാസമുള്ള വരികൾ `Diff` ബാഡ്ജ് സഹിതം Highlight ചെയ്തിട്ടുണ്ടാകും.
5. **Favorites & Watchlist (`tenant/favorites.php`)**:
   - പ്രോപ്പർട്ടി കാർഡിലെ Heart ഐക്കൺ ക്ലിക്ക് ചെയ്ത് Watchlist-ൽ ചേർക്കുക.

---

## 5. ചാറ്റ്, വിസിറ്റ് ബുക്കിംഗ് & അപ്ലിക്കേഷൻ
1. **Direct Owner-Tenant Chat (`tenant/messages.php` / `owner/messages.php`)**:
   - Tenant ആയി പ്രോപ്പർട്ടി പേജിൽ നിന്ന് **Chat with Owner** ക്ലിക്ക് ചെയ്യുക.
   - ടെക്സ്റ്റ് മെസ്സേജും ഫയലും (Image/PDF) അയക്കുക. Online/Offline സ്റ്റാറ്റസും Read receipt (`✓✓`) ഉം പ്രവർത്തിക്കുന്നുണ്ടോ എന്ന് നോക്കുക. **Block / Unblock** ബട്ടണും ടെസ്റ്റ് ചെയ്യുക.
2. **Visit Booking (`tenant/visits.php` & `owner/visits.php`)**:
   - Tenant ആയി ഒരു തീയതിയും ടൈം സ്ലോട്ടും ബുക്ക് ചെയ്യുക.
   - Owner അത് **Approve** ചെയ്താൽ, അതേ തീയതിയിലും സ്ലോട്ടിലും മറ്റൊരു Tenant ബുക്ക് ചെയ്യാൻ ശ്രമിക്കുമ്പോൾ *"slot is already booked"* എന്ന് തടയുന്നുണ്ടോ എന്ന് നോക്കുക.
   - വിസിറ്റ് കഴിഞ്ഞാൽ Tenant-ന് **Visit Feedback** നൽകാം.
3. **Rental Application & Trust Score (`tenant/apply.php` & `owner/applications.php`)**:
   - Tenant ആയി ID Proof, Supporting Doc എന്നിവ അപ്‌ലോഡ് ചെയ്ത് അപേക്ഷിക്കുക.
   - Owner (`owner/applications.php`) തുറക്കുമ്പോൾ Tenant-ന്റെ **Trust Score (0-100)** കാണാം.
   - Owner **Approve** ക്ലിക്ക് ചെയ്താൽ പ്രോപ്പർട്ടി തനിയെ `OCCUPIED` ആകുകയും Agreement + First Month Rent Ledger ഉണ്ടാകുകയും ചെയ്യും.

---

## 6. ഡിജിറ്റൽ എഗ്രിമെന്റ് (E-Sign), പോലീസ് ഫോം & ഇൻസ്പെക്ഷൻ
1. **Interactive E-Signature (`public/agreement_esign.php`)**:
   - `owner/agreements.php` അല്ലെങ്കിൽ `tenant/agreements.php`-ൽ നിന്ന് **"E-Sign & View PDF"** തുറക്കുക.
   - Canvas-ൽ ഒപ്പിട്ട് **Sign & Save Agreement** ക്ലിക്ക് ചെയ്യുക (Confetti ആനിമേഷൻ വരും). **Print / Save as PDF** ക്ലിക്ക് ചെയ്ത് PDF പ്രിവ്യൂ നോക്കുക.
   - Document Vault-ലേക്ക് ഒപ്പിട്ട PDF അപ്‌ലോഡ് ചെയ്യുക, **Renew +11 Months** ടെസ്റ്റ് ചെയ്യുക.
2. **Move-Out Notice & Confirmation**:
   - `tenant/agreements.php`-ൽ **Submit Move-Out Notice** നൽകിയാൽ പ്രോപ്പർട്ടി `NOTICE_PERIOD` ആകും.
   - `owner/agreements.php`-ൽ **Confirm Move-Out & Make Available** ക്ലിക്ക് ചെയ്താൽ പ്രോപ്പർട്ടി വീണ്ടും `AVAILABLE` ആകും.
3. **Kerala Tenant Police Verification (`owner/police_verification.php`)**:
   - Owner പോർട്ടലിൽ നിന്ന് Tenant-ന്റെ വിവരങ്ങൾ ഓട്ടോമാറ്റിക്കായി നിറഞ്ഞ കേരള പോലീസ് വെരിഫിക്കേഷൻ ഫോം **Print / Save PDF** ചെയ്യാൻ കഴിയുന്നുണ്ടോ എന്ന് നോക്കുക.
4. **Move-In / Move-Out Condition Log & Deposit Calculator (`owner/inspections.php`, `tenant/inspections.php`)**:
   - Walls, Doors, Fans, Taps തുടങ്ങിയവയുടെ Condition രേഖപ്പെടുത്തി ഫോട്ടോ അപ്‌ലോഡ് ചെയ്യുക.
   - **Move-Out Inspection**-ൽ Repair Cost നൽകുമ്പോൾ മുകളിലുള്ള **Security Deposit Settlement Calculator**-ൽ Security Deposit-ൽ നിന്ന് ആ തുക കുറച്ച് ബാക്കി **Refundable Balance** കാണിക്കുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.

---

## 7. വാടക പേയ്‌മെന്റ്, HRA രസീത് & റൂംമേറ്റ് സ്പ്ലിറ്റ്
1. **Razorpay / UPI & Manual Payment (`tenant/rent.php` & `owner/rent.php`)**:
   - Tenant ആയി **"Pay Online (Razorpay / UPI)"** ക്ലിക്ക് ചെയ്ത് Confirm ചെയ്യുക. ഉടൻ തന്നെ `paid` ആകുകയും **"Download HRA Receipt"** ബട്ടൺ വരുകയും ചെയ്യും.
   - Manual Payment-നായി Transaction Ref-ഉം രസീതും അപ്‌ലോഡ് ചെയ്യുക -> Owner (`owner/rent.php`) **Verify & Mark Paid** ക്ലിക്ക് ചെയ്യുക.
2. **HRA Rent Receipt (`tenant/rent_receipt.php`)**:
   - Receipt No, Owner PAN, Tenant വിവരങ്ങൾ, Property Address, Digital Stamp എന്നിവ സഹിതമുള്ള രസീത് Print/PDF ചെയ്യാൻ കഴിയുന്നുണ്ടോ എന്ന് നോക്കുക.
3. **Roommate Rent & Utility Split (`tenant/roommates.php`)**:
   - റൂംമേറ്റ്‌സിനെ (ഉദാ: 60% / 40% share) ആഡ് ചെയ്യുക.
   - KSEB/Water/Internet ബിൽ ആഡ് ചെയ്ത് Equal അല്ലെങ്കിൽ Custom % ആയി Split ചെയ്യുക. ഓരോരുത്തരുടെയും **Mark Paid** ക്ലിക്ക് ചെയ്ത് Settlement Summary അപ്‌ഡേറ്റ് ആകുന്നത് കാണുക.

---

## 8. മെയിന്റനൻസ്, സർവീസ് ഡയറക്ടറി, നോട്ടീസ് ബോർഡ് & ലോക്കാലിറ്റി
1. **Service Provider Directory (`public/services.php`)**:
   - കാറ്റഗറി/ജില്ല അനുസരിച്ച് പ്ലംബർ, ഇലക്ട്രീഷ്യൻ, മൂവേഴ്‌സ് എന്നിവരെ ഫിൽട്ടർ ചെയ്യുക. പുതിയ പ്രൊവൈഡറെ ആഡ് ചെയ്തു നോക്കുക.
2. **Maintenance Tickets (`tenant/maintenance.php` & `owner/maintenance.php`)**:
   - Tenant ആയി Emergency flag ഇട്ട് ഫോട്ടോ സഹിതം ഒരു ടിക്കറ്റ് ഇടുക.
   - Owner (`owner/maintenance.php`)-ൽ Technician Name ബോക്സിൽ ക്ലിക്ക് ചെയ്ത് ഡയറക്ടറിയിൽ നിന്ന് ടെക്നീഷ്യനെ തിരഞ്ഞെടുത്ത്, Cost രേഖപ്പെടുത്തി **Resolved** ആക്കുക.
   - Tenant-ന് Resolution-ന് **Feedback** നൽകാൻ സാധിക്കും.
3. **Digital Notice Board (`owner/notice_board.php` & `tenant/notice_board.php`)**:
   - Owner ഒരു നോട്ടീസ് (Normal/Important/Urgent) പോസ്റ്റ് ചെയ്യുക. Tenant-ന്റെ Notice Board-ലും Notification Center-ലും (`auth/notifications.php`) അത് വരുന്നുണ്ടോ എന്ന് നോക്കുക.
4. **Locality & Risk Guide (`public/locality_info.php`)**:
   - Flood/Landslide/Water scarcity വിവരങ്ങൾ കാണുക. Owner പുതിയ വിവരം നൽകിയാൽ അത് `Unverified` ആയും Admin (`admin/locality.php`) Verify ചെയ്താൽ `Admin Verified` ആയും മാറുന്നത് കാണാം.

---

## 9. കാൽക്കുലേറ്ററുകൾ, ML, അഡ്മിൻ പാനൽ & ക്രോൺ ജോബ്
1. **Calculators & AI Fair Rent (`public/calculators.php`)**:
   - **AI Fair Rent Predictor**, **Rental Affordability**, **Advance & Deposit**, **Property Investment Yield** കാൽക്കുലേറ്ററുകൾ ഓരോന്നും കണക്കുകൂട്ടുന്നുണ്ടോ എന്ന് പരിശോധിക്കുക.
2. **Admin Dashboard & Analytics (`admin/index.php`)**:
   - `admin@smarthome.local` ആയി ലോഗിൻ ചെയ്യുക.
   - **Chart.js** ഗ്രാഫുകൾ (District-Wise Listings, Property Types), **Rental Demand Analytics** (High/Moderate/Low), **Export CSV**, **Print Report** എന്നിവ പരിശോധിക്കുക.
3. **Admin Moderation**:
   - `admin/users.php` (Suspend/Activate)
   - `admin/verifications.php` (Owner ID Approve/Reject)
   - `admin/properties.php` (Approve/Reject/Verify KSEB)
   - `admin/reports.php` (Resolve/Dismiss Reports)
   - `admin/audit_logs.php` (Audit Trail, ML Logs, System Settings Save)
4. **Daily Cron Job (`cron/daily_tasks.php`)**:
   - `http://localhost/rental_project/cron/daily_tasks.php` ഓപ്പൺ ചെയ്താൽ 15-day expiry, overdue rent, agreement expiry reminders എന്നിവ പ്രവർത്തിച്ച് ഔട്ട്പുട്ട് കാണിക്കും.
