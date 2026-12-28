# Customer CRM: search performance

A Laravel 12 app for managing customers. Its search slows down as the customer list grows, because every search reads every record. This repository runs the current search and three faster approaches side by side, each with the same 1,116,001 sample customers.

**Recommendation:** We recommend Approach 1, the combined MySQL design, because it cuts a typical search from 893 ms to 41 ms using Andy's existing MySQL database, with no second copy of customer data to keep in sync and no extra service that would stop staff searching if it went down. See the [full report](https://claude.ai/artifact/F1RsqGSQCZXgGFSs97XmtG) for the details.

## Run it

You need Docker, with about 5 GB of memory free for it.

```sh
./docker/setup-env.sh          # first time only: creates random local passwords in .env
docker compose up -d --build
```

| Approach | Address |
|---|---|
| Current search | http://localhost:8080 |
| 1. Combined MySQL design | http://localhost:8081 |
| 2. Full-text word index | http://localhost:8082 |
| 3. Meilisearch | http://localhost:8083 |

The first start creates the databases, loads the customers and builds the search indexes, so it takes a few minutes. The sites open once that's done. Later starts take seconds and keep your data.

To watch the data load:

```sh
docker compose logs -f
```

To remove everything, including the data:

```sh
docker compose down -v
```

## How the approaches compare

| | Current search | 1. Combined MySQL | 2. Full-text index | 3. Meilisearch |
|---|---|---|---|---|
| Typical search | 893 ms | 41 ms | 32 ms | 1.3 ms |
| 20 users at once (median) | 2,508 ms | 162 ms | 114 ms | 1 ms |
| Email domain, such as `example.com` | Slow | Fast | Slow | Fast |
| Phone number in any format | No | Yes, from the start | No | Yes |
| Finds Goldsmith for "smith" | Yes | No | No | No |
| Extra service to run | No | No | No | Yes |

These are database search timings from a local Mac with MySQL 8.0 in Docker, for comparison only. They don't include page loading.

## Where the code is

| Path | What it does |
|---|---|
| `app/Search/CustomerSearch.php` | The original search and all three approaches |
| `config/search.php` | Picks one with `CUSTOMER_SEARCH_DRIVER`; the default is the original search |
| `database/approaches/` | Database changes for Approaches 1 and 2 |
| `config/scout.php` | Meilisearch settings for Approach 3 |
| `database/seeders/` | Loads the customers from `mock-db-fake-data.zip` |

## Known issues

- The Delete button shows a success message, but the customer stays in the list. This may be intentional, to keep historical data, so we're confirming with the customer before changing it.

## Draft emails

Select an email to read it in full.

<details>
<summary><strong>To Andy Dovetail:</strong> reply about the slow search, with questions for their team</summary>

Source: [email-to-andy.md](email-to-andy.md)

**Subject:** Slow customer search: our initial plan and a few questions

Hi Andy,

Thanks for letting me know, and I'm sorry this is frustrating your team. I'm glad you're enjoying the app otherwise.

We've found the cause and prepared an initial plan to fix it. **Before we finalise it, we'd like your answers to the questions below**, so the new search suits the way your team works.

#### What's causing it

Each search currently checks every customer record one by one, so it gets slower as you add customers. Your staff aren't doing anything wrong.

#### Our initial plan

We'd change how the app looks customers up, a bit like adding an index to the back of a book. In our tests with about 1.1 million sample customers, a typical search was around 11 times faster.

#### Questions for you

1. **Does your team ever search for the middle of a word?** With our plan, "Smith" would find Smith and Smithson, but not Goldsmith.
2. **Is it OK if searching a full name returns more people?** "John Smith" could also bring up a John who works at a company called Smith. We'd aim to list exact matches first.
3. **What does your team usually search by?** For example, name, phone, email or company.
4. **Roughly how many staff search at the same time?**
5. **When are your quietest times?** The search update may briefly stop staff saving changes.
6. **What should happen when your team deletes a customer?** At the moment the app says the customer was deleted, but they stay in the list. This may have been intended, to keep your historical data. Would you like deleted customers to be:
    - hidden from the list and search, but kept for your records, or
    - removed permanently?

#### Other issues we found

We also found some other issues:

- **Some customers can be missed in search results.** The same customer can appear on more than one page, while another doesn't appear at all.
- **Phone searches depend on how the number is typed.** We'll make them work with or without dashes, dots and spaces.
- **A few unusual searches don't work properly.** For example, searching for just "0" or "%" lists every customer.

Once I have your answers, we'll finalise the plan and I'll send you the dates. If it's easier to talk it through, I'm happy to arrange a call.

Kind regards,
Gabriel

</details>

<details>
<summary><strong>To Adrian, CTO of Vokke:</strong> the problem, the options and the recommended solution</summary>

Source: [email-to-adrian.md](email-to-adrian.md)

**Subject:** Andy Dovetail's slow customer search: cause and proposed fix

Hi Adrian,

Andy Dovetail has reported that customer search is getting slower as their data grows, and their staff are complaining. I've found the cause and recommend fixing it within the existing MySQL database behind Andy's system. **I need your approval on the approach before I go further.** We have local test versions of the three options, but nothing has changed on Andy's live system.

#### The problem

Search runs `LIKE '%term%'` across name, email, phone and company. A normal index can't help with that, so MySQL reads the whole table, usually twice per search: once for the count and once for the results. On a local copy with 1.1 million sample customers and 20 simultaneous searches, the median was 2.5 seconds.

#### Options tested

| | Typical search | 20 users (median) | Today's matches found | Main trade-off |
|---|---|---|---|---|
| Today | 893 ms | 2,508 ms | 100% | Slows as data grows |
| **1. Combined MySQL design** | **41 ms** | **162 ms** | **97%** | More indexes and slower saves |
| 2. Single full-text index | 32 ms | 114 ms | 97% | Domain searches take 2.3 s, and phone format still matters |
| 3. Meilisearch | 1.3 ms | 1 ms | 94% (second round) | Another service and a second copy of Andy's customer data |

The Meilisearch match figure comes from a second, smaller round of tests, where option 1 found 92%.

None of these finds text in the middle of a word ("smith" won't find Goldsmith).

#### Try it locally

We've prepared a Docker setup that runs all three options side by side. Each has its own MySQL 8.0 database, starting from the same tables and the same 1.1 million sample customers. The only differences are the indexes, columns and settings each option needs, plus the Meilisearch service for option 3. The current search is included too, at http://localhost:8080, so you can compare the options with how it works today. The setup instructions and local addresses are in the project's `README.md`, under "Run it".

Once it's running, try `smith`, `6025675042` and `example.com` in each one to see the differences.

#### My recommendation: option 1

I recommend the combined MySQL design, which sends phone numbers, email domains, email addresses and names to separate indexes. It cuts a typical search from 893 ms to 41 ms, which is fast enough to feel instant, and it runs on Andy's existing MySQL database.

Meilisearch is faster still and handles typos, but it adds another service to maintain and a second copy of customer data to keep in sync. If that service went down, staff couldn't search for customers until it was restored, even though the customer data would be safe in MySQL. I'd reconsider it if Andy's team needs typo tolerance or results as they type.

#### Risks

- **Deployment:** it rebuilds the customer table in Andy's live database and can block saves. I'd take a backup, rehearse on a production-sized copy and release at a quiet time for their team.
- **Cost:** in testing, saves took about 4 ms instead of 0.6 ms, and storage grew from 145 MB to 490 MB.
- **Work still to do:** searches by the last digits of a phone number, `@example.com` or part of a domain need extra handling. Listing exact matches first also needs designing and testing.
- **Test limits:** I used sample data on my local machine, so results on Andy's system will differ.

#### Other bugs I found, with suggested fixes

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

#### Suggested order

1. **Confirm how delete should work, then release that change first.** If it wasn't intentional, Andy's team may believe customers are gone when they aren't, which could be a privacy issue if any asked to be removed. The app keeps no record of past delete attempts, so Andy's team would need to tell us which ones to redo.
2. **Fix the page order, `%`/`_`, `0` and malformed link bugs next.** They're small and don't depend on the search redesign.
3. **Release option 1**, which includes the phone fix, once Andy has answered our questions.

#### What I need from you

1. Are you happy with option 1 as our initial plan? My draft reply to Andy outlines it and asks how their team searches, and we'd finalise it after they answer.
2. Can I go ahead with the bug fixes in that order?
3. Do you know whether delete was left this way on purpose, to keep historical data? And are you comfortable with me asking Andy about it? The question is in the same draft, which I'll hold until I hear from you.
4. Which MySQL version and hosting does Andy's system use, and do we have access to change its database settings? Option 1 needs two settings changed and a database restart.

The full report has the diagrams and test results: https://claude.ai/artifact/F1RsqGSQCZXgGFSs97XmtG

Thanks,
Gabriel

</details>

## Tools used

- Orca Dev
- MySQL Workbench
- Docker
- Claude

## AI commands from the ground up

The prompts used in this project, in order:

1. Scan and analyze filesystem; no codebase changes at this stage.
2. Setup, build, migrate and implement seeder on a Docker environment.
3. Identify the root cause and solution for the following issue: `Customer search response time increases as the number of records increases`
4. Lay out at least three viable solutions to the problem and recommend the most suitable one.
5. Benchmark those solutions.
6. Build and apply those solutions on separate Docker instances for testing.
7. Draft an email to the following recipients:
    - One email you would send to Andy Dovetail, answering his email.
    - One email you would send to Adrian, the CTO of Vokke, outlining what the problem was, what the potential solutions are, your proposed choice of a solution, as well as anything else you think is important.
8. Update the root README.md with the solutions benchmark, recommended most suitable solution, Docker setup instructions, and the reference artifact.
9. Scan through the filesystem and remove sensitive information such as API keys, tokens and database access.
10. Exclude the .env file, build directories, node_modules, vendor, and other generated files, dependencies, and sensitive configuration files.
11. Commit and push.
