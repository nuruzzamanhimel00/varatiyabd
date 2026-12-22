<?php

return [

    'auth' => [
        'failed' => 'These credentials do not match our records.',
        'throttle' => 'Too many sign-in attempts. Please try again in :seconds seconds.',
    ],

    'password' => [
        'link_sent' => 'If that email address is registered, we have sent a password reset link to it.',
        'invalid_link' => 'This password reset link is invalid or has expired. Please request a new one.',
        'reset_done' => 'Your password has been reset. You can sign in now.',
        'updated' => 'Your password has been changed.',
    ],

    'verify' => [
        'sent' => 'A new verification link has been sent to your email address.',
        'done' => 'Your email address has been verified.',
    ],

    'status' => [
        'blocked_logout' => 'This account is no longer available. Please contact support if you think this is a mistake.',
    ],

    'profile' => [
        'updated' => 'Your profile has been saved.',
        'avatar_failed' => 'The picture could not be processed. Please try another image.',
    ],

    'admin' => [
        'invalid_transition' => 'This account is no longer in a state where that action applies. The page has been refreshed.',
        'done' => [
            'approved' => ':name has been approved.',
            'rejected' => ':name has been rejected.',
            'suspended' => ':name has been suspended.',
            'blocked' => ':name has been blocked.',
            'reactivated' => ':name has been reactivated.',
        ],
    ],

    'mail' => [
        'greeting' => 'Hello,',
        'greeting_name' => 'Hello :name,',
        'verify' => [
            'subject' => 'Verify your email address',
            'line' => 'Please confirm your email address to finish setting up your VaratiyaBD account.',
            'action' => 'Verify email address',
            'ignore' => 'If you did not create an account, you can ignore this email.',
        ],
        'reset' => [
            'subject' => 'Reset your password',
            'line' => 'We received a request to reset the password of your VaratiyaBD account.',
            'action' => 'Reset password',
            'expires' => 'This link expires in :count minutes.',
            'ignore' => 'If you did not ask for this, no action is needed.',
        ],
        'status' => [
            'reason' => 'Reason: :reason',
            'action' => 'Open VaratiyaBD',
            'approved' => [
                'subject' => 'Your account has been approved',
                'line' => 'Good news: an admin approved your account. You can now use VaratiyaBD.',
            ],
            'rejected' => [
                'subject' => 'Your account was not approved',
                'line' => 'Unfortunately we could not approve your account.',
            ],
            'suspended' => [
                'subject' => 'Your account has been suspended',
                'line' => 'Your account is suspended for now and your listings are hidden.',
            ],
            'blocked' => [
                'subject' => 'Your account has been blocked',
                'line' => 'Your account has been blocked and can no longer sign in.',
            ],
            'reactivated' => [
                'subject' => 'Your account is active again',
                'line' => 'Your account has been reactivated. Welcome back.',
            ],
        ],
    ],

    'validation' => [
        'name.required' => 'Please enter your name.',
        'name.min' => 'Your name must be at least 2 characters.',
        'name.max' => 'Your name may not be longer than 100 characters.',
        'email.required' => 'Please enter your email address.',
        'email.email' => 'Please enter a valid email address.',
        'email.max' => 'The email address is too long.',
        'email.unique' => 'This email address is already registered.',
        'phone.required' => 'Please enter your mobile number.',
        'phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.',
        'phone.unique' => 'This mobile number is already registered.',
        'password.required' => 'Please enter a password.',
        'password.confirmed' => 'The passwords do not match.',
        'password.min' => 'The password must be at least :min characters.',
        'password.letters' => 'The password must contain at least one letter.',
        'password.mixed' => 'The password must contain upper and lower case letters.',
        'password.numbers' => 'The password must contain at least one number.',
        'password.symbols' => 'The password must contain at least one symbol.',
        'password.uncompromised' => 'This password has appeared in a data leak. Choose a different one.',
        'password.different' => 'The new password must be different from the current one.',
        'current_password.required' => 'Please enter your current password.',
        'current_password.current_password' => 'The current password is incorrect.',
        'account_type.required' => 'Please choose how you will use VaratiyaBD.',
        'account_type.in' => 'Please choose how you will use VaratiyaBD.',
        'terms.accepted' => 'You must accept the terms and privacy policy to continue.',
        'reason.required' => 'Please give a reason. The user will see it.',
        'reason.max' => 'The reason may not be longer than 500 characters.',
        'bio.max' => 'The bio may not be longer than 1000 characters.',
        'locale.in' => 'Please choose a valid language.',
        'avatar.image' => 'The picture must be an image.',
        'avatar.mimes' => 'The picture must be a JPG, PNG or WebP file.',
        'avatar.max' => 'The picture is too large (limit 5 MB).',
        'avatar.dimensions' => 'The picture must be at least 100 x 100 pixels.',
        'avatar.uploaded' => 'The picture could not be uploaded. Please try a smaller file.',
    ],

];
