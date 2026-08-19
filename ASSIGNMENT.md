# Coding Assignment - Loyalty Points Ledger

## Context

A previous developer built out the loyalty points ledger for us and then left the team, so what
you're getting is `app/Http/Controllers/LoyaltyLedgerController.php` with no documentation and
nobody left who can walk you through the thinking behind it. Players earn points when they play a
booked slot, they can spend those points against future bookings, and unused points expire after a
year. That's the gist of it — the rest you'll have to work out from the code itself.

One thing worth knowing up front: the ledger itself lives in MongoDB (through `jenssegers/mongodb`,
which gives you Eloquent-style models over Mongo), while users and bookings sit in a normal SQL
database. That's genuinely how the real system is split. If you haven't used Mongo before, don't
worry - the ODM is built to feel like Eloquent, so most of what you already know carries over.
Where it doesn't behave the way you'd expect, that's worth noticing and is part of what we're
looking at.

## Setup

1. `composer install`
2. `cp .env.example .env` - the SQL side runs on SQLite (`database/database.sqlite`), so there's no
   MySQL to install; just create the empty file yourself with `type nul > database/database.sqlite`
   on Windows or `touch database/database.sqlite` elsewhere
3. `php artisan key:generate`
4. Get a MongoDB instance running locally - a Docker container
   (`docker run -d -p 27017:27017 --name loyalty-mongo mongo:6`) or a local install both work -
   and point the `MONGO_*` variables in `.env` at it. This is your own local database, nothing to
   do with any real Playspots environment.
5. `php artisan migrate --seed`, which sets up the SQL tables and drops some fake players, bookings,
   and ledger history into both databases so you've got something to work against
6. `php artisan serve`, then hit `GET http://127.0.0.1:8000/api/loyalty/1/transactions` and check
   you get data back for that seeded user

You won't need any real Playspots credentials or access to anything outside your own machine for
this.

## What we'd like you to do

Start by just reading the controller and figuring out what's actually wrong with it — bugs,
performance problems, anything that looks like a security hole. Write that up somewhere (a
markdown file, a PR description, whatever's comfortable) and explain *why* each thing you found is
a problem, not just that it looks off. We care more about your reasoning here than a bullet list of
findings.

From there, refactor the module so those problems don't come back in a different shape. There's no
required structure - services, actions, form requests, whatever you think fits - we just want to be
able to look at the result and have you defend every line of it. One thing that has to come out of
this refactor specifically: the endpoint that lists a user's transactions currently pulls back their
entire history with no limit. Add real pagination to it, and let callers filter by transaction type
(earn vs. redeem) and by a date range. The point is that the query itself should be bounded - not
that you fetch everything and slice it in PHP afterwards.

Then there's a bigger gap: right now there's no way to actually create a booking through the app at
all. The ones you see in the seeded data only exist because the seeder inserts them directly - there's
no live code path for it. We'd like you to build that out, along with the loyalty mechanics that
should sit on top of it:

Let a customer create a booking - whatever fields make sense for a slot (venue, sport, start time,
price, that sort of thing). The interesting part is what happens to loyalty points around it. Points
shouldn't be handed out the moment someone books; they've paid, but they haven't actually played yet.
The reward - 10% of what they paid for the slot - should only land once the match time has passed.
That's a background/scheduled concern more than a request/response one, so think about how you'd
trigger it (a scheduled job that sweeps through bookings whose time has passed and rewards the ones
that haven't been paid out yet is roughly the shape we have in mind, but the details are yours to
work out).

Separately, when someone's in the middle of creating a new booking, give them the option to redeem
points they've already earned against the cost of that slot - the same underlying logic as the
existing `redeem` endpoint, just wired into the booking flow instead of sitting behind its own call.

And bookings need to be cancellable. If a customer redeemed points against a booking and then
cancels it, those points should go back to their balance - that's the main behavior we want to see.
It's also worth thinking about (even if you don't build out a fully fleshed-out answer) what should
happen if someone tries to cancel a booking after the match has already happened and the points for
it have already been paid out. We're not expecting a perfect answer there, just don't let that case
do something silently wrong.

None of this has existing schema or code to lean on - you'll need to decide how a booking represents
"cancelled," how and when the reward job runs, and how the ledger entries for all of this should
look. That's intentional; it's the same kind of decision you'd be making if this landed on your desk
for real.

Last piece: tests. We want unit tests around the actual points math - the 10% reward calculation,
balance checks, what happens on a refund - and feature tests that hit the real HTTP endpoints, both
the ones you refactored and the new booking ones. `tests/Unit` and `tests/Feature` are already set
up, and `phpunit.xml` is wired so the SQL side runs against an in-memory SQLite database and Mongo
points at a separate `loyalty_task_testing` database, so running your suite won't disturb the dev
data you seeded earlier. You'll still need Mongo reachable locally for the Mongo-backed tests to run
at all.

## Using AI tools

Use whatever you normally would - Claude, Copilot, anything - for any part of this. We're not
trying to catch you typing code from memory, and we're not going to think less of a submission
because AI helped write it. What we do care about is that you understand what you're handing in. In
the follow-up conversation we'll ask you to walk through specific pieces of your submission,
including anywhere you took an AI suggestion and changed it, or decided not to use it at all — so
make sure you could explain any of it cold.

## Time box

You've got **2 days** from getting this to send something back. It's a take-home, so we'd rather you
spend a reasonable, focused chunk of time on it than grind the whole window. If time gets tight,
we'd rather see this prioritized in order: the diagnosis first, then the refactor (pagination
included), then tests for whatever you actually changed, and the booking/reward feature last. A
smaller submission that's well tested beats a complete one that isn't tested at all.

## Submission

Send back whatever's easiest - a git diff, a branch, a zipped copy of the repo — along with the
written diagnosis from the first part. Once we've had a look, we'll set up a short call to talk
through what you built.
