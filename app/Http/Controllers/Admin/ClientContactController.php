<?php

namespace App\Http\Controllers\Admin;

use App\Actions\InviteContact;
use App\Enums\ContactRight;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientContactRequest;
use App\Models\Client;
use App\Models\ClientContact;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientContactController extends Controller
{
    public function __construct(
        private readonly InviteContact $inviteContact,
        private readonly AuditLogger $audit,
    ) {}

    public function store(ClientContactRequest $request, Client $client): RedirectResponse
    {
        $this->inviteContact->handle($client, $request->account(), $request->contact());

        return back();
    }

    public function update(ClientContactRequest $request, ClientContact $contact): RedirectResponse
    {
        DB::transaction(function () use ($request, $contact): void {
            $user = $contact->user->fill($request->account());

            // A new address has to be confirmed by the person who owns it.
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $contact->update($request->contact());

            $this->audit->recordChanges('contact.email_changed', $user, $user->email, ['email']);
            $this->audit->recordChanges('contact.rights_changed', $contact, $user->email, ContactRight::columns());
        });

        return back();
    }

    /** Sends a fresh link, for example after the first one has expired. */
    public function invite(ClientContact $contact): RedirectResponse
    {
        $this->authorize('update', $contact->client);

        abort_if($contact->user->last_login_at !== null, 409);

        $this->inviteContact->sendInvitation($contact->user);

        return back();
    }

    /**
     * Switches the access of one person off or on. The account stays, since
     * messages, requests and files refer to it.
     */
    public function setAccess(Request $request, ClientContact $contact): RedirectResponse
    {
        $this->authorize('update', $contact->client);

        $contact->user->update($request->validate(['is_active' => ['required', 'boolean']]));

        $this->audit->recordChanges('contact.access_changed', $contact->user, $contact->user->email, ['is_active']);

        return back();
    }
}
