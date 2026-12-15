<?php

/*
 * The company mailbox the site reads. By default it is the same account the site sends from.
 */
return [
    'host' => env('IMAP_HOST', env('MAIL_HOST')),
    'port' => (int) env('IMAP_PORT', 993),
    'username' => env('IMAP_USERNAME', env('MAIL_USERNAME')),
    'password' => env('IMAP_PASSWORD', env('MAIL_PASSWORD')),
];
