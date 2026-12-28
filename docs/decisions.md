# Decisions

The choices that shaped the code, why they were made and what they cost.

## Inertia instead of a separate API

The interface is the only client of the server, and every page belongs to one controller. With Inertia the access rules, the validation and the session of Laravel apply without a second layer that would have to repeat them.

*Price:* a mobile app or an integration would need its own API. The actions and policies could serve it, the controllers could not.

## One scope per model decides what a contact sees

The first version of an access rule is usually written twice: as a condition in the list and as a check on the page. The two drift apart. Here the policy asks the scope of the list.

*Price:* one more query when a single record is opened.

## Rights are columns, permissions are roles

The team has a few roles with many permissions, which suits a permission package. A contact has five independent switches that a person ticks in a form. They are five columns, readable in the database and simple to query.

*Price:* a sixth right needs a migration.

## The client side receives resources, the team side models

A new column on a model is visible to the team at once, which is what the team wants. For a client the opposite is right: a field appears only after somebody has listed it. The cost of the service, the internal remarks and the draft are left out because nobody named them.

*Price:* one resource class for each model that clients see.

## Events are stored as key and values

See [Events and languages](architecture.md#events-and-languages). The alternative, a saved sentence, is simpler and ties every entry to one language and one wording.

*Price:* the key has to stay stable, and old values must remain readable for a new text.

## Notices leave after the commit

A notification sent inside a transaction can announce something that was rolled back a moment later. All of them are queued and wait for the commit.

*Price:* a queue worker has to run in production.

## The audit log is called by hand

An observer on every model would record everything and would soon hold thousands of entries nobody reads. The log covers access, prices and invoices, at the few places where they change.

*Price:* a new place has to remember the call. The tests check the existing ones.

## Types are generated, not repeated

The interface knows the values of every enum and the name of every route from a generated file. `StatusBadge.vue` needs a colour for every status, so adding one on the server breaks the type check until the interface has caught up.

*Price:* one command after a change to an enum or a route. The workflow notices when it was forgotten.

## SQLite for trying, PostgreSQL for working

Nobody should have to install a database server to look at a project. The queries stay within what both databases understand, and the workflow runs the tests on both.

*Price:* features of PostgreSQL such as full text search are not used.
