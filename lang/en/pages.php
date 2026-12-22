<?php

/*
|--------------------------------------------------------------------------
| Static information pages (about, contact, help, faq, how-it-works, safety,
| terms, privacy). Rendered by Public\PageController. Each page has a SEO
| `title` and `description`, a `lead`, `sections` and (FAQ only) `faqs`.
| `lang/bn/pages.php` must keep exactly the same structure.
|--------------------------------------------------------------------------
*/

return [

    'breadcrumbHome' => 'Home',

    'about' => [
        'title' => 'About VaratiyaBD',
        'description' => 'VaratiyaBD is a free rental marketplace for Bangladesh where owners list flats, houses and shops and tenants search, compare and contact them directly.',
        'lead' => 'A simple, honest place to find a rental in Bangladesh and to rent out your property.',
        'sections' => [
            [
                'heading' => 'What VaratiyaBD is',
                'paragraphs' => [
                    'VaratiyaBD is a rental marketplace for Bangladesh. Owners publish flats, houses, shops, offices and other properties for rent. Tenants search by area, rent, size and facilities, save the places they like and contact the owner directly.',
                    'The site is free to use for both tenants and owners. We do not take a commission and we do not handle any rent, advance or deposit.',
                ],
            ],
            [
                'heading' => 'What we care about',
                'paragraphs' => [
                    'Renting a home is a big decision, and too many people have been misled by wrong prices, old listings or people who are not the owner. We try to make trust the main feature of the site.',
                ],
                'items' => [
                    'Every new account is reviewed by an admin before it can post.',
                    'Every listing is reviewed by an admin before it appears in search.',
                    'Rent and other charges are shown plainly, in taka, as the owner entered them.',
                    'Contact details are shown only to signed-in members, so owners are protected from spam.',
                    'Anyone can report a listing that looks wrong. Admins look at every report.',
                ],
            ],
            [
                'heading' => 'Where we start',
                'paragraphs' => [
                    'We are starting with Dhaka, Khulna and Chattogram, and the site is built to grow to other districts and areas. It works in Bangla and in English.',
                ],
            ],
            [
                'heading' => 'What we are not',
                'paragraphs' => [
                    'VaratiyaBD is a place where owners and tenants meet. We are not a real estate agent, we do not take part in the agreement between an owner and a tenant, and we cannot guarantee a particular listing. Please read the safety tips before you pay anyone.',
                ],
            ],
        ],
    ],

    'contact' => [
        'title' => 'Contact and reporting a problem',
        'description' => 'How to contact an owner, how to report a listing or a user, and what to do about an account problem on VaratiyaBD.',
        'lead' => 'Find the right way to reach an owner or to tell us about a problem.',
        'sections' => [
            [
                'heading' => 'Contacting a property owner',
                'paragraphs' => [
                    'Open the listing and use the contact box. Signed-in members can see the owner\'s phone number, call, open WhatsApp or send a message through the site. Every contact is recorded in the owner\'s inbox so they can answer you.',
                ],
            ],
            [
                'heading' => 'Reporting a listing',
                'paragraphs' => [
                    'If a listing looks fake, has the wrong price or location, is already rented, is a duplicate, or has inappropriate content, use "Report this listing" at the bottom of the listing page. Pick the reason and add a short note. Admins review every report and may hide the listing or act on the account.',
                ],
                'steps' => [
                    'Sign in to your account.',
                    'Open the listing you want to report.',
                    'Choose "Report this listing", pick a reason and send it.',
                ],
            ],
            [
                'heading' => 'Problems with your account',
                'paragraphs' => [
                    'If your account is waiting for approval, suspended or not approved, the account status page shows the current state and any message from the admin. A separate support contact will be published here once it is ready. Until then, please do not send passwords, OTP codes or ID documents to anyone who claims to be from VaratiyaBD.',
                ],
            ],
        ],
    ],

    'help' => [
        'title' => 'Help centre',
        'description' => 'Help for finding a rental, posting a property, managing your account and staying safe on VaratiyaBD.',
        'lead' => 'Short answers to the most common things people want to do on VaratiyaBD.',
        'sections' => [
            [
                'heading' => 'Finding a rental',
                'paragraphs' => [
                    'Use the search on the home page or the Properties page. Narrow the results by type, area, rent, bedrooms and facilities. Use Map search to see listings near a place, within a distance you choose.',
                ],
                'items' => [
                    'Tap the heart on a listing to save it. Your saved listings are under Favourites after you sign in.',
                    'Sign in to see the owner\'s phone number and to send a message.',
                    'A listing marked as rented is no longer shown in search.',
                ],
            ],
            [
                'heading' => 'Posting a property',
                'paragraphs' => [
                    'Create an account as an owner, wait for approval, then choose "Post property". Add a clear title, the real monthly rent, the location, details and photos. Submit it for review. You can follow the status of each listing under My properties.',
                ],
                'items' => [
                    'Good photos and an exact location get more calls.',
                    'If an admin asks for changes, edit the listing and submit it again.',
                    'Listings expire after a while. Renew a listing from My properties to keep it public.',
                    'When the property is rented, mark it as rented so tenants do not keep calling.',
                ],
            ],
            [
                'heading' => 'Your account',
                'paragraphs' => [
                    'You can change your name, phone number, picture and password from your profile. If you forgot your password, use "Forgot password" on the login page. We will email you a link.',
                ],
            ],
            [
                'heading' => 'Something is wrong',
                'paragraphs' => [
                    'Report a listing that looks wrong, from the listing page. See the Contact page for how reporting works and what to do about account problems. The Safety page has tips to protect yourself before you pay anyone.',
                ],
            ],
        ],
    ],

    'faq' => [
        'title' => 'Frequently asked questions',
        'description' => 'Answers to common questions about VaratiyaBD: cost, approval, contacting owners, rent payments, reporting listings and safety.',
        'lead' => 'Quick answers about using VaratiyaBD.',
        'sections' => [],
        'faqs' => [
            [
                'question' => 'Does it cost anything to use VaratiyaBD?',
                'answer' => 'No. Searching, contacting owners and posting a listing are free for now.',
            ],
            [
                'question' => 'Why is my new account not active yet?',
                'answer' => 'An admin reviews every new account to keep the site trustworthy. You will be emailed when it is approved. Until then you can see the status on your account page.',
            ],
            [
                'question' => 'Why can I not see the owner\'s phone number?',
                'answer' => 'Phone numbers are shown to signed-in members only, to protect owners from spam. Sign in or create an account, then open the contact box on the listing.',
            ],
            [
                'question' => 'Do I pay rent or advance through VaratiyaBD?',
                'answer' => 'No. VaratiyaBD does not collect any money. Never pay an advance before you have visited the property and verified the owner and the papers.',
            ],
            [
                'question' => 'How long does it take for my listing to appear?',
                'answer' => 'A listing appears in search after an admin approves it. If something needs to change, you will see a message under My properties and can edit and submit it again.',
            ],
            [
                'question' => 'Why did my listing disappear?',
                'answer' => 'Listings are hidden when they expire, when they are marked as rented or unavailable, when they are waiting for review after an important edit, or when an admin removes them. Check My properties for the status.',
            ],
            [
                'question' => 'How do I report a fake or wrong listing?',
                'answer' => 'Sign in, open the listing and choose "Report this listing". Pick a reason and send it. Admins review every report.',
            ],
            [
                'question' => 'Is the language only Bangla?',
                'answer' => 'No. Every page is available in Bangla and English. Use the language switch in the header.',
            ],
        ],
    ],

    'how-it-works' => [
        'title' => 'How VaratiyaBD works',
        'description' => 'How to find a rental, how to list your property, and how admin review keeps VaratiyaBD trustworthy. Free for tenants and owners.',
        'lead' => 'Three steps for tenants, four for owners, and an admin check in between.',
        'sections' => [
            [
                'heading' => 'If you are looking for a rental',
                'steps' => [
                    'Search by area, type, rent and facilities, or use Map search to see what is near a place.',
                    'Open a listing and read the details, rent, charges and photos. Save it to your favourites if you like it.',
                    'Sign in to see the owner\'s contact details and call, message or WhatsApp them.',
                    'Visit the property, check the owner and the papers, and only then agree and pay.',
                ],
            ],
            [
                'heading' => 'If you want to rent out a property',
                'steps' => [
                    'Create an owner account. An admin approves it.',
                    'Post your property with a clear title, the real rent, the exact location and good photos.',
                    'An admin reviews the listing. If something needs fixing you are told what, and you can edit and resubmit.',
                    'Once approved it is public. Answer inquiries from your inbox and mark the property as rented when it is taken.',
                ],
            ],
            [
                'heading' => 'How we keep it trustworthy',
                'paragraphs' => [
                    'Accounts and listings are reviewed by admins before they go public. Listings expire so old offers do not stay online. Anyone can report a listing, and admins act on reports. Contact details are only for signed-in members.',
                    'VaratiyaBD does not take any money for rent. The agreement is between the owner and the tenant, so always verify before you pay.',
                ],
            ],
        ],
    ],

    'safety' => [
        'title' => 'Safety tips for renters and owners',
        'description' => 'Practical safety tips for renting in Bangladesh: verify the owner and papers, never pay before visiting, get a written agreement and report suspicious listings.',
        'lead' => 'A few simple habits protect you from the most common rental scams.',
        'sections' => [
            [
                'heading' => 'Before you pay anything',
                'items' => [
                    'Visit the property in person, in daylight, and take someone with you.',
                    'Check that the person you meet is the owner or is authorised by the owner, and ask to see proof of ownership.',
                    'Never pay an advance, a token or a booking fee before you have seen the property and verified the owner.',
                    'Be careful when the rent is much lower than similar places nearby.',
                    'Do not pay a stranger by mobile banking just to "hold" a place.',
                ],
            ],
            [
                'heading' => 'When you agree',
                'items' => [
                    'Ask for a written rental agreement that states the rent, advance, charges, notice period and rules.',
                    'Pay in a way you can trace and always ask for a receipt.',
                    'Check the utility meters and the condition of the property and note them in writing.',
                ],
            ],
            [
                'heading' => 'For owners',
                'items' => [
                    'Meet a prospective tenant in person and check their identity before you hand over keys.',
                    'Write down what the tenant agreed to, and keep a copy of the agreement.',
                    'Mark your listing as rented as soon as it is taken.',
                ],
            ],
            [
                'heading' => 'Protect your account',
                'items' => [
                    'Never share your password or any one-time code with anyone, including people who say they are from VaratiyaBD.',
                    'Use a password you do not use anywhere else.',
                    'If something looks suspicious, report the listing from its page.',
                ],
            ],
        ],
    ],

    'terms' => [
        'title' => 'Terms of use (draft)',
        'description' => 'Draft terms of use for VaratiyaBD. This page is a working draft and is waiting for legal review.',
        'lead' => 'How VaratiyaBD may be used. This is a working draft, not final legal text.',
        'sections' => [
            [
                'heading' => 'About this draft',
                'paragraphs' => [
                    'These terms describe how VaratiyaBD is meant to be used today. They have not yet been reviewed by a lawyer and will change before they are final. Nothing here is a promise or a guarantee beyond what the site actually does.',
                ],
            ],
            [
                'heading' => 'Using the site',
                'paragraphs' => [
                    'You may browse listings without an account. To contact owners, save listings or post a property you need an account. Use the site only for finding or offering rental properties and do not misuse it.',
                ],
            ],
            [
                'heading' => 'Accounts',
                'paragraphs' => [
                    'Give true information when you register and keep your password private. New accounts are reviewed by an admin, and an account can be put on hold, suspended or blocked if it breaks these terms.',
                ],
            ],
            [
                'heading' => 'Listings',
                'paragraphs' => [
                    'Owners are responsible for what they post. A listing must be about a real property that the owner is entitled to rent out, with the true rent and an honest description and photos.',
                    'Listings are reviewed by an admin before they appear and may be changed, hidden, expired or removed. Listings expire after a period and can be renewed.',
                ],
                'items' => [
                    'No fake, duplicate or misleading listings.',
                    'No property you are not allowed to rent out.',
                    'No offensive, illegal or inappropriate content.',
                    'No collecting or misusing other people\'s contact details.',
                ],
            ],
            [
                'heading' => 'Between owners and tenants',
                'paragraphs' => [
                    'VaratiyaBD helps owners and tenants find each other. Any agreement and any payment is between them, outside the site. Please verify the owner and the property before you pay.',
                ],
            ],
            [
                'heading' => 'Reports and enforcement',
                'paragraphs' => [
                    'Anyone with an account can report a listing. Admins may hide or remove content and act on accounts after reviewing reports.',
                ],
            ],
            [
                'heading' => 'Still to be completed',
                'paragraphs' => [
                    'Liability, governing law, dispute handling, changes to the terms and the contact details of the operator will be added after the legal review.',
                ],
            ],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy policy (draft)',
        'description' => 'Draft privacy policy for VaratiyaBD describing what information the site handles and why. Waiting for legal review.',
        'lead' => 'What information VaratiyaBD handles and why. This is a working draft, not final legal text.',
        'sections' => [
            [
                'heading' => 'About this draft',
                'paragraphs' => [
                    'This page describes in plain words what the site does with information today. It has not yet been reviewed by a lawyer and will be completed before the final version is published.',
                ],
            ],
            [
                'heading' => 'Information we handle',
                'items' => [
                    'Account details: your name, email address, optional phone number and picture, and your password in a protected (hashed) form.',
                    'Listings you post: the text, photos, location and the contact numbers you choose to show.',
                    'Activity on the site: listings you save, messages and contact requests you send, reports you make, and how many times a listing has been viewed.',
                    'Technical information needed to run the site, such as your session and your language choice.',
                ],
            ],
            [
                'heading' => 'How it is used',
                'paragraphs' => [
                    'We use this information to run the marketplace: to sign you in, to show listings, to let tenants contact owners, to send notifications and emails about your account and listings, to review reports and to keep the site safe.',
                ],
            ],
            [
                'heading' => 'Who can see what',
                'items' => [
                    'An owner\'s phone number is shown only to signed-in members. Your email address is not shown to other users.',
                    'When you contact an owner, the owner sees your message and the contact details you gave.',
                    'Admins can see account and listing information to review and moderate them.',
                ],
            ],
            [
                'heading' => 'Cookies',
                'paragraphs' => [
                    'The site uses cookies that are needed to keep you signed in, protect forms and remember your language. No advertising cookies are used at the moment. If that changes, this page will be updated first.',
                ],
            ],
            [
                'heading' => 'Still to be completed',
                'paragraphs' => [
                    'How long information is kept, your rights to see, correct or delete it, and how to contact the operator will be added after the legal review.',
                ],
            ],
        ],
    ],

];
