<?php

return [
    'navigation' => 'Notifications',
    'title' => 'Notification campaigns',
    'subtitle' => 'Send a push notification to every member who turned notifications on.',
    'create' => 'New campaign',
    'preview' => 'Review and send',
    'fields' => [
        'title_ar' => 'Title (Arabic)',
        'title_en' => 'Title (English)',
        'body_ar' => 'Message (Arabic)',
        'body_en' => 'Message (English)',
        'url' => 'Link (optional)',
        'url_hint' => 'A page on this site, e.g. /menu. Leave empty to open the member dashboard.',
    ],
    'status' => [
        'draft' => 'Draft',
        'queued' => 'Sending',
        'sent' => 'Sent',
        'failed' => 'Failed',
    ],
    'audience' => 'Recipients',
    'audience_text' => ':members members on :devices devices will receive this notification.',
    'recipients' => 'Devices',
    'created_by' => 'Created by',
    'sent_by' => 'Sent by',
    'confirm' => 'I reviewed both languages and want to send this to all recipients now. This cannot be undone.',
    'send' => 'Send now',
    'messages' => [
        'not_configured' => 'Push notifications are not configured on this server (VAPID keys missing).',
        'no_recipients' => 'No member has turned notifications on yet.',
        'audience_changed' => 'The number of recipients changed since you opened this page. Review it again before sending.',
        'already_sent' => 'This campaign was already sent.',
        'queued' => 'The campaign is queued and will be delivered within a few minutes.',
        'deleted' => 'Draft deleted.',
        'only_drafts' => 'Only drafts can be deleted.',
    ],
];
