<?php

return [
    'users' => [
        'created' => 'User created. A password setup link has been emailed.',
        'updated' => 'User updated.',
        'last_super_admin' => 'The last active Super Admin cannot be removed or deactivated.',
    ],
    'roles' => [
        'created' => 'Role created.',
        'updated' => 'Role updated.',
        'deleted' => 'Role deleted.',
        'in_use' => 'This role is assigned to users and cannot be deleted.',
        'default_name' => 'Default roles cannot be renamed.',
        'beyond_your_access' => 'You cannot grant access that you do not have.',
    ],
    'content' => [
        'saved' => 'Content saved.',
        'deleted' => 'Content deleted.',
        'cannot_publish' => 'You do not have permission to change what is published.',
    ],
    'enquiry' => [
        'received' => 'Thank you. We received your message and will be in touch.',
        'rejected' => 'We could not accept this submission. Please wait a moment and try again.',
        'status_saved' => 'Status updated.',
        'lead_subject' => 'New project request',
        'lead_line' => ':name sent a project request.',
        'message_subject' => 'New contact message',
        'message_line' => ':name sent a message.',
        'open' => 'Open',
    ],
    'settings' => ['updated' => 'Settings saved.'],
    'profile' => ['updated' => 'Profile updated.', 'password' => 'Password updated.'],
];
