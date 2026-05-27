<?php

return [
    // Identification mode: header | subdomain | jwt
    'resolver' => env('TENANT_RESOLVER', 'jwt'),

    // Required header when resolver=header
    'header'   => 'X-Tenant-Id',

    // Reserved sub-domains that should NEVER be treated as tenants
    'reserved_subdomains' => ['www', 'app', 'admin', 'api', 'portal', 'public'],

    'super_admin_emails' => ['root@smartinvoice.app'],
];
