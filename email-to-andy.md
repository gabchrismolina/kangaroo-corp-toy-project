**Subject:** Slow customer search: our initial plan and a few questions

Hi Andy,

Thanks for letting me know, and I'm sorry this is frustrating your team. I'm glad you're enjoying the app otherwise.

We've found the cause and prepared an initial plan to fix it. **Before we finalise it, we'd like your answers to the questions below**, so the new search suits the way your team works.

## What's causing it

Each search currently checks every customer record one by one, so it gets slower as you add customers. Your staff aren't doing anything wrong.

## Our initial plan

We'd change how the app looks customers up, a bit like adding an index to the back of a book. In our tests with about 1.1 million sample customers, a typical search was around 11 times faster.

## Questions for you

1. **Does your team ever search for the middle of a word?** With our plan, "Smith" would find Smith and Smithson, but not Goldsmith.
2. **Is it OK if searching a full name returns more people?** "John Smith" could also bring up a John who works at a company called Smith. We'd aim to list exact matches first.
3. **What does your team usually search by?** For example, name, phone, email or company.
4. **Roughly how many staff search at the same time?**
5. **When are your quietest times?** The search update may briefly stop staff saving changes.
6. **What should happen when your team deletes a customer?** At the moment the app says the customer was deleted, but they stay in the list. This may have been intended, to keep your historical data. Would you like deleted customers to be:
    - hidden from the list and search, but kept for your records, or
    - removed permanently?

## Other issues we found

We also found some other issues:

- **Some customers can be missed in search results.** The same customer can appear on more than one page, while another doesn't appear at all.
- **Phone searches depend on how the number is typed.** We'll make them work with or without dashes, dots and spaces.
- **A few unusual searches don't work properly.** For example, searching for just "0" or "%" lists every customer.

Once I have your answers, we'll finalise the plan and I'll send you the dates. If it's easier to talk it through, I'm happy to arrange a call.

Kind regards,
Gabriel
