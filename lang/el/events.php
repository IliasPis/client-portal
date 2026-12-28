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
            'activity' => 'Νέο αίτημα: «:title»',
            'title' => 'Νέο αίτημα από :client',
            'body' => ':title',
        ],
        'received' => [
            'title' => 'Λάβαμε το αίτημά σας',
            'body' => 'Το αίτημα «:title» έφτασε στην ομάδα μας. Θα ειδοποιηθείτε μόλις υπάρξει απάντηση.',
        ],
        'message' => [
            'activity' => 'Νέο μήνυμα από τον πελάτη στο αίτημα «:title»',
            'title' => 'Νέο μήνυμα από :client',
            'body' => 'Αίτημα #:number: :title',
        ],
        'reply' => [
            'activity' => 'Απάντηση της ομάδας στο αίτημα «:title»',
            'title' => 'Νέα απάντηση στο αίτημά σας',
            'body' => 'Αίτημα #:number: :title',
        ],
        'status' => [
            'activity' => 'Νέα κατάσταση για το αίτημα «:title»: :status',
            'title' => 'Το αίτημά σας έχει νέα κατάσταση: :status',
            'body' => 'Αίτημα #:number: :title',
        ],
    ],

    'task' => [
        'created' => [
            'activity' => 'Νέα εργασία: «:title»',
            'title' => 'Νέα εργασία στο έργο σας',
            'body' => ':title',
        ],
        'status' => [
            'activity' => 'Νέα κατάσταση για την εργασία «:title»: :status',
            'title' => 'Μια εργασία έχει νέα κατάσταση: :status',
            'body' => ':title',
        ],
    ],

    'note' => [
        'shared' => [
            'activity' => 'Νέα σημείωση από την ομάδα',
            'title' => 'Νέα σημείωση από την ομάδα',
            'body' => ':excerpt',
        ],
        'client' => [
            'activity' => 'Νέα σημείωση από τον πελάτη',
            'title' => 'Νέα σημείωση από :client',
            'body' => ':excerpt',
        ],
    ],

    'reminder' => [
        'client' => [
            'activity' => 'Νέα υπενθύμιση από τον πελάτη: «:title»',
            'title' => 'Νέα υπενθύμιση από :client',
            'body' => ':title',
        ],
    ],

    'document' => [
        'shared' => [
            'activity' => 'Νέο έγγραφο: «:name»',
            'title' => 'Νέο έγγραφο',
            'body' => ':name',
        ],
    ],

    'invoice' => [
        'issued' => [
            'activity' => 'Εκδόθηκε το τιμολόγιο :number',
            'title' => 'Νέο τιμολόγιο :number',
            'body' => 'Ποσό: :amount',
        ],
        'paid' => [
            'activity' => 'Εξοφλήθηκε το τιμολόγιο :number',
            'title' => 'Λάβαμε την πληρωμή για το τιμολόγιο :number',
            'body' => 'Ποσό: :amount',
        ],
        'overdue' => [
            'activity' => 'Το τιμολόγιο :number είναι εκπρόθεσμο',
            'title' => 'Το τιμολόγιο :number είναι εκπρόθεσμο',
            'body' => 'Ποσό: :amount',
        ],
    ],

    'maintenance' => [
        'completed' => [
            'activity' => 'Ολοκληρώθηκε η συντήρηση του :domain',
            'title' => 'Η συντήρηση ολοκληρώθηκε',
            'body' => 'Η ομάδα μας ολοκλήρωσε την προγραμματισμένη συντήρηση του :domain.',
        ],
    ],

    'renewal' => [
        'upcoming' => [
            'title' => '{0} Η υπηρεσία «:service» λήγει σήμερα|{1} Η υπηρεσία «:service» λήγει αύριο|[2,*] Η υπηρεσία «:service» λήγει σε :days ημέρες',
            'body' => ':client, :date',
        ],
    ],
];
