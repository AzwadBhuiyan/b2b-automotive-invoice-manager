<?php
// The details printed on every invoice. Everything here is made up. Replace it with your own,
// and do not commit real bank details to a public repository.

return [
    'company' => [
        'name'         => 'Example Trading Co., Ltd.',
        'address'      => '1-2-3 Example Street, Example City',
        'postcode'     => '000-0000',
        'registration' => 'T0-0000-0000-0000',
        'phone'        => '000-0000-0000',
        'email'        => 'accounts@example.com',
        'logo'         => null, // path to an image, for example 'assets/logo.png'
    ],
    'bank' => [
        'Bank name'    => 'Example Bank',
        'Branch'       => 'Example Branch (000)',
        'Account type' => 'Ordinary',
        'Account no.'  => '0000000',
        'Account name' => 'Example Trading Co., Ltd.',
    ],
    'payment_days' => 7,
];
