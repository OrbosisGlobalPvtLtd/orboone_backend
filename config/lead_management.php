<?php

return [
    'default_currency' => env('LEAD_DEFAULT_CURRENCY', env('APP_CURRENCY', 'INR')),

    'currencies' => [
        'INR' => 'INR (₹)',
        'USD' => 'USD ($)',
        'EUR' => 'EUR (€)',
        'GBP' => 'GBP (£)',
        'AED' => 'AED',
        'SGD' => 'SGD',
    ],

    'industries' => [
        'it_software' => 'IT & Software / SaaS',
        'fintech' => 'FinTech & Banking',
        'healthcare' => 'Healthcare & Pharma',
        'ecommerce_retail' => 'E-Commerce & Retail',
        'manufacturing' => 'Manufacturing & Industrial',
        'education' => 'Education & EdTech',
        'real_estate' => 'Real Estate & Construction',
        'logistics' => 'Logistics & Supply Chain',
        'consulting' => 'Consulting & Professional Services',
        'other' => 'Other',
    ],
];

