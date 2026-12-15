<?php

/** Ready messages. {name} {email} {password} and {login_url} are filled when the email is sent. */
return [
    'sign_in' => 'Sign in',
    'code' => [
        'subject' => 'Your password reset code',
        'body' => "Your password reset code:\n\n:code\n\nIt works for :minutes minutes. If you did not ask for it, ignore this message.",
    ],
    'own_password' => 'the password you chose (forgot it? :url)',
    'account' => [
        'name' => 'Account details',
        'subject' => 'Your :app account',
        'body' => "Hello {name},\n\nHere is your account on :app:\n\nEmail: {email}\nPassword: {password}\nSign in: {login_url}\n\nPlease change the password in your settings after you sign in.",
    ],
    'custom' => [
        'name' => 'Your own message',
        'subject' => 'A message from :app',
        'body' => "Hello {name},\n\n",
    ],
    'invoice' => [
        'name' => 'Invoice :code',
        'subject' => 'Your invoice :code',
        'body' => "Hello {name},\n\nHere are the details of invoice :code for :title:\n\nAmount: :amount\nPaid: :paid\nRemaining: :remaining\n\nSee it here:\n:url",
    ],
    'quotation' => [
        'name' => 'Quotation :code',
        'subject' => 'Quotation :code',
        'body' => "Hello {name},\n\nQuotation :code (:title), total :amount, is ready.\n\nSee it here:\n:url",
    ],
    'contract' => [
        'name' => 'Contract :code',
        'subject' => 'Contract :code',
        'body' => "Hello {name},\n\nContract :code (:title) is ready for you to review.\n\nSee it here:\n:url",
    ],
];
