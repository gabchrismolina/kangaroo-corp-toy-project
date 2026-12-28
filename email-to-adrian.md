**Subject:** Andy Dovetail's slow customer search: cause and proposed fix

Hi Adrian,

Andy Dovetail has reported that customer search is getting slower as their data grows, and their staff are complaining. I've found the cause and recommend fixing it within the existing MySQL database behind Andy's system. **I need your approval on the approach before I go further.** We have local test versions of the three options, but nothing has changed on Andy's live system.

## The problem

Search runs `LIKE '%term%'` across name, email, phone and company. A normal index can't help with that, so MySQL reads the whole table, usually twice per search: once for the count and once for the results. On a local copy with 1.1 million sample customers and 20 simultaneous searches, the median was 2.5 seconds.

## Options tested

| | Typical search | 20 users (median) | Today's matches found | Main trade-off |
|---|---|---|---|---|
| Today | 893 ms | 2,508 ms | 100% | Slows as data grows |
| **1. Combined MySQL design** | **41 ms** | **162 ms** | **97%** | More indexes and slower saves |
| 2. Single full-text index | 32 ms | 114 ms | 97% | Domain searches take 2.3 s, and phone format still matters |
| 3. Meilisearch | 1.3 ms | 1 ms | 94% (second round) | Another service and a second copy of Andy's customer data |

The Meilisearch match figure comes from a second, smaller round of tests, where option 1 found 92%.

None of these finds text in the middle of a word ("smith" won't find Goldsmith).

## Try it locally

We've prepared a Docker setup that runs all three options side by side. Each has its own MySQL 8.0 database, starting from the same tables and the same 1.1 million sample customers. The only differences are the indexes, columns and settings each option needs, plus the Meilisearch service for option 3. The current search is included too, at http://localhost:8080, so you can compare the options with how it works today. The setup instructions and local addresses are in the project's `README.md`, under "Run it".

Once it's running, try `smith`, `6025675042` and `example.com` in each one to see the differences.

## My recommendation: option 1

I recommend the combined MySQL design, which sends phone numbers, email domains, email addresses and names to separate indexes. It cuts a typical search from 893 ms to 41 ms, which is fast enough to feel instant, and it runs on Andy's existing MySQL database.

Meilisearch is faster still and handles typos, but it adds another service to maintain and a second copy of customer data to keep in sync. If that service went down, staff couldn't search for customers until it was restored, even though the customer data would be safe in MySQL. I'd reconsider it if Andy's team needs typo tolerance or results as they type.

## Risks

- **Deployment:** it rebuilds the customer table in Andy's live database and can block saves. I'd take a backup, rehearse on a production-sized copy and release at a quiet time for their team.
- **Cost:** in testing, saves took about 4 ms instead of 0.6 ms, and storage grew from 145 MB to 490 MB.
- **Work still to do:** searches by the last digits of a phone number, `@example.com` or part of a domain need extra handling. Listing exact matches first also needs designing and testing.
- **Test limits:** I used sample data on my local machine, so results on Andy's system will differ.

## Other bugs I found, with suggested fixes

| Bug | Effect | Suggested fix |
|---|---|---|
| **Delete doesn't delete** (may be intentional) | Shows "Customer deleted successfully", but the customer stays in the list | Confirm the intent first. To keep history, use Laravel soft deletes: customers are hidden but kept. Otherwise, delete the record permanently. Add a test either way |
| **Customers repeat across pages** | The first 10 pages for "smith" show 100 rows but only 79 different customers, so others can be missed | Sort by `created_at`, then `id` |
| **Phone search depends on punctuation** | `6025675042` doesn't find `602.567.5042` | Search a digits-only copy of the number (part of option 1) |
| **`%` or `_` returns every customer** | They're treated as wildcards | Escape them now; option 1 then strips them from word searches |
| **`0` returns every customer** | PHP treats "0" as an empty search | Use `$request->filled('search')`, and update the matching check in the page template |
| **`?search[]=x` causes a server error** | A malformed link shows a 500 page | Validate that `search` is text, with a maximum length |

**Delete may be intentional.** It could have been left this way to preserve historical data. However, the code has no comment explaining it and nothing marks the customer as deleted, so staff see a success message while the customer stays in the list. If keeping history was the aim, soft deletes would do that properly. My draft reply asks Andy what they expect.

I found the delete issue by reading the code and confirmed the others in our local copy of the app. I haven't checked any of them on Andy's live system. The delete, `0` and malformed link bugs are still present in all three test versions.

## Suggested order

1. **Confirm how delete should work, then release that change first.** If it wasn't intentional, Andy's team may believe customers are gone when they aren't, which could be a privacy issue if any asked to be removed. The app keeps no record of past delete attempts, so Andy's team would need to tell us which ones to redo.
2. **Fix the page order, `%`/`_`, `0` and malformed link bugs next.** They're small and don't depend on the search redesign.
3. **Release option 1**, which includes the phone fix, once Andy has answered our questions.

## What I need from you

1. Are you happy with option 1 as our initial plan? My draft reply to Andy outlines it and asks how their team searches, and we'd finalise it after they answer.
2. Can I go ahead with the bug fixes in that order?
3. Do you know whether delete was left this way on purpose, to keep historical data? And are you comfortable with me asking Andy about it? The question is in the same draft, which I'll hold until I hear from you.
4. Which MySQL version and hosting does Andy's system use, and do we have access to change its database settings? Option 1 needs two settings changed and a database restart.

The full report has the diagrams and test results: https://claude.ai/artifact/F1RsqGSQCZXgGFSs97XmtG

Thanks,
Gabriel
