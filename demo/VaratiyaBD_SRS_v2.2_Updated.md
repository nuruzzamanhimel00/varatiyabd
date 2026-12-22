# Software Requirements Specification (SRS)
# Project: VaratiyaBD

**Document Version:** 2.2 — Updated  
**Project Type:** Location-Based Property Rental Marketplace  
**Initial Project Scope:** Free MVP Listing Platform  
**Target Market:** Bangladesh  
**Initial Target Cities:** Dhaka, Khulna, Chattogram  
**Primary Language:** Bangla  
**Secondary Language:** English  
**Primary Revenue Model:** Google AdSense  
**Backend:** Laravel  
**Frontend:** React.js + Inertia.js  
**Database:** MySQL  
**Future Expansion:** Complete Rental Management Platform

---

# 1. Project Overview

## 1.1 Project Introduction

VaratiyaBD একটি location-based online property rental marketplace। এই প্ল্যাটফর্মের মাধ্যমে বাড়িওয়ালা, সম্পত্তির মালিক এবং ভাড়া দিতে আগ্রহী ব্যক্তিরা তাদের সম্পত্তির বিজ্ঞাপন প্রকাশ করতে পারবেন।

অন্যদিকে, যাদের বাসা, ফ্ল্যাট, রুম, সাবলেট, মেস, দোকান, অফিস, গোডাউন অথবা অন্য কোনো জায়গা ভাড়া প্রয়োজন, তারা GPS location অথবা manually selected location ব্যবহার করে কাছাকাছি ভাড়ার সম্পত্তি খুঁজে পাবেন।

ব্যবহারকারীরা interactive map এবং property listing-এর মাধ্যমে সম্পত্তি দেখতে পারবেন। প্রতিটি property-তে একাধিক ছবি এবং short video যুক্ত করা যাবে।

ব্যবহারকারীরা property details দেখে সরাসরি Seller-এর সঙ্গে phone অথবা WhatsApp-এর মাধ্যমে যোগাযোগ করতে পারবেন।

প্রথম পর্যায়ে প্ল্যাটফর্মটি Free MVP Listing Platform হিসেবে চালু হবে।

## 1.2 Project Objectives

1. বাংলাদেশের জন্য একটি কেন্দ্রীয় online rental marketplace তৈরি করা।
2. বাড়িওয়ালা এবং ভাড়াটিয়াদের মধ্যে সহজ যোগাযোগের ব্যবস্থা করা।
3. GPS এবং location-based search-এর মাধ্যমে কাছাকাছি property খুঁজে দেওয়া।
4. OpenStreetMap ব্যবহার করে interactive map তৈরি করা।
5. Property image এবং short video gallery যুক্ত করা।
6. Seller-দের বিনামূল্যে property listing প্রকাশের সুযোগ দেওয়া।
7. Buyer-দের advanced search এবং filtering সুবিধা দেওয়া।
8. Admin approval এবং moderation-এর মাধ্যমে platform-এর মান বজায় রাখা।
9. Dynamic CMS-এর মাধ্যমে website content পরিচালনা করা।
10. Bangla এবং English multilingual support দেওয়া।
11. SEO-friendly architecture তৈরি করে organic traffic বৃদ্ধি করা।
12. Google AdSense-এর মাধ্যমে revenue generate করা।
13. ভবিষ্যতে Rental Management Platform-এ expand করার উপযোগী architecture তৈরি করা।

## 1.3 Initial Target Locations

প্রথম পর্যায়ে:

- Dhaka
- Khulna
- Chattogram

প্রতিটি শহরের অধীনে জেলা, থানা, উপজেলা, এলাকা, মহল্লা, রোড, সেক্টর এবং ব্লক পরিচালনা করা যাবে।

ভবিষ্যতে নতুন শহর বা জেলা যুক্ত করতে application architecture পরিবর্তন করা যাবে না।

---

# 2. Project Scope

## 2.1 Phase 1 — Free MVP Listing Platform

বর্তমান development scope:

- Authentication and User Management
- Admin Approval System
- Role and Permission Management
- Property Category Management
- Property Listing Management
- Property Image Gallery
- Property Short Video Gallery
- Location Management
- OpenStreetMap Integration
- GPS Location Detection
- Manual Location Selection
- Nearby Property Search
- Radius-Based Search
- Advanced Search and Filtering
- Property Details
- Seller Contact
- Inquiry Management
- Favourite Properties
- Saved Searches
- Property Visit Requests
- In-App Notifications
- Email Notifications
- Support Ticket Management
- Property Reporting
- Seller Verification
- Dynamic CMS
- Reusable CMS Sections
- Custom Page Builder
- Bangla and English Language
- Admin Dashboard
- SEO Management
- XML Sitemap
- Google AdSense Integration
- Analytics and Reporting
- Responsive Mobile-First Design

## 2.2 Future Phase — Rental Management Platform

নিচের ফিচারগুলো ভবিষ্যতের জন্য থাকবে, বর্তমান MVP-এর অংশ নয়:

- Online Property Booking
- Rental Agreement Management
- Digital Agreement Generation
- Tenant Management
- Landlord Management
- Online Rent Collection
- Payment Gateway
- Security Deposit Management
- Monthly Rent Tracking
- Payment Receipts
- Lease Renewal
- Property Maintenance Requests
- Rental Financial Reports

বর্তমান MVP-তে কোনো mandatory payment, listing fee, booking payment বা commission থাকবে না।

---

# 3. User Roles and Permissions

## 3.1 Admin

Admin পুরো application পরিচালনা করবেন।

প্রধান দায়িত্ব:

- User Management
- User Approval
- Seller and Buyer Management
- Property Approval and Moderation
- Category Management
- Location and Place Management
- CMS Management
- SEO Management
- Advertisement Management
- Support Ticket Management
- Property Report Management
- Email Notification Settings
- Analytics and Reporting
- System Settings
- Activity Logs

## 3.2 Seller

Seller নিজের property listing পরিচালনা করতে পারবেন।

Features:

- Create Property Listing
- Upload Multiple Images
- Upload Short Videos
- Set Property Location
- Set Rent and Other Charges
- Manage Property Facilities
- Edit Own Listings
- View Approval Status
- Manage Property Availability
- Mark Property as Rented
- View Property Performance
- Manage Inquiries
- Manage Visit Requests
- Receive In-App Notifications
- Receive Email Notifications
- Create Support Tickets

## 3.3 Buyer / Tenant

Buyer property search এবং rental inquiry করতে পারবেন।

Features:

- GPS-Based Property Search
- Manual Location Search
- Radius-Based Search
- Map View and List View
- Advanced Filters
- View Property Images and Videos
- Contact Seller
- WhatsApp Contact
- Add Favourite
- Save Search
- Request Property Visit
- Report Property
- Receive Notifications
- Receive Email Notifications
- Create Support Tickets

## 3.4 Multiple Roles per Account

একজন User একই Account থেকে Seller এবং Buyer—দুই ধরনের কাজ করতে পারবেন।

## 3.5 Account Status

- Pending
- Approved
- Rejected
- Suspended
- Blocked

নতুন registration-এর পর account Pending থাকবে।

Admin approval ছাড়া protected user services ব্যবহার করা যাবে না। Public visitors approved property দেখতে পারবেন।

---

# 4. Authentication and User Management

## 4.1 Registration

Registration fields:

- Full Name
- Email
- Mobile Number
- Password
- Confirm Password
- Preferred Role / Service Type

Optional:

- Profile Image
- Address
- Short Bio

Registration-এর সময় Terms and Conditions এবং Privacy Policy গ্রহণ করতে হবে।

## 4.2 Authentication Features

- Login
- Logout
- Forgot Password
- Reset Password
- Change Password
- Email Verification
- Session Management
- Account Status Validation

## 4.3 Admin-Created Accounts

Admin নতুন account তৈরি করতে পারবেন এবং প্রয়োজন অনুযায়ী account approve করতে পারবেন।

## 4.4 User Verification

- Email Verified
- Phone Verified
- Admin Verified

NID verification MVP-এর জন্য বাধ্যতামূলক নয়।

---

# 5. Property Category Management

Admin dynamic category এবং subcategory তৈরি, edit, delete, activate, deactivate এবং reorder করতে পারবেন।

## 5.1 Residential

- Flat / Apartment
- Full House
- Single Room
- Sublet
- Bachelor Room
- Family Room
- Mess
- Hostel

## 5.2 Commercial

- Shop
- Showroom
- Retail Space
- Restaurant Space
- Shopping Space
- Commercial Building

## 5.3 Office

- Office Space
- Commercial Office
- Co-working Space

## 5.4 Industrial

- Warehouse
- Godown
- Factory Space
- Industrial Building
- Storage Space

Category অনুযায়ী dynamic property fields নির্ধারণ করা যাবে।

---

# 6. Property Listing Management

## 6.1 Property Information

প্রতিটি property listing-এ থাকবে:

### General Information

- Property Title
- Category
- Subcategory
- Description
- Property Size
- Rental Price
- Rent Type
- Available From
- Availability Status

### Location Information

- Division
- District
- City
- Thana / Upazila
- Area
- Road / Sector / Block
- Full Address
- Latitude
- Longitude

### Residential Attributes

- Bedroom
- Bathroom
- Balcony
- Floor Number
- Total Floors
- Furnished / Unfurnished
- Family / Bachelor Preference
- Parking
- Lift

### Commercial Attributes

- Shop Size
- Floor Number
- Frontage
- Electricity
- Commercial Usage Type

### Industrial Attributes

- Warehouse Size
- Loading / Unloading Facility
- Vehicle Access
- Electricity Capacity
- Storage Type

### Financial Information

- Monthly Rent
- Advance Rent
- Security Deposit
- Service Charge
- Utility Bill
- Other Charges

সব আর্থিক পরিমাণ BDT-তে সংরক্ষণ করতে হবে।

## 6.2 Property Image Gallery

Seller একাধিক ছবি আপলোড করতে পারবেন।

Features:

- Multiple Image Upload
- Cover Image Selection
- Image Preview
- Image Reordering
- Image Removal
- Image Compression
- Thumbnail Generation
- Responsive Image Sizes
- Lazy Loading
- File Type Validation
- File Size Validation

Recommended formats: JPG, JPEG, PNG, WebP।

## 6.3 Property Short Video Gallery

Property-এর সঙ্গে short video upload করার সুবিধা থাকবে।

Features:

- Multiple Video Upload
- Video Preview
- Video Thumbnail
- Video Title / Caption
- Video Reordering
- Cover Video Selection
- Video Deletion
- Video Processing Status
- Duration Validation
- File Size Validation
- File Format Validation
- Responsive Video Player
- Lazy Loading
- Poster Image

প্রাথমিকভাবে 15–60 seconds-এর short video support করা যেতে পারে। Admin configurable duration এবং file size limit নির্ধারণ করতে পারবেন।

Recommended formats:

- MP4
- WebM

Video upload-এর workflow:

1. File validation।
2. Secure storage-এ upload।
3. Thumbnail generation।
4. প্রয়োজন হলে queue job দিয়ে video processing।
5. Processing complete হলে gallery-তে প্রদর্শন।

Video যেন property page-এর loading performance নষ্ট না করে, এজন্য optimized delivery এবং lazy loading ব্যবহার করতে হবে।

## 6.4 Property Status

- Draft
- Pending
- Approved
- Rejected
- Rented
- Unavailable
- Expired
- Archived

শুধু Approved এবং Available property public search-এ দেখা যাবে।

## 6.5 Property Approval

Admin পারবেন:

- Approve
- Reject
- Request Changes
- Add Internal Notes
- Review Images and Videos
- Verify Location
- Check Duplicate Listings

Seller approval status এবং rejection reason দেখতে পারবেন।

## 6.6 Property Edit and Expiry

Seller নিজের property edit করতে পারবেন।

গুরুত্বপূর্ণ তথ্য পরিবর্তন হলে পুনরায় approval প্রয়োজন হতে পারে। কোন পরিবর্তনে approval প্রয়োজন হবে তা Admin configuration থেকে নির্ধারণ করা যাবে।

Property listing-এর expiry date থাকবে। Expired property active search থেকে সরিয়ে দিতে হবে।

Seller অনুমোদিত নিয়ম অনুযায়ী listing renew করতে পারবেন।

## 6.7 Property Close

Seller property-কে নিচের status দিতে পারবেন:

- Rented
- Unavailable
- No Longer Available

Rented property active search-এ দেখানো যাবে না।

---

# 7. Location, OpenStreetMap and Place Management

## 7.1 Map Technology

- OpenStreetMap
- Leaflet.js
- Browser Geolocation API
- Laravel Backend
- MySQL Geographic Coordinates
- Haversine Formula / MySQL Spatial Queries

Google Maps Paid API MVP-এর জন্য বাধ্যতামূলক নয়।

## 7.2 GPS Location Search

Buyer Search Near Me ব্যবহার করতে পারবেন।

Workflow:

1. Browser location permission চাইবে।
2. User অনুমতি দিলে latitude এবং longitude পাওয়া যাবে।
3. Buyer radius নির্বাচন করবেন।
4. Backend কাছাকাছি available properties খুঁজবে।
5. Map-এ property marker দেখাবে।
6. পাশাপাশি listing cards দেখাবে।

GPS permission না দিলে manual location ব্যবহার করা যাবে।

## 7.3 Manual Location Search

Buyer নিচের তথ্য দিয়ে location select করতে পারবেন:

- City
- District
- Thana
- Area
- Road
- Sector
- Locality

Map থেকে সরাসরি location select করাও সম্ভব হবে।

## 7.4 Radius-Based Search

Available radius:

- 1 KM
- 3 KM
- 5 KM
- 10 KM
- 15 KM
- 20 KM
- 30 KM

Default radius: 10 KM.

Admin প্রয়োজন অনুযায়ী radius options পরিবর্তন করতে পারবেন।

Distance calculation geographic coordinates ব্যবহার করে করতে হবে।

## 7.5 Interactive Map Features

- Zoom In / Zoom Out
- Map Drag
- Property Markers
- Marker Clustering
- Property Preview Popup
- Selected Property Highlight
- Map View
- List View
- Search Within Map Area

Marker click করলে property preview দেখাবে:

- Property Image
- Title
- Rent
- Category
- Location
- Distance
- View Details

## 7.6 Map and Listing Synchronization

Map এবং property listing একই search results ব্যবহার করবে।

- Filter পরিবর্তন করলে map এবং list উভয়ই update হবে।
- Property card select করলে সংশ্লিষ্ট marker highlight হবে।
- Marker select করলে সংশ্লিষ্ট property card highlight হবে।
- বড় result-এর জন্য pagination এবং marker clustering ব্যবহার করতে হবে।

## 7.7 Missing Place Data Management

OpenStreetMap-এ কোনো জায়গা, এলাকা বা landmark পাওয়া না গেলে application-এর নিজস্ব Place Management System ব্যবহার করা হবে।

Workflow:

1. User অথবা Admin missing place report করতে পারবেন।
2. Application available geocoding/search provider থেকে place search করবে।
3. প্রয়োজন অনুযায়ী অনুমোদিত external source ব্যবহার করা হবে।
4. Admin search result review করবেন।
5. Duplicate place যাচাই হবে।
6. Admin verified place application database-এ যুক্ত করবেন।
7. Place-এর name, category, address, latitude, longitude, source এবং verification status সংরক্ষণ হবে।
8. পরবর্তী search-এ application-এর নিজস্ব place database থেকেও ফলাফল পাওয়া যাবে।

## 7.8 Place Categories

- School
- College
- University
- Hospital
- Clinic
- Market
- Shopping Mall
- Mosque
- Park
- Bus Stand
- Railway Station
- Metro Station
- Bank
- Restaurant
- Government Office
- Other Important Places

## 7.9 Place Data Sources and Licensing

Place data সংগ্রহের ক্ষেত্রে:

- OpenStreetMap data ব্যবহার করতে হবে ODbL এবং attribution requirements মেনে।
- Public OSM tile server-কে unlimited production tile hosting হিসেবে ব্যবহার করা যাবে না।
- প্রয়োজনে suitable OSM-compatible tile provider ব্যবহার করতে হবে।
- Google Search বা Google Maps-এর restricted data অনুমতি ছাড়া copy করে OpenStreetMap বা application database-এ সংরক্ষণ করা যাবে না।
- Google Places API বা অন্য commercial provider ব্যবহার করলে তাদের licensing এবং storage policy অনুসরণ করতে হবে।
- Application-এর নিজস্ব manually verified place database রাখা যাবে।
- Place source, verification status এবং update date সংরক্ষণ করতে হবে।

## 7.10 Admin Place Management

Admin পারবেন:

- Add Place
- Edit Place
- Archive Place
- Import Authorized Place Data
- Search Duplicate Places
- Approve User-Submitted Places
- Set Place Category
- Set Coordinates
- Mark as Verified
- Manage Place Visibility

---

# 8. Advanced Property Search and Filtering

Search criteria:

- Keyword
- Property Category
- Subcategory
- City
- District
- Thana
- Area
- Radius
- Minimum Rent
- Maximum Rent
- Minimum Size
- Maximum Size
- Bedroom
- Bathroom
- Furnished / Unfurnished
- Parking
- Lift
- Available From
- Family / Bachelor
- Verified Seller
- Availability

Sorting:

- Latest
- Lowest Rent
- Highest Rent
- Nearest First
- Largest Property

সব filter clear করার ব্যবস্থা থাকবে।

Search result-এর মোট সংখ্যা দেখাতে হবে।

---

# 9. Property Details Page

প্রতিটি approved property-এর আলাদা public URL থাকবে।

Property details page-এ থাকবে:

- Property Title
- Image Gallery
- Short Video Gallery
- Description
- Monthly Rent
- Advance Rent
- Security Deposit
- Service Charge
- Facilities
- Property Size
- Category
- Full Location
- Interactive Map
- Availability
- Seller Information
- Seller Verification
- Published Date
- Updated Date
- Similar Properties
- Nearby Properties

User actions:

- Contact Seller
- WhatsApp Seller
- Add Favourite
- Share Property
- Report Listing
- Request Property Visit

---

# 10. Seller Contact and Inquiry Management

## 10.1 Direct Contact

Buyer নিচের মাধ্যমে Seller-এর সঙ্গে যোগাযোগ করতে পারবেন:

- Phone Call
- WhatsApp
- Inquiry Form

Seller নিজের contact privacy settings নিয়ন্ত্রণ করতে পারবেন।

## 10.2 Inquiry Management

Buyer contact request করলে inquiry record তৈরি হবে।

Inquiry information:

- Buyer
- Seller
- Property
- Contact Type
- Date
- Time
- Status

Inquiry statuses:

- New
- Contacted
- Interested
- Not Interested
- Completed
- Closed

Phone বা WhatsApp-এর বাইরের conversation স্বয়ংক্রিয়ভাবে track করা সম্ভব নয়। তাই actual rental deal complete হয়েছে কি না, তা user-এর দেওয়া status-এর ওপর নির্ভর করবে।

## 10.3 Seller Inquiry Dashboard

Seller দেখতে পারবেন:

- Total Views
- Total Inquiries
- Contact Requests
- Visit Requests
- Property-wise Inquiry Count

---

# 11. Favourite and Saved Search

## 11.1 Favourite Properties

Buyer পারবেন:

- Property Favourite করতে।
- Favourite Remove করতে।
- Saved Properties দেখতে।
- Property Availability দেখতে।

## 11.2 Saved Searches

Buyer নিজের search criteria save করতে পারবেন।

উদাহরণ:

- Location: Uttara
- Radius: 5 KM
- Category: Flat
- Budget: BDT 10,000–15,000

ভবিষ্যতে saved search অনুযায়ী নতুন property notification পাঠানো যাবে।

---

# 12. Property Visit Request

Buyer property visit-এর জন্য request পাঠাতে পারবেন।

Information:

- Property
- Preferred Date
- Preferred Time
- Message
- Buyer Information

Seller actions:

- Accept
- Reject
- Suggest Another Time
- Mark Completed

Statuses:

- Pending
- Accepted
- Rejected
- Rescheduled
- Completed
- Cancelled

এটি শুধু property visit coordination-এর জন্য। কোনো booking বা rental agreement তৈরি করবে না।

---

# 13. Support and Issue Management

## 13.1 Contact Us

Public Contact Page থাকবে।

Fields:

- Name
- Email
- Phone
- Subject
- Message
- Attachment (Optional)

## 13.2 Support Ticket

Login করা User support ticket তৈরি করতে পারবেন।

Categories:

- Account Issue
- Registration Issue
- Login Issue
- Property Listing Issue
- Fake Listing
- Seller Complaint
- Buyer Complaint
- Technical Issue
- Other

Ticket information:

- Ticket Number
- User
- Category
- Subject
- Description
- Attachment
- Priority
- Status
- Assigned Admin
- Created Date
- Updated Date

Example: `TKT-2026-00001`

## 13.3 Ticket Status

- Open
- In Progress
- Waiting for User
- Resolved
- Closed

## 13.4 Ticket Communication

User এবং Admin ticket-এর মাধ্যমে message আদান-প্রদান করতে পারবেন।

User পারবেন:

- Ticket History দেখতে।
- Reply দিতে।
- Attachment দিতে।
- Ticket Status দেখতে।

Admin পারবেন:

- Ticket দেখতে।
- Assign করতে।
- Priority নির্ধারণ করতে।
- Reply দিতে।
- Internal Note দিতে।
- Resolve করতে।
- Close বা Reopen করতে।

## 13.5 Property Reporting

প্রতিটি property details page-এ Report This Listing থাকবে।

Report reasons:

- Fake Property
- Incorrect Information
- Wrong Location
- Duplicate Listing
- Already Rented
- Suspicious Seller
- Inappropriate Content
- Other

Admin অভিযোগ যাচাই করে ব্যবস্থা নিতে পারবেন।

---

# 14. Notification Management

Application-এ **In-App Notification এবং Email Notification—দুটিই বাধ্যতামূলক**।

Notification system এমনভাবে তৈরি করতে হবে যাতে প্রতিটি notification event অনুযায়ী নির্ধারণ করা যায় কোন মাধ্যমে notification পাঠানো হবে।

## 14.1 In-App Notifications

Notification events:

- Registration Approved
- Registration Rejected
- Account Status Changed
- Property Approved
- Property Rejected
- Property Change Requested
- New Inquiry
- New Visit Request
- Visit Accepted
- Visit Rejected
- Visit Rescheduled
- Support Ticket Updated
- Property Expiry Reminder

User পারবেন:

- Notification দেখতে।
- Mark as Read করতে।
- Mark All as Read করতে।
- Notification History দেখতে।

## 14.2 Email Notifications

Application থেকে transactional email পাঠানো বাধ্যতামূলক।

Email notification events:

### Account and Authentication

- Welcome / Registration Confirmation
- Email Verification
- Account Approved
- Account Rejected
- Account Suspended
- Password Reset
- Password Changed

### Property Management

- Property Submitted Successfully
- Property Approved
- Property Rejected
- Property Changes Requested
- Property Expiry Reminder
- Property Expired
- Property Rented / Status Updated

### Buyer and Seller Interaction

- New Buyer Inquiry
- New Property Visit Request
- Visit Request Accepted
- Visit Request Rejected
- Visit Request Rescheduled
- Saved Search Alert (যদি user enable করেন)

### Support and Reporting

- Support Ticket Created
- Support Ticket Reply
- Support Ticket Status Updated
- Property Report Received (প্রয়োজনে সংশ্লিষ্ট Admin-কে)

## 14.3 Email Template Management

Admin panel থেকে email template পরিচালনা করা যাবে।

প্রতিটি email template-এ থাকবে:

- Template Name
- Email Subject
- Email Body
- Language
- Status
- Available Dynamic Variables

উদাহরণ dynamic variables:

- `{{user_name}}`
- `{{property_title}}`
- `{{property_url}}`
- `{{ticket_number}}`
- `{{visit_date}}`
- `{{site_name}}`

Email template Bangla এবং English—দুই ভাষায় রাখা যাবে।

User-এর preferred language অনুযায়ী email পাঠানো হবে। Language preference না থাকলে Bangla ব্যবহার করা হবে।

## 14.4 Email Settings

Admin settings থেকে পরিচালনা করা যাবে:

- SMTP Host
- SMTP Port
- SMTP Username
- SMTP Password
- Encryption
- Sender Name
- Sender Email
- Email Enable / Disable
- Test Email

SMTP credentials নিরাপদভাবে সংরক্ষণ করতে হবে।

Production-এ reliable SMTP বা transactional email provider ব্যবহার করতে হবে।

## 14.5 Email Queue and Delivery

Email পাঠানোর জন্য Laravel Queue ব্যবহার করতে হবে, যাতে user request-এর response slow না হয়।

Features:

- Queued Email Delivery
- Failed Email Logging
- Retry Mechanism
- Delivery Status Tracking যেখানে provider support করে
- Duplicate Email Prevention
- Notification Event Logging

## 14.6 User Email Preferences

প্রয়োজন অনুযায়ী user নিজের non-essential email notification preference নিয়ন্ত্রণ করতে পারবেন।

যেমন:

- Saved Search Alerts
- Property Updates
- Promotional Emails

তবে security-critical এবং account-related email যেমন password reset বা verification email user preference দিয়ে বন্ধ করা যাবে না।

Marketing email পাঠানো হলে applicable consent এবং unsubscribe requirements অনুসরণ করতে হবে।

---

# 15. Seller Profile and Verification

প্রতিটি Seller-এর public profile থাকবে।

Profile information:

- Name
- Profile Image
- Bio
- Contact Information
- Member Since
- Verification Status
- Active Listings
- Previous Listings

Verification statuses:

- Unverified
- Email Verified
- Phone Verified
- Admin Verified

Verification badge দেওয়া মানেই property ownership verified—এমন দাবি করা যাবে না, যদি প্রকৃত ownership verification করা না হয়ে থাকে।

---

# 16. Review and Rating Management

Review module-এর architecture প্রস্তুত রাখতে হবে। পর্যাপ্ত user interaction তৈরি হলে এটি চালু করা যাবে।

Features:

- Seller Rating
- Written Review
- Report Review
- Admin Moderation
- Review Status

শুধু eligible এবং recorded interaction থাকা user review দিতে পারবেন।

---

# 17. Dynamic CMS Management

CMS হবে অত্যন্ত dynamic, reusable এবং section-based।

CMS-এর মাধ্যমে public website-এর page, content, layout এবং section পরিচালনা করা যাবে।

## 17.1 CMS Pages

Admin custom page তৈরি করতে পারবেন।

Examples:

- Homepage
- About Us
- Contact Us
- FAQ
- Help
- Safety Guidelines
- Terms and Conditions
- Privacy Policy
- Custom Landing Pages
- Rental Guides

প্রতিটি page-এর থাকবে:

- Page Title
- Slug
- Language
- Status
- SEO Title
- SEO Description
- OG Image
- Canonical URL
- Published Date
- Updated Date

## 17.2 Section-Based CMS

প্রতিটি page একাধিক section দিয়ে তৈরি হবে।

Possible section types:

- Hero Section
- Search Section
- Featured Properties
- Latest Properties
- Popular Locations
- Property Categories
- How It Works
- Why Choose Us
- Statistics
- Testimonials
- FAQ
- CTA Section
- Blog / Guide Section
- Contact Section
- Advertisement Section
- Custom Content Section

Admin প্রয়োজন অনুযায়ী নতুন section type যোগ করতে পারবেন।

## 17.3 Reusable Sections

একটি section একাধিক page-এ ব্যবহার করা যাবে।

Features:

- Create Section
- Edit Section
- Duplicate Section
- Reuse Section
- Attach to Multiple Pages
- Detach from Page
- Archive Section
- Delete Section
- Preview Section

একটি shared section-এর মূল content update করলে যেসব page-এ সেটি ব্যবহার করা হয়েছে, সেসব page-এ পরিবর্তন প্রতিফলিত হবে।

প্রয়োজনে page-specific configuration এবং content override-এর ব্যবস্থা থাকবে।

## 17.4 Dynamic Section Ordering

Admin drag-and-drop interface দিয়ে section order পরিবর্তন করতে পারবেন।

Features:

- Drag and Drop
- Move Up / Down
- Enable / Disable
- Hide Section
- Change Position
- Configure Visibility
- Desktop / Mobile Visibility

একটি page-এর section ordering অন্য page-এর ordering-কে প্রভাবিত করবে না।

## 17.5 Dynamic Section Configuration

প্রতিটি section-এর configurable settings থাকবে।

Example: Hero Section

- Heading
- Subheading
- Background Image
- CTA Text
- CTA URL
- Alignment
- Background Color
- Text Color

Example: Featured Property Section

- Section Title
- Subtitle
- Property Selection Mode
- Number of Properties
- Category Filter
- Location Filter
- Sorting
- Grid Layout
- Show / Hide Price
- Show / Hide Location

## 17.6 Custom Page Builder

Admin custom page তৈরি করে section যোগ করতে পারবেন।

একটি page-এর section configuration স্বাধীনভাবে পরিচালনা করা যাবে।

নতুন section type যোগ করতে database schema বারবার পরিবর্তন করতে হবে না।

## 17.7 CMS Preview and Publishing

- Draft Preview
- Publish
- Unpublish
- Schedule Publishing
- Section Visibility
- Preview Before Publish

## 17.8 CMS Architecture

Proposed tables:

- `cms_pages`
- `cms_page_translations`
- `cms_sections`
- `cms_section_translations`
- `cms_page_sections`
- `cms_menus`
- `cms_menu_items`
- `cms_media`

Section content JSON-based configuration অথবা structured content model-এ রাখা যেতে পারে।

SEO-critical content server-renderable হতে হবে।

---

# 18. Multilingual System

Application Bangla এবং English support করবে।

**Default Language: Bangla**

## 18.1 Language Features

- Bangla Default
- English Secondary
- Language Switcher
- Translated Navigation
- Translated CMS Pages
- Translated Section Content
- Translated Category Names
- Translated Static Labels
- Translated Validation Messages
- Translated Notifications
- Translated Email Templates

## 18.2 Language URL Structure

Bangla default language root URL ব্যবহার করবে।

Bangla:

- `/`
- `/properties`
- `/property/uttara-flat-rent`

English:

- `/en`
- `/en/properties`
- `/en/property/uttara-flat-rent`

## 18.3 Translation Management

Admin panel থেকে Bangla এবং English content পরিচালনা করা যাবে।

প্রতিটি translation-এর জন্য থাকতে পারে:

- Title
- Description
- Slug
- SEO Title
- SEO Description
- Content

Translation missing থাকলে নির্ধারিত fallback behavior ব্যবহার করতে হবে। ভুল ভাষার content index করানো যাবে না।

---

# 19. Public Website and Route Structure

Public website, user dashboard এবং Admin Panel-এর route আলাদা থাকবে।

## 19.1 Public Routes

- `/`
- `/properties`
- `/properties/{slug}`
- `/category/{slug}`
- `/location/{slug}`
- `/search`
- `/map-search`
- `/seller/{slug}`
- `/about`
- `/contact`
- `/help`
- `/faq`
- `/how-it-works`
- `/safety`
- `/terms`
- `/privacy`
- `/pages/{slug}`

## 19.2 User Routes

- `/login`
- `/register`
- `/forgot-password`
- `/dashboard`
- `/my-properties`
- `/my-properties/create`
- `/my-properties/{id}/edit`
- `/my-inquiries`
- `/my-favorites`
- `/saved-searches`
- `/visit-requests`
- `/notifications`
- `/profile`
- `/settings`
- `/support-tickets`

## 19.3 Admin Routes

সব Admin route `/admin` prefix-এর অধীনে থাকবে।

- `/admin/login`
- `/admin/dashboard`
- `/admin/users`
- `/admin/sellers`
- `/admin/buyers`
- `/admin/roles`
- `/admin/permissions`
- `/admin/properties`
- `/admin/property-categories`
- `/admin/locations`
- `/admin/places`
- `/admin/property-reports`
- `/admin/inquiries`
- `/admin/visit-requests`
- `/admin/support-tickets`
- `/admin/cms/pages`
- `/admin/cms/sections`
- `/admin/cms/menus`
- `/admin/cms/translations`
- `/admin/email-templates`
- `/admin/email-settings`
- `/admin/notifications`
- `/admin/seo`
- `/admin/advertisements`
- `/admin/analytics`
- `/admin/settings`

Admin এবং user route-এর authentication, authorization, middleware এবং layout আলাদা থাকবে।

Admin panel শুধু authorized Admin role access করতে পারবে।

---

# 20. UI/UX and Design Requirements

## 20.1 Design Reference

Project owner Public Website এবং Admin Panel-এর reference design images সরবরাহ করবেন।

Design implementation-এর আগে:

1. Reference images analyse করতে হবে।
2. Layout, spacing, typography, colors এবং component patterns identify করতে হবে।
3. Existing successful property rental marketplaces research করতে হবে।
4. Usability এবং accessibility বিবেচনা করতে হবে।
5. Reference এবং research-এর ভিত্তিতে improved design তৈরি করতে হবে।
6. Public website এবং Admin Panel-এর জন্য consistent design system তৈরি করতে হবে।

Design যেন generic AI-generated template-এর মতো না হয়।

Design হবে professional, clean, modern, trustworthy এবং property marketplace-এর উপযোগী।

## 20.2 Public Website Design

- Professional Homepage
- Prominent Property Search
- Location-Based Search
- Category Navigation
- Featured Properties
- Latest Properties
- Popular Locations
- Professional Property Cards
- Image and Video Gallery
- Clear Contact Actions
- Trust and Safety Information
- Responsive Footer

## 20.3 Admin Panel Design

- Professional Dashboard
- Clean Sidebar Navigation
- Data Tables
- Search and Filters
- Approval Interface
- Media Management
- CMS Section Builder
- Drag-and-Drop Section Ordering
- Email Template Management
- SEO Management
- Analytics
- User-Friendly Forms
- Responsive Admin Dashboard

## 20.4 Mobile-First Design

সর্বাধিক user mobile device ব্যবহার করতে পারেন। তাই mobile-first design বাধ্যতামূলক।

Requirements:

- Responsive Navigation
- Mobile-Friendly Property Cards
- Touch-Friendly Buttons
- Responsive Image Gallery
- Mobile Video Player
- Mobile-Friendly Map
- Easy Location Selection
- Optimized Forms
- Readable Typography
- Responsive Tables
- Responsive Admin Dashboard
- Optimized Images and Media
- Fast Mobile Page Loading

সব গুরুত্বপূর্ণ feature mobile, tablet এবং desktop-এ ব্যবহারযোগ্য হতে হবে।

---

# 21. SEO and Google Search Optimization

SEO project-এর গুরুত্বপূর্ণ অংশ। Google Search-এ top ranking নিশ্চিত করা সম্ভব নয়, তবে Google Search-এর best practices অনুসরণ করে organic visibility বাড়াতে হবে।

SEO architecture development-এর শুরু থেকেই অনুসরণ করতে হবে। Final SEO audit এবং verification project-এর শেষ phase-এ সম্পন্ন হবে।

## 21.1 Technical SEO

- SEO-Friendly URLs
- Server-Side Rendering for Public Pages
- Unique Page Titles
- Meta Descriptions
- Canonical URLs
- Open Graph Metadata
- Twitter Card Metadata
- XML Sitemap
- Robots.txt
- Breadcrumbs
- Internal Linking
- Proper Heading Hierarchy
- Image Alt Text
- HTTPS
- Mobile-Friendly Pages
- Fast Loading

Laravel + React + Inertia.js ব্যবহার করেও public page-এর server-rendered HTML এবং SEO metadata নিশ্চিত করতে হবে। প্রয়োজন অনুযায়ী Inertia SSR ব্যবহার করতে হবে।

## 21.2 Structured Data

প্রয়োজন অনুযায়ী Schema.org structured data ব্যবহার করতে হবে।

Examples:

- Organization
- WebSite
- BreadcrumbList
- Article
- RealEstateListing, যেখানে উপযুক্ত এবং supported
- অন্যান্য applicable schema types

Structured data অবশ্যই page-এর visible content-এর সঙ্গে মিলতে হবে।

## 21.3 XML Sitemap

Automatically generated sitemap-এ থাকবে:

- Homepage
- Approved Public Property Pages
- Public Categories
- Public Locations
- Published CMS Pages
- Published Guides / Articles

Draft, rejected, private এবং unavailable pages প্রয়োজন অনুযায়ী বাদ থাকবে।

Multilingual page-এর জন্য hreflang এবং alternate URL relationship সঠিকভাবে implement করতে হবে।

## 21.4 Property SEO

প্রতিটি property-এর জন্য:

- SEO Title
- Meta Description
- SEO-Friendly Slug
- Canonical URL
- Open Graph Image
- Structured Data
- Image Alt Text

Example:

`/property/2-bedroom-family-flat-uttara-dhaka`

## 21.5 Location-Based SEO

Initial location landing pages:

- Dhaka
- Khulna
- Chattogram

পরবর্তীতে প্রয়োজন অনুযায়ী district এবং area-based pages যুক্ত করা যাবে।

Examples:

- Flat for Rent in Dhaka
- Family House for Rent in Khulna
- Apartment for Rent in Chattogram

Empty, duplicate এবং thin-content filter pages index করানো যাবে না। Indexable page-এ useful এবং relevant content থাকতে হবে।

## 21.6 Google Search Optimization

- Google Search Console
- Sitemap Submission
- Indexing Monitoring
- Core Web Vitals Optimization
- Search Performance Monitoring
- Broken Link Monitoring
- Duplicate Content Prevention
- 404 and Redirect Management
- Proper Canonicalization
- Crawl-Friendly Architecture

## 21.7 Content SEO

CMS দিয়ে useful original content publish করা যাবে।

Possible content:

- বাসা ভাড়া নেওয়ার নিয়ম
- বাসা ভাড়া দেওয়ার নিয়ম
- ঢাকা শহরের বিভিন্ন এলাকায় বাসা ভাড়া
- Family বাসা খোঁজার গাইড
- Bachelor বাসা খোঁজার গাইড
- বাড়িওয়ালা ও ভাড়াটিয়ার নিরাপত্তা নির্দেশনা
- খুলনা ও চট্টগ্রামের rental guide

## 21.8 Image and Video SEO

- Descriptive File Names
- Image Alt Text
- Responsive Image Sizes
- WebP / AVIF where supported
- Lazy Loading
- Video Poster Images
- Video Metadata
- Video Sitemap where applicable

---

# 22. Google AdSense and Revenue Model

## 22.1 Revenue Strategy

VaratiyaBD-এর primary revenue source হবে Google AdSense।

MVP-তে সব core service free থাকবে।

কোনো Registration Fee, Listing Fee, Membership Fee বা Commission থাকবে না।

Business Strategy:

**Free Services → More Users → More Property Listings → More Organic Traffic → More Ad Impressions → AdSense Revenue**

## 22.2 AdSense Integration

- AdSense Verification
- AdSense Script Integration
- Responsive Advertisement Units
- Ad Placement Management
- Advertisement Performance Monitoring
- Policy Compliance

Google AdSense approval ছাড়া বিজ্ঞাপন থেকে আয় শুরু হবে না।

## 22.3 Advertisement Placement

Possible locations:

### Homepage

- Hero Section-এর পরে
- Property Categories-এর পরে
- Recent Listings-এর মাঝে
- Footer-এর আগে

### Property Listing

- Listing-এর মাঝে
- Desktop Sidebar
- Pagination-এর আগে বা পরে

### Property Details

- Description-এর পরে
- Similar Properties-এর আগে বা পরে
- Desktop Sidebar

### Informational Content

- Article-এর মাঝে
- Article-এর শেষে
- Related Content-এর পাশে

Login, Registration এবং Admin Dashboard-এ বিজ্ঞাপন দেখানোর প্রয়োজন নেই।

## 22.4 Advertisement Management

Admin পারবেন:

- AdSense Settings পরিচালনা করতে।
- Advertisement Enable / Disable করতে।
- Placement Configuration করতে।
- Page-wise Ad Configuration করতে।
- Desktop এবং Mobile Placement নিয়ন্ত্রণ করতে।

## 22.5 Revenue Tracking

প্রাথমিকভাবে Google AdSense Dashboard থেকে আয় পর্যবেক্ষণ করা হবে।

সম্ভব হলে approved AdSense Reporting API ব্যবহার করে:

- Estimated Earnings
- Page Views
- Ad Impressions
- Clicks
- Page RPM
- Impression RPM
- CTR

দেখানো যাবে।

## 22.6 AdSense Compliance

- নিজের বিজ্ঞাপনে Click করা যাবে না।
- Fake Traffic ব্যবহার করা যাবে না।
- Click Incentive দেওয়া যাবে না।
- Misleading Ad Placement করা যাবে না।
- Invalid Traffic প্রতিরোধ করতে হবে।
- Google AdSense Policy অনুসরণ করতে হবে।
- প্রয়োজন অনুযায়ী Privacy এবং Consent Requirements পূরণ করতে হবে।

AdSense approval এবং revenue নিশ্চিত নয়। Google-এর eligibility, content quality, traffic quality এবং policy compliance-এর ওপর নির্ভর করবে।

---

# 23. Admin Dashboard and Management

## 23.1 Dashboard Statistics

- Total Users
- Pending Users
- Approved Users
- Total Sellers
- Total Buyers
- Total Properties
- Pending Properties
- Active Properties
- Rented Properties
- Expired Properties
- Total Inquiries
- Open Support Tickets
- Reported Properties
- Website Traffic
- AdSense Revenue, যদি reporting integration থাকে

## 23.2 User Management

Admin পারবেন:

- View User
- Search User
- Filter User
- Approve
- Reject
- Suspend
- Block
- Reactivate
- Edit Information
- View Activity History

## 23.3 Property Management

- View All Properties
- Approve
- Reject
- Request Changes
- Edit
- Deactivate
- Archive
- Review Reports
- View Seller Information

## 23.4 Category and Location Management

Admin পারবেন:

- Main Category Management
- Subcategory Management
- Category Fields Management
- Division Management
- District Management
- City Management
- Thana / Upazila Management
- Area Management
- Place Management
- Display Order Management

## 23.5 CMS and Email Management

Admin পারবেন:

- Page Management
- Section Management
- Reusable Section Management
- Section Ordering
- Translation Management
- Menu Management
- Email Template Management
- Email Configuration
- Test Email Sending

## 23.6 Analytics

- User Registration Trends
- Property Listing Trends
- Popular Categories
- Popular Locations
- Property Views
- Search Trends
- Seller Activity
- Buyer Activity
- Support Ticket Trends
- Website Traffic
- Advertisement Performance

---

# 24. Database Architecture

প্রস্তাবিত প্রধান database tables:

## 24.1 Authentication and Users

- users
- roles
- permissions
- role_user
- permission_role
- user_profiles
- user_verifications

## 24.2 Location

- divisions
- districts
- cities
- upazilas
- areas
- locations
- places
- place_categories
- place_sources

## 24.3 Property

- property_categories
- property_subcategories
- property_attribute_definitions
- properties
- property_images
- property_videos
- property_attributes
- property_status_histories

## 24.4 Buyer and Seller Activities

- favourites
- saved_searches
- inquiries
- visit_requests
- property_views
- property_reports
- reviews
- review_reports

## 24.5 Support

- support_tickets
- support_ticket_messages
- support_ticket_attachments

## 24.6 Notifications and Email

- notifications
- notification_preferences
- email_templates
- email_logs

Laravel-এর queue এবং failed jobs ব্যবস্থাও সঠিকভাবে configure করতে হবে।

## 24.7 CMS

- cms_pages
- cms_page_translations
- cms_sections
- cms_section_translations
- cms_page_sections
- cms_menus
- cms_menu_items
- cms_media

## 24.8 SEO and Settings

- seo_metadata
- system_settings
- advertisement_settings

## 24.9 Administration

- activity_logs

Future Rental Management tables:

- rental_contracts
- tenants
- landlords
- rental_bookings
- rent_payments
- security_deposits
- maintenance_requests

Future tables বর্তমান MVP-তে implement করা বাধ্যতামূলক নয়।

---

# 25. Database Seeder Requirements

Project setup-এর সময় প্রয়োজনীয় basic data Seeder দিয়ে database-এ insert করতে হবে।

Manual database entry-এর ওপর নির্ভর করা যাবে না।

## 25.1 Required Seeders

### Role and Permission Seeder

- Admin
- Seller
- Buyer
- Required permissions

### Location Seeder

প্রাথমিকভাবে:

- Dhaka
- Khulna
- Chattogram

এবং available verified administrative location data।

### Property Category Seeder

- Residential
- Commercial
- Office
- Industrial

সংশ্লিষ্ট subcategories-সহ।

### Property Attribute Seeder

Category-specific property fields:

- Bedroom
- Bathroom
- Balcony
- Floor
- Furnished
- Parking
- Lift
- Shop Size
- Warehouse Size
- অন্যান্য প্রয়োজনীয় attributes

### System Settings Seeder

- Site Name
- Default Language: Bangla
- Supported Languages: Bangla and English
- Default Currency: BDT
- Default Radius: 10 KM
- Initial Property Settings
- Initial Upload Settings

### CMS Seeder

প্রাথমিক public pages:

- Home
- About
- Contact
- FAQ
- Terms
- Privacy
- Safety

প্রয়োজনীয় default sections এবং navigation menu।

### Email Template Seeder

প্রাথমিক transactional email templates:

- Welcome
- Email Verification
- Account Approved
- Account Rejected
- Password Reset
- Property Approved
- Property Rejected
- New Inquiry
- Visit Request
- Support Ticket Update

### Admin Account Seeder

Development environment-এর জন্য initial Admin account তৈরির ব্যবস্থা থাকতে হবে।

Production-এ secure credentials ব্যবহার করতে হবে। কোনো default weak password রাখা যাবে না।

## 25.2 Seeder Requirements

- Seeders idempotent হতে হবে।
- পুনরায় seeder চালালে duplicate data তৈরি হওয়া যাবে না।
- `updateOrCreate` অথবা উপযুক্ত unique-key strategy ব্যবহার করতে হবে।
- Production-এ destructive seeding করা যাবে না।
- Sensitive credentials source code-এ hardcode করা যাবে না।

---

# 26. Technical Architecture

## 26.1 Technology Stack

| Layer | Technology |
|---|---|
| Backend | Laravel |
| Backend Language | PHP |
| Frontend | React.js |
| Frontend Integration | Inertia.js |
| Styling | Tailwind CSS |
| Database | MySQL |
| Authentication | Laravel Authentication / Sanctum where API access is required |
| Authorization | Laravel Policies, Gates and Role Permissions |
| Maps | OpenStreetMap |
| Map Library | Leaflet.js |
| Location | Browser Geolocation API |
| Distance Search | Haversine / MySQL Spatial |
| Media Storage | Laravel Storage |
| Image Processing | Image Optimization Library |
| Video Processing | Queue-Based Processing |
| Email | Laravel Mail + SMTP / Transactional Provider |
| Queue | Laravel Queue |
| Scheduler | Laravel Scheduler |
| API Documentation | Swagger / OpenAPI where APIs are exposed |
| Version Control | Git / GitHub |
| Monetization | Google AdSense |
| Analytics | Google Analytics 4 (Optional) |
| SEO Monitoring | Google Search Console |

## 26.2 Application Architecture

Laravel হবে মূল backend এবং application routing layer।

React.js + Inertia.js ব্যবহার করে public frontend, user dashboard এবং admin panel তৈরি করা হবে।

Public website, user dashboard এবং Admin Panel-এর layout ও route পৃথক থাকবে।

## 26.3 Backend Modules

1. Authentication
2. User Management
3. Role and Permission
4. Property Management
5. Category Management
6. Location Management
7. Place Management
8. Map Search
9. Inquiry Management
10. Favourite Management
11. Visit Request
12. Support Management
13. Notification
14. Email Management
15. CMS
16. Translation
17. SEO
18. Advertisement
19. Analytics
20. Activity Logs

## 26.4 API Architecture

প্রয়োজনীয় external বা mobile integration-এর জন্য versioned API রাখা যাবে।

Example:

- `/api/v1/auth/login`
- `/api/v1/auth/register`
- `/api/v1/properties`
- `/api/v1/properties/nearby`
- `/api/v1/properties/{id}`
- `/api/v1/categories`
- `/api/v1/locations`
- `/api/v1/favourites`
- `/api/v1/inquiries`
- `/api/v1/support-tickets`
- `/api/v1/notifications`

Protected API-তে authentication, authorization এবং resource ownership validation বাধ্যতামূলক।

---

# 27. Non-Functional Requirements

## 27.1 Performance

- Fast Page Loading
- Optimized Database Queries
- Database Indexing
- Pagination
- Image Compression
- Video Optimization
- Lazy Loading
- Caching
- Queue Processing
- Efficient Map Queries
- Responsive Media Delivery

## 27.2 Security

- Password Hashing
- Role-Based Access Control
- Authorization Policies
- Resource Ownership Validation
- CSRF Protection
- XSS Protection
- SQL Injection Prevention
- File Upload Validation
- API Rate Limiting
- Secure Session Management
- Activity Logging
- Secure Email Credentials

## 27.3 Privacy

- GPS permission ছাড়া location access করা যাবে না।
- প্রয়োজন না হলে precise GPS location সংরক্ষণ করা যাবে না।
- Private user information public করা যাবে না।
- Support attachments সুরক্ষিত রাখতে হবে।
- Sensitive verification information public করা যাবে না।

## 27.4 Scalability

Architecture এমন হতে হবে যাতে ভবিষ্যতে:

- নতুন শহর যুক্ত করা যায়।
- নতুন category যুক্ত করা যায়।
- User এবং property সংখ্যা বাড়লেও search কার্যকর থাকে।
- Media storage বাড়ানো যায়।
- Rental Management Module যুক্ত করা যায়।
- Mobile application তৈরি করা যায়।

## 27.5 Responsive Design

Application Desktop, Laptop, Tablet এবং Mobile—সব ডিভাইসে ব্যবহারযোগ্য হতে হবে।

Mobile-first design অনুসরণ করতে হবে।

---

# 28. Business Rules

1. Public visitors approved properties দেখতে পারবেন।
2. Protected services-এর জন্য approved account প্রয়োজন হবে।
3. একজন user একই account-এ Seller এবং Buyer উভয় role রাখতে পারবেন।
4. শুধু authorized Seller property listing করতে পারবেন।
5. নতুন property listing Admin approval-এর মাধ্যমে public হবে।
6. শুধু approved এবং available property public search-এ থাকবে।
7. Seller শুধু নিজের property পরিচালনা করতে পারবেন।
8. Rented property active search থেকে সরাতে হবে।
9. Expired property available হিসেবে দেখানো যাবে না।
10. Radius search-এর জন্য valid coordinates প্রয়োজন।
11. Property price BDT-তে সংরক্ষণ করতে হবে।
12. Seller-এর contact privacy settings অনুসরণ করতে হবে।
13. User সন্দেহজনক property report করতে পারবেন।
14. Admin user suspend এবং listing remove করতে পারবেন।
15. গুরুত্বপূর্ণ admin activities log করতে হবে।
16. MVP-তে কোনো payment বা commission থাকবে না।
17. MVP-তে seller listing এবং buyer search free থাকবে।
18. Google AdSense হবে primary revenue model।
19. AdSense policy এবং invalid traffic prevention অনুসরণ করতে হবে।
20. CMS content Bangla এবং English-এ পরিচালনা করা যাবে।
21. Bangla default language হবে।
22. CMS section একাধিক page-এ reusable হবে।
23. প্রতিটি page-এর section ordering independently configurable হবে।
24. Image এবং video upload validation বাধ্যতামূলক।
25. Transactional email notification system কার্যকর থাকতে হবে।
26. Email delivery-এর জন্য queue এবং failure handling থাকতে হবে।
27. External place data ব্যবহারের ক্ষেত্রে licensing requirements অনুসরণ করতে হবে।

---

# 29. User Workflows

## 29.1 Seller Workflow

1. Website Visit।
2. Registration।
3. Account Approval-এর অপেক্ষা।
4. Admin Account Approve।
5. Seller Login।
6. Property Listing তৈরি।
7. Property Information প্রদান।
8. Images এবং Short Videos Upload।
9. Location Select।
10. Listing Submit।
11. Admin Property Review।
12. Property Approve।
13. Property Public Website-এ প্রকাশ।
14. Seller Approval Email পাবে।
15. Buyer Property দেখতে পারবে।
16. Seller Inquiry এবং Visit Request পাবে।
17. Seller প্রয়োজন অনুযায়ী property rented হিসেবে mark করবে।

## 29.2 Buyer Workflow

1. Website Visit।
2. Registration।
3. Admin Approval-এর অপেক্ষা।
4. Admin Account Approve।
5. Buyer Login।
6. GPS অথবা Manual Location Select।
7. Radius Select।
8. Property Filter।
9. Property Search।
10. Map এবং Listing Results দেখা।
11. Property Details দেখা।
12. Favourite Save করা।
13. Seller Contact।
14. প্রয়োজন হলে Visit Request।
15. Visit Request-এর status email এবং in-app notification-এর মাধ্যমে পাওয়া।

## 29.3 Admin Workflow

1. Admin Login।
2. Pending Registration Review।
3. User Approve / Reject।
4. Pending Property Review।
5. Property Approve / Reject।
6. Category Management।
7. Location and Place Management।
8. Support Ticket Review।
9. Property Report Investigation।
10. CMS Management।
11. Email Template and Settings Management।
12. SEO Management।
13. Advertisement Settings Management।
14. Analytics Review।

---

# 30. Development Roadmap

## Phase 1A — Project Foundation

- Laravel Project Setup
- React + Inertia Setup
- Database Design
- Authentication
- User Management
- Role and Permission
- Separate Admin and User Routes
- Registration Approval
- Basic Seeders

## Phase 1B — Core Marketplace

- Category Management
- Location Management
- Property CRUD
- Property Image Gallery
- Property Short Video Gallery
- Property Approval
- Property Availability
- Seller Dashboard
- Buyer Dashboard

## Phase 1C — Location-Based Search

- OpenStreetMap Integration
- Leaflet Integration
- GPS Location
- Manual Location Search
- Radius-Based Search
- Map Markers
- Marker Clustering
- Map/List Synchronization
- Missing Place Management
- Advanced Search Filters

## Phase 1D — User Interaction

- Property Details
- Seller Contact
- Inquiry Management
- Favourite Properties
- Saved Searches
- Visit Requests
- In-App Notifications
- Email Notifications

## Phase 1E — Support and Administration

- Support Ticket System
- Property Reporting
- Seller Verification
- Admin Dashboard
- Activity Logs
- Email Template Management
- Email Settings

## Phase 1F — CMS and Multilingual

- Dynamic CMS
- Reusable Sections
- Section Ordering
- Custom Page Builder
- CMS Preview and Publishing
- Bangla Language
- English Language
- Translation Management
- Menu Management

## Phase 1G — UI/UX Refinement

- Analyse Provided Design References
- Research Existing Property Rental Platforms
- Finalize Design System
- Public Website Design
- Admin Panel Design
- Mobile-First Refinement
- Accessibility Review

## Phase 1H — SEO and Performance (Final Implementation Phase)

- SEO Metadata Audit
- Canonical URLs
- XML Sitemap
- Robots.txt
- Structured Data
- Multilingual SEO
- Location SEO
- Property SEO
- Google Search Console
- Core Web Vitals
- Image and Video SEO
- Performance Optimization
- Technical SEO Audit

SEO-friendly architecture অবশ্যই আগের phase থেকেই implement করতে হবে। এই phase-এ final optimization, validation এবং audit সম্পন্ন হবে।

## Phase 1I — AdSense and Launch

- AdSense Integration
- Advertisement Placement Configuration
- Privacy and Terms Review
- Production Testing
- Security Testing
- Mobile Testing
- Browser Compatibility
- AdSense Policy Review
- Final Deployment
- Google Indexing Monitoring

---

# 31. Acceptance Criteria

## 31.1 Authentication

- Registration কার্যকর হবে।
- Login এবং Logout কার্যকর হবে।
- Admin Approval বাধ্যতামূলক হবে।
- Unauthorized access প্রতিরোধ হবে।
- Seller এবং Buyer permissions সঠিকভাবে কাজ করবে।

## 31.2 Property Management

- Seller property create করতে পারবেন।
- Multiple images upload করা যাবে।
- Short videos upload এবং display করা যাবে।
- Admin property approve/reject করতে পারবেন।
- Seller নিজের listing edit করতে পারবেন।
- Rented property active search থেকে সরবে।

## 31.3 Location Search

- GPS location কাজ করবে।
- Manual location কাজ করবে।
- Radius search সঠিক ফলাফল দেবে।
- Geographic coordinates ব্যবহার করে distance হিসাব হবে।
- Map marker এবং listing result synchronized থাকবে।
- Missing place application database-এ যুক্ত করা যাবে।

## 31.4 Buyer Features

- Search এবং filters কাজ করবে।
- Property details দেখা যাবে।
- Seller contact কাজ করবে।
- Favourite কাজ করবে।
- Visit request কাজ করবে।
- Property report করা যাবে।

## 31.5 CMS

- Admin custom page তৈরি করতে পারবেন।
- Page-এ একাধিক section যুক্ত করা যাবে।
- Reusable section একাধিক page-এ ব্যবহার করা যাবে।
- Drag-and-drop করে section order পরিবর্তন করা যাবে।
- Section enable/disable করা যাবে।
- Bangla এবং English content পরিচালনা করা যাবে।
- Preview এবং publishing কাজ করবে।

## 31.6 Email and Notifications

- In-app notification কাজ করবে।
- Registration এবং account status email পাঠানো হবে।
- Property approval/rejection email পাঠানো হবে।
- Inquiry এবং visit request email পাঠানো হবে।
- Support ticket email পাঠানো হবে।
- Password reset email কাজ করবে।
- Bangla এবং English email template support থাকবে।
- Queue-based email delivery কাজ করবে।
- Failed email logging এবং retry ব্যবস্থা থাকবে।

## 31.7 SEO and Website

- Public pages responsive হবে।
- Property SEO-friendly URL থাকবে।
- Sitemap generate হবে।
- Meta information থাকবে।
- Structured data সঠিকভাবে render হবে।
- Multilingual SEO implement হবে।
- Public pages search engine indexing-এর উপযোগী হবে।

## 31.8 AdSense

- AdSense script integration সম্ভব হবে।
- Advertisement placement responsive হবে।
- Admin placement enable/disable করতে পারবেন।
- AdSense policy requirements অনুসরণ করা হবে।
- Website AdSense review-এর জন্য প্রস্তুত থাকবে।

## 31.9 Admin

- User Management কাজ করবে।
- Property Management কাজ করবে।
- Category Management কাজ করবে।
- Location এবং Place Management কাজ করবে।
- CMS Management কাজ করবে।
- Email Management কাজ করবে।
- Support Management কাজ করবে।
- Dashboard statistics প্রদর্শিত হবে।

---

# 32. Future Expansion — Complete Rental Management Platform

MVP সফল হওয়ার পর নিচের features যুক্ত করা হবে:

1. Online Property Booking
2. Rental Agreement Generation
3. Tenant Registration
4. Landlord Dashboard
5. Monthly Rent Collection
6. Payment Gateway
7. Rent Due Notification
8. Security Deposit Tracking
9. Rental History
10. Maintenance Management
11. Lease Renewal
12. Digital Payment Receipt
13. Rental Financial Reports

এগুলো আলাদা development phase-এ implement করা হবে।

---

# 33. Final Product Definition

VaratiyaBD হলো বাংলাদেশের জন্য তৈরি একটি Free, Location-Based Rental Listing Marketplace।

এখানে বাড়িওয়ালা এবং সম্পত্তির মালিকরা বিনামূল্যে ভাড়ার সম্পত্তি প্রকাশ করতে পারবেন। ভাড়াটিয়ারা GPS, Manual Location এবং Interactive Map ব্যবহার করে নিজেদের প্রয়োজন অনুযায়ী কাছাকাছি property খুঁজে পাবেন।

প্রাথমিকভাবে Dhaka, Khulna এবং Chattogram-কে লক্ষ্য করে platform চালু হবে।

Application-এ থাকবে:

- Laravel + React + Inertia.js
- Separate Admin and User Routes
- Property Image and Short Video Gallery
- OpenStreetMap and Location Search
- Dynamic Reusable CMS
- Bangla and English Multilingual System
- Email and In-App Notifications
- Mobile-First Responsive Design
- SEO and XML Sitemap
- Google AdSense Integration
- Admin Approval and Moderation

প্রথম পর্যায়ে সম্পূর্ণ Free Listing Marketplace তৈরি করা হবে।

প্রধান revenue source হবে Google AdSense। তাই SEO, Organic Traffic, Useful Content, Website Performance এবং Advertisement Policy Compliance-কে গুরুত্ব দিতে হবে।

ভবিষ্যতে এই platform-কে একটি Complete Rental Management Platform-এ উন্নীত করা হবে।

## Primary Business Model

**Free Registration + Free Property Listing + Free Property Search + Direct Seller Contact + Email Notifications + Google AdSense Revenue**

## Primary Development Goal

একটি professional, secure, fast, mobile-first, SEO-friendly এবং scalable Rental Listing Marketplace তৈরি করা।

## Current Development Scope

**Free MVP — Rental Listing Marketplace Only.**

## Future Development Scope

**Complete Rental Management Platform.**

---


---

# 34. Admin Panel Settings Management

## 34.1 Purpose and Scope

VaratiyaBD Admin Panel-এ একটি centralized **Settings Management** module থাকতে হবে। Admin এই module থেকে application-এর operational settings, communication settings, authentication rules, property controls, map options, media limits, SEO, advertisements এবং security configuration পরিচালনা করতে পারবেন।

এই module-এর উদ্দেশ্য হলো সাধারণ operational settings পরিবর্তনের জন্য প্রতিবার source code বা deployment configuration পরিবর্তনের প্রয়োজন কমানো। তবে application-এর secret key, database credential এবং infrastructure-level secret কখনোই সাধারণ Admin UI থেকে plaintext আকারে দেখানো বা পরিবর্তন করা যাবে না।

Settings page-এর access Role and Permission Management-এর মাধ্যমে নিয়ন্ত্রিত হবে। সব settings পরিবর্তনের audit trail সংরক্ষণ করতে হবে।

## 34.2 Settings Navigation and UI/UX Structure

Admin sidebar-এ **Settings** নামে একটি parent menu থাকবে। এর অধীনে নিম্নলিখিত পৃথক settings pages থাকবে:

1. General Settings
2. Mail Settings
3. Email Notification Settings
4. Authentication Settings
5. User Settings
6. Property Settings
7. Location and Map Settings
8. Media and Upload Settings
9. Notification Settings
10. SEO Settings
11. Advertisement Settings
12. Social Settings
13. Security Settings
14. Maintenance Settings
15. Backup and System Logs

প্রতিটি category আলাদা page বা clearly separated settings panel হিসেবে দেখাতে হবে। Page title, short description, form labels, helper text এবং validation message থাকতে হবে।

Common UI requirements:

- Settings sidebar/navigation active state দেখাবে।
- প্রতিটি page-এ relevant settings group থাকবে।
- Save Changes action থাকবে।
- প্রয়োজন অনুযায়ী Reset to Default action থাকবে।
- Save-এর আগে validation হবে।
- সফল save হলে success notification দেখাতে হবে।
- Error হলে field-level এবং general error দেখাতে হবে।
- Unsaved changes থাকলে page leave করার আগে confirmation দেখাতে হবে।
- Sensitive fields masked থাকবে।
- Responsive layout desktop, tablet এবং mobile-এ ব্যবহারযোগ্য হতে হবে।
- Save করার পর updated values পুনরায় load করে দেখাতে হবে।
- Reset action-এর আগে confirmation নিতে হবে।
- Permission না থাকলে page এবং update action উভয়ই block করতে হবে।

## 34.3 General Settings

General Settings থেকে website-এর basic identity এবং default behaviour পরিচালনা করা যাবে।

Fields:

- Website Name
- Website Tagline
- Website Logo
- Favicon
- Default Website Language
- Supported Languages
- Default Timezone
- Date Format
- Time Format
- Currency Code (MVP default: BDT)
- Currency Symbol
- Currency Position
- Default Country
- Contact Email
- Contact Phone
- Support Email
- Office Address
- Footer Copyright Text
- Default Pagination Size
- Website Default Status

Requirements:

- Logo এবং favicon upload validation-এর আওতায় থাকবে।
- Default language Bangla এবং secondary language English থাকবে।
- Currency default হবে BDT; financial data BDT-তে সংরক্ষণের existing business rule বজায় থাকবে।
- Public website-এর header, footer এবং relevant metadata-তে applicable values ব্যবহার হবে।
- Website Name বা identity পরিবর্তনের পর relevant cache clear করতে হবে।

## 34.4 Mail Settings

Mail Settings থেকে outgoing SMTP transport configure এবং test করা যাবে।

Fields:

- Mail Driver / Mailer
- SMTP Host
- SMTP Port
- SMTP Username
- SMTP Password
- SMTP Encryption (TLS / SSL / None, provider support অনুযায়ী)
- From Email Address
- From Name
- Reply-To Email
- Mail Timeout
- Enable / Disable Outgoing Mail

Actions:

- Test Email
- Verify SMTP Connection, যদি transport implementation support করে
- Save Mail Settings

Requirements:

- SMTP password কখনোই plaintext হিসেবে ফেরত দেওয়া যাবে না।
- Password field masked থাকবে এবং existing secret blank/placeholder state-এ দেখাতে হবে।
- Password update না করলে existing encrypted value অপরিবর্তিত থাকবে।
- Test Email পাঠানোর আগে valid recipient email চাইতে হবে।
- Test result success/failure এবং sanitized error message দেখাতে হবে।
- SMTP credentials application database-এ রাখলে encryption-at-rest বাধ্যতামূলক।
- Production secret management policy অনুযায়ী `.env` বা secure secret store-এ থাকা infrastructure secrets Admin UI-তে প্রকাশ করা যাবে না।
- Invalid mail configuration save হলে আগের working configuration অক্ষত রাখতে হবে।

## 34.5 Email Notification Settings

এই section existing Email Notification এবং Email Template Management-এর সঙ্গে কাজ করবে।

Settings:

- Enable / Disable Transactional Emails
- Enable / Disable Individual Email Events
- Queue-based Email Sending
- Retry Count
- Retry Delay
- Failed Email Handling
- Email Log Retention
- Default Email Language
- Email Footer / Branding

Email event configuration-এর উদাহরণ:

- Registration Confirmation
- Email Verification
- Account Approved / Rejected
- Password Reset
- Property Submitted
- Property Approved / Rejected
- Property Expiry Reminder
- New Inquiry
- Property Visit Request Update
- Support Ticket Created / Replied
- Saved Search Alert, user preference enabled থাকলে

Admin email templates-এ subject, body, language, status এবং supported dynamic variables পরিচালনা করতে পারবেন। Template rendering-এর সময় untrusted user input safe escaping করতে হবে। Unknown dynamic variable থাকলে template validation error দেখাতে হবে।

Email logs-এ recipient, event, template, status, attempt count, timestamp এবং sanitized failure reason থাকবে। Password, SMTP credential বা sensitive token log করা যাবে না।

## 34.6 Authentication Settings

Authentication behaviour configure করার জন্য নিচের settings থাকবে:

- User Registration Enabled / Disabled
- Email Verification Required
- Admin Approval Required
- Allowed Login Identifier (Email / Phone / Supported Combination)
- Password Minimum Length
- Password Complexity Rules
- Password Reset Token Expiry
- Maximum Failed Login Attempts
- Login Lockout Duration
- Session Lifetime
- Remember Me Availability
- Concurrent Session Policy, যদি implement করা হয়

Requirements:

- Existing registration এবং account approval workflow অক্ষুণ্ণ রাখতে হবে।
- Authentication security setting পরিবর্তনে validation এবং audit log বাধ্যতামূলক।
- Password policy পরিবর্তন existing password plaintext-এ convert বা expose করবে না।
- Registration disable করলে নতুন registration বন্ধ হবে; existing user login policy আলাদাভাবে নির্ধারিত থাকবে।

## 34.7 User Settings

User-related platform defaults পরিচালনা করা যাবে:

- Default New Account Status
- Default User Role
- User Profile Image Required / Optional
- Phone Number Required / Optional
- Email Verification Requirement
- Profile Editing Availability
- User Deactivation Policy
- User Data Visibility Defaults
- Seller Contact Visibility Defaults

Default account status এবং Admin approval workflow-এর মধ্যে conflict হলে SRS-এর account approval business rule প্রাধান্য পাবে। Admin permission ছাড়া কোনো user-এর role বা approval status পরিবর্তন করা যাবে না।

## 34.8 Property Settings

Property listing rules এবং upload-related business limits configure করা যাবে।

Settings:

- Property Listing Enabled / Disabled
- New Listing Requires Admin Approval
- Edited Listing Requires Re-approval
- Listing Expiry Duration
- Renewal Availability
- Maximum Images per Property
- Maximum Videos per Property
- Maximum Image File Size
- Maximum Video File Size
- Allowed Image Formats
- Allowed Video Formats
- Maximum Video Duration
- Default Property Status
- Duplicate Listing Review Controls
- Property Contact Visibility Rules

Requirements:

- Approved এবং Available property-ই public search-এ দেখানো হবে—existing rule বজায় থাকবে।
- Admin approval bypass করার কোনো public/user-side mechanism থাকবে না।
- File count, size, format এবং duration backend-এ validate করতে হবে; শুধু frontend validation যথেষ্ট নয়।
- Expiry এবং renewal rules property status workflow-এর সঙ্গে সামঞ্জস্যপূর্ণ হতে হবে।

## 34.9 Location and Map Settings

Location-based search এবং map behaviour configure করা যাবে।

Settings:

- Map Provider (MVP default: OpenStreetMap-compatible provider)
- Map Tile URL / Provider Configuration, অনুমোদিত provider অনুযায়ী
- Default Map Latitude and Longitude
- Default Map Zoom
- Default Search Radius (10 KM)
- Available Radius Options (1, 3, 5, 10, 15, 20, 30 KM)
- GPS Search Enabled / Disabled
- Manual Location Search Enabled / Disabled
- Marker Clustering Enabled / Disabled
- Geocoding Provider Configuration, applicable হলে

Requirements:

- OpenStreetMap attribution এবং applicable licensing requirements বজায় রাখতে হবে।
- Public OSM tile infrastructure-কে unlimited production hosting হিসেবে ব্যবহার করা যাবে না।
- Provider credentials থাকলে secret হিসেবে সংরক্ষণ করতে হবে।
- Invalid coordinates বা radius configuration reject করতে হবে।
- Map provider change করলে fallback বা configuration validation থাকতে হবে।

## 34.10 Media and Upload Settings

Media handling settings:

- Image Compression Enabled / Disabled
- Image Quality
- Thumbnail Generation Enabled / Disabled
- Thumbnail Dimensions
- Responsive Image Generation
- Lazy Loading Enabled / Disabled
- Default Storage Disk
- Maximum Upload Size
- Allowed MIME Types
- Video Processing Queue
- Media Retention / Cleanup Rules

Requirements:

- Uploaded files-এর extension, MIME type এবং actual content validate করতে হবে।
- Executable বা prohibited file type reject করতে হবে।
- Upload directory-তে script execution বন্ধ রাখতে হবে।
- Public/private media access policy স্পষ্টভাবে নির্ধারণ করতে হবে।
- Storage disk পরিবর্তনের আগে existing media migration প্রয়োজন কি না তা Admin-কে জানাতে হবে।
- Media cleanup operation destructive হলে confirmation এবং audit log বাধ্যতামূলক।

## 34.11 Notification Settings

In-App এবং Email notification channel পরিচালনা করা যাবে।

Settings:

- In-App Notifications Enabled / Disabled
- Email Notifications Enabled / Disabled
- Per-event Channel Enable / Disable
- Default User Notification Preferences
- Notification Retention Period
- Unread Notification Badge Enabled / Disabled

Requirements:

- Existing notification event list বজায় রাখতে হবে।
- User-এর opted-in preference যেখানে প্রযোজ্য, তা সম্মান করতে হবে।
- Critical security এবং account emails-এর জন্য আলাদা mandatory policy নির্ধারণ করা যেতে পারে; user preference দিয়ে সেগুলো অকার্যকর করা যাবে না, যদি business policy তা বাধ্যতামূলক করে।
- Notification delivery failure log করতে হবে।

## 34.12 SEO Settings

SEO defaults এবং technical SEO options:

- Default Meta Title
- Default Meta Description
- Default Meta Keywords, optional
- Default Open Graph Image
- Default Social Sharing Title / Description
- Canonical URL Base
- Robots Indexing Default
- XML Sitemap Enabled / Disabled
- Sitemap Update Frequency
- Sitemap Included Content Types
- Search Engine Verification Codes

Requirements:

- Page-level SEO metadata existing SEO management-এর সঙ্গে অগ্রাধিকার অনুযায়ী কাজ করবে।
- Noindex বা canonical settings ভুলভাবে apply হয়ে পুরো site indexing ক্ষতিগ্রস্ত না করে—এজন্য validation এবং clear warning দিতে হবে।
- Verification code input sanitize করতে হবে এবং approved tag/script policy অনুসরণ করতে হবে।
- Sitemap generation cache এবং update strategy অনুসরণ করবে।

## 34.13 Advertisement Settings

Google AdSense এবং advertisement placement পরিচালনা করা যাবে।

Fields:

- Google AdSense Enabled / Disabled
- Publisher ID
- Global Ad Configuration
- Homepage Ad Placement
- Property Listing Ad Placement
- Property Details Ad Placement
- Informational Page Ad Placement
- Responsive Ad Slot Configuration
- Ad Visibility Rules

Requirements:

- AdSense policy compliance বজায় রাখতে হবে।
- Ads যেন navigation, primary actions বা content-এর সঙ্গে বিভ্রান্তিকরভাবে মিশে না যায়।
- Publisher ID এবং slot identifiers validate করতে হবে।
- Admin preview mode-এ placement preview করতে পারবেন, যদি implementation support করে।
- AdSense approval বা revenue নিশ্চিত বলে UI-তে দাবি করা যাবে না।

## 34.14 Social Settings

Social/contact links:

- Facebook URL
- Instagram URL
- YouTube URL
- LinkedIn URL
- WhatsApp Contact Number
- Other Supported Social Links

Requirements:

- URL format validate করতে হবে।
- Empty field হলে সংশ্লিষ্ট social icon public website-এ hide থাকবে।
- WhatsApp number normalized format-এ সংরক্ষণ করতে হবে।

## 34.15 Security Settings

Security-related application controls:

- CAPTCHA Enabled / Disabled
- CAPTCHA Provider and Site Configuration
- Rate Limit Rules
- Login Attempt Threshold
- Password Policy
- Allowed Upload MIME Types
- Admin Session Timeout
- Sensitive Action Re-authentication, applicable হলে
- Security Event Logging

Requirements:

- CAPTCHA secret key encrypted/secure secret storage-এ রাখতে হবে।
- Rate limiting backend-এ enforce করতে হবে।
- Security configuration change activity log-এ রাখতে হবে।
- Admin account এবং sensitive actions-এর জন্য least-privilege permission প্রয়োগ করতে হবে।
- Secrets, tokens এবং passwords response payload, browser logs বা application logs-এ expose করা যাবে না।

## 34.16 Maintenance Settings

Settings:

- Maintenance Mode Enabled / Disabled
- Maintenance Message
- Maintenance Page Branding
- Allowed Admin / IP Access, implementation এবং policy অনুযায়ী
- Maintenance Start / End Message, optional

Requirements:

- Maintenance mode চালু থাকলে public এবং user-facing routes-এ maintenance page দেখাতে হবে।
- Authorized Admin access বজায় থাকবে।
- Emergency access mechanism secure হতে হবে।
- Maintenance mode enable/disable action confirmation এবং audit log-এর আওতায় থাকবে।

## 34.17 Backup and System Logs

এই section থেকে system health এবং operational records দেখা বা পরিচালনা করা যাবে।

Features:

- Backup Schedule Configuration, supported infrastructure থাকলে
- Backup Status
- Last Successful Backup
- Backup Retention Policy
- Application Activity Logs
- Settings Change Logs
- Email Delivery Logs
- Failed Queue Jobs
- System Error Summary

Requirements:

- Backup file access শুধু authorized roles-এর জন্য থাকবে।
- Backup-এ database এবং uploaded media অন্তর্ভুক্ত কি না তা configuration-এ স্পষ্টভাবে দেখাতে হবে।
- Backup success status যাচাই ছাড়া success দেখানো যাবে না।
- Backup restore destructive operation; আলাদা authorization, confirmation এবং recovery procedure প্রয়োজন।
- Logs-এ credentials, passwords, reset tokens বা ব্যক্তিগত secret সংরক্ষণ করা যাবে না।
- MVP-তে hosting environment backup automation support না করলে UI-তে unsupported functionality দেখানো যাবে না।

## 34.18 Settings Data and Backend Architecture

Settings-এর data structure category-based এবং extensible হতে হবে।

Suggested database structure:

- `system_settings`
  - id
  - group
  - key
  - value
  - value_type
  - is_encrypted
  - is_public
  - description
  - created_at
  - updated_at

- `settings_audit_logs`
  - id
  - user_id
  - setting_group
  - setting_key
  - old_value_snapshot (sensitive values masked)
  - new_value_snapshot (sensitive values masked)
  - action
  - ip_address
  - user_agent
  - created_at

- `email_logs` (existing email logging structure-এর সঙ্গে সামঞ্জস্য রেখে)
- `failed_jobs` (Laravel queue infrastructure)

Implementation requirements:

1. Settings key এবং group unique constraint বা equivalent validation দিয়ে নিয়ন্ত্রিত হবে।
2. Value type অনুযায়ী validation হবে: string, integer, boolean, JSON, URL, email ইত্যাদি।
3. Encrypted setting read করার সময় authorized backend service ব্যবহার করবে।
4. Public frontend response-এ কেবল explicitly public settings expose হবে।
5. Sensitive settings কখনো mass-assignment বা unrestricted settings endpoint দিয়ে update করা যাবে না।
6. Settings update transactional হবে; validation failure হলে partial update হবে না।
7. Successful update-এর পর relevant application cache invalidate হবে।
8. Cache invalidation ব্যর্থ হলে system safe fallback behaviour অনুসরণ করবে।
9. Settings key hard-coded arbitrary input হিসেবে গ্রহণ করা যাবে না; allowlisted registry/schema ব্যবহার করতে হবে।
10. `.env`, `APP_KEY`, database password এবং infrastructure secrets Admin settings table-এ duplicate করে রাখা যাবে না।

## 34.19 Permissions and Audit Trail

Recommended permission keys:

- `settings.view`
- `settings.general.update`
- `settings.mail.update`
- `settings.email.update`
- `settings.authentication.update`
- `settings.users.update`
- `settings.properties.update`
- `settings.location.update`
- `settings.media.update`
- `settings.notifications.update`
- `settings.seo.update`
- `settings.advertisements.update`
- `settings.social.update`
- `settings.security.update`
- `settings.maintenance.update`
- `settings.backup.view`
- `settings.backup.manage`
- `settings.logs.view`

Requirements:

- Super Admin বা explicitly authorized role settings পরিচালনা করতে পারবে।
- View permission এবং update permission পৃথক হবে।
- Settings change-এর actor, time, IP এবং changed key log করতে হবে।
- Sensitive old/new values audit log-এ masked থাকবে।
- Unauthorized request backend থেকে 403/appropriate authorization response পাবে।

## 34.20 Settings Validation and Failure Handling

- Required fields server-side validate করতে হবে।
- Port, timeout, size, duration এবং count-এর numeric range validate করতে হবে।
- URL, email, coordinate এবং JSON format validate করতে হবে।
- SMTP test failure হলে existing saved configuration অক্ষত থাকবে।
- Invalid provider configuration activate করা যাবে না।
- Save operation ব্যর্থ হলে user-কে actionable error দেখাতে হবে।
- Settings update-এর আগে/পরে relevant dependent service configuration consistency যাচাই করতে হবে।

## 34.21 Settings Acceptance Criteria

1. Authorized Admin Settings menu দেখতে এবং অনুমোদিত category open করতে পারবেন।
2. Unauthorized user settings page বা update endpoint access করতে পারবেন না।
3. General Settings save করলে public site-এ applicable values update হবে।
4. SMTP configuration validate এবং test email পাঠানো যাবে।
5. Sensitive credentials masked এবং encrypted থাকবে।
6. Email event enable/disable করলে সংশ্লিষ্ট event-এর delivery behaviour পরিবর্তিত হবে।
7. Property limits backend validation-এ enforce হবে।
8. Radius options এবং default radius search UI ও backend-এ একইভাবে কার্যকর হবে।
9. SEO defaults এবং AdSense placement configuration সংশ্লিষ্ট page-এ apply হবে।
10. Settings update activity log-এ সংরক্ষিত হবে।
11. Invalid settings save করলে previous working values নষ্ট হবে না।
12. Responsive screen-এ settings forms ব্যবহারযোগ্য হবে।

---

# 35. Settings UI/UX Reference and Implementation Note

## 35.1 Reference Design

VaratiyaBD-এর Admin Settings UI/UX-এর জন্য project owner-এর local demo directory নির্ধারিত:

`D:\laragon\www\varatiyabd\demo`

এই directory-এর actual files বা screenshots এই document update-এর সময় ChatGPT conversation-এ সরবরাহ করা হয়নি। তাই নির্দিষ্ট visual layout, colors, spacing, component behaviour বা exact screen design-কে verified reference হিসেবে ধরা হয়নি।

Development team-কে implementation-এর আগে local demo directory inspect করে relevant screens, components এবং interaction patterns যাচাই করতে হবে। Demo design-এর সঙ্গে এই SRS-এর functional requirements-এর কোনো conflict হলে functional requirement এবং project owner-approved final design অনুসরণ করতে হবে।

## 35.2 Required Settings Screens

কমপক্ষে নিচের screens/panels থাকতে হবে:

- Settings Overview / Settings Navigation
- General Settings
- Mail Settings
- Email Notification Settings
- Authentication Settings
- User Settings
- Property Settings
- Location and Map Settings
- Media Settings
- Notification Settings
- SEO Settings
- Advertisement Settings
- Social Settings
- Security Settings
- Maintenance Settings
- Backup and Logs

## 35.3 Common Interaction States

প্রতিটি settings screen-এ প্রয়োজন অনুযায়ী নিচের states support করতে হবে:

- Initial Loading
- Loaded / Existing Values
- Unsaved Changes
- Saving
- Save Success
- Validation Error
- Server Error
- Permission Denied
- Test Connection Success / Failure
- Reset Confirmation

---

# 36. Updated Document Change Log

## Version 2.2 — VaratiyaBD Rebrand and Admin Settings Expansion

এই version-এ:

1. Project name `Basa Lagbe` থেকে `VaratiyaBD` করা হয়েছে।
2. Existing MVP scope, business rules, technical stack এবং marketplace requirements বজায় রাখা হয়েছে।
3. Admin Panel-এর জন্য comprehensive Settings Management module যোগ করা হয়েছে।
4. General, Mail, Email, Authentication, User, Property, Location, Media, Notification, SEO, Advertisement, Social, Security, Maintenance, Backup এবং Logs settings define করা হয়েছে।
5. Settings UI/UX navigation, form states এবং validation requirements যোগ করা হয়েছে।
6. Settings database structure, permission keys, encryption, cache invalidation এবং audit trail requirements যোগ করা হয়েছে।
7. Local demo directory-কে design reference হিসেবে উল্লেখ করা হয়েছে; actual visual inspection pending, কারণ demo files এই update-এর সঙ্গে সরবরাহ করা হয়নি।

---

**Document Status:** Updated SRS  
**Version:** 2.2  
**Project:** VaratiyaBD

**End of Document.**
