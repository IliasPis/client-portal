<?php

/*
| One entry per event of the portal, read by App\Support\EventText:
|
|   activity  the line in the timeline of a client
|   title     the title of the notification and the subject of the email
|   body      the text below it, optional
*/

return [
    'ticket' => [
        'created' => [
            'activity' => 'New request: “:title”',
            'title' => 'New request from :client',
            'body' => ':title',
        ],
        'received' => [
            'title' => 'We have received your request',
            'body' => '“:title” is with our team. You will be notified as soon as there is an answer.',
        ],
        'message' => [
            'activity' => 'New message from the client in “:title”',
            'title' => 'New message from :client',
            'body' => 'Request #:number: :title',
        ],
        'reply' => [
            'activity' => 'Answer from the team in “:title”',
            'title' => 'New answer to your request',
            'body' => 'Request #:number: :title',
        ],
        'status' => [
            'activity' => 'New status of “:title”: :status',
            'title' => 'Your request has a new status: :status',
            'body' => 'Request #:number: :title',
        ],
    ],

    'task' => [
        'created' => [
            'activity' => 'New task: “:title”',
            'title' => 'New task on your project',
            'body' => ':title',
        ],
        'status' => [
            'activity' => 'New status of the task “:title”: :status',
            'title' => 'A task has a new status: :status',
            'body' => ':title',
        ],
    ],

    'note' => [
        'shared' => [
            'activity' => 'New note from the team',
            'title' => 'New note from the team',
            'body' => ':excerpt',
        ],
        'client' => [
            'activity' => 'New note from the client',
            'title' => 'New note from :client',
            'body' => ':excerpt',
        ],
    ],

    'reminder' => [
        'client' => [
            'activity' => 'New reminder from the client: “:title”',
            'title' => 'New reminder from :client',
            'body' => ':title',
        ],
    ],

    'document' => [
        'shared' => [
            'activity' => 'New document: “:name”',
            'title' => 'New document',
            'body' => ':name',
        ],
    ],

    'invoice' => [
        'issued' => [
            'activity' => 'Invoice :number was issued',
            'title' => 'New invoice :number',
            'body' => 'Amount: :amount',
        ],
        'paid' => [
            'activity' => 'Invoice :number was paid',
            'title' => 'Payment received for invoice :number',
            'body' => 'Amount: :amount',
        ],
        'overdue' => [
            'activity' => 'Invoice :number is overdue',
            'title' => 'Invoice :number is overdue',
            'body' => 'Amount: :amount',
        ],
    ],

    'maintenance' => [
        'completed' => [
            'activity' => 'Maintenance of :domain was completed',
            'title' => 'Maintenance completed',
            'body' => 'Our team has completed the scheduled maintenance of :domain.',
        ],
    ],

    'renewal' => [
        'upcoming' => [
            'title' => '{0} “:service” expires today|{1} “:service” expires tomorrow|[2,*] “:service” expires in :days days',
            'body' => ':client, :date',
        ],
    ],
];
