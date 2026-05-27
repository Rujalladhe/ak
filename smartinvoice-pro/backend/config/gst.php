<?php

return [
    // State code → name (used for place-of-supply detection)
    'states' => [
        '01' => 'Jammu & Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab',
        '04' => 'Chandigarh', '05' => 'Uttarakhand', '06' => 'Haryana',
        '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh',
        '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland', '14' => 'Manipur', '15' => 'Mizoram',
        '16' => 'Tripura', '17' => 'Meghalaya', '18' => 'Assam',
        '19' => 'West Bengal', '20' => 'Jharkhand', '21' => 'Odisha',
        '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
        '25' => 'Daman & Diu', '26' => 'D & N Haveli', '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh (Old)', '29' => 'Karnataka', '30' => 'Goa',
        '31' => 'Lakshadweep', '32' => 'Kerala', '33' => 'Tamil Nadu',
        '34' => 'Puducherry', '35' => 'A & N Islands', '36' => 'Telangana',
        '37' => 'Andhra Pradesh', '38' => 'Ladakh',
        '96' => 'Other Country', '97' => 'Other Territory',
    ],

    // Valid GST rates (%)
    'rates' => [0, 0.1, 0.25, 1, 3, 5, 12, 18, 28],

    // Reverse-charge eligible HSN categories (sample subset)
    'reverse_charge_hsn' => ['9961', '9962', '9965'],

    // GSTIN regex (15 char): 2-digit state + 10-char PAN + 1 + 1 + checksum
    'gstin_regex' => '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/',

    // PAN regex: 5 letters + 4 digits + 1 letter
    'pan_regex' => '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',

    'rounding' => 'half_up', // half_up | half_even
];
