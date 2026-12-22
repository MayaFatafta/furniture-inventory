# Stock Clerk quick reference

Furniture Inventory and Stock Management System. For Stock Clerks. Keep this page next to the shop computer.

## Signing in and out

* Open the application address your Administrator gave you and sign in with your work email and password.
* After 5 wrong passwords in a row your account is locked for a short time (1 minute at first, longer if it happens
  again, at most 15 minutes). Wait, or ask the Administrator to clear the lock.
* If you do nothing for a while (30 minutes unless the Administrator changed it) you are signed out. Sign in again;
  nothing you already saved is lost.
* Use **Sign out** (bottom of the menu, or in **Menu** on a phone) when you leave the computer.
* Forgot your password? Ask the Administrator to reset it. There is no email reset.

## Your menu

| Menu item | What it is for |
|---|---|
| Dashboard | Your numbers (items below minimum, your open counts and requests, your movements today) and your latest decisions |
| Products | Look up a product, its code and its recorded quantity |
| Movements | **Receive stock**, **Issue stock** and **My recent movements** (tabs at the top) |
| My adjustment requests | **Correction**, **Write-off** and **My requests** (tabs at the top) |
| Low-stock alerts | Every active product that is below its minimum level |
| Submit count | Enter what you counted on the shelf |
| My counts and decisions | Your counts and what the Store Manager decided |

When you open the Dashboard and some products are below minimum, a **Low-stock alert** popup lists them.
**Close** hides it until you next sign in; the alert link stays on the dashboard.

## Everyday tasks

| I want to… | Do this | Good to know |
|---|---|---|
| Record a delivery | Movements → **Receive stock**. Choose the product, enter the quantity, check the date and time, type the delivery note number, **Save receipt**. | Stock goes up by exactly that quantity. |
| Record goods leaving | Movements → **Issue stock**. Choose the product, enter the quantity, type the order number, **Save issue**. | You cannot issue more than the recorded quantity; nothing is saved if you try. |
| Fix a receipt or issue I typed wrongly | Movements → **My recent movements** → **Request correction** on that line. Enter the *correct* quantity, choose the reason code, explain the evidence (for example the delivery note), **Submit correction request**. | Only your own entries. One correction per entry. Stock changes only when a Store Manager approves. The original entry stays visible. |
| Report damaged or lost stock | My adjustment requests → **Write-off**. Choose the product, quantity, **Damaged Goods** or **Lost Stock**, say what happened, **Submit write-off request**. | Not more than the recorded quantity. Stock goes down only if a Store Manager approves. |
| Record a shelf count | **Submit count**. Choose the product, enter the counted quantity, add a note if useful, **Submit count**. | Stock does not change when you submit. The Store Manager reviews the difference. |
| See what the Manager decided | Dashboard (*My latest decisions*), **My counts and decisions**, or My adjustment requests → **My requests**. | The decision and the Manager's reason are shown on each line. |

## What a status means

| Status | Counts | Correction and write-off requests |
|---|---|---|
| Pending | Waiting for the Store Manager | Waiting for the Store Manager |
| Approved | Stock was set to your counted quantity (an Adjustment movement was added if there was a difference) | Stock was changed by the requested amount |
| Rejected | Stock unchanged; read the Manager's reason | Stock unchanged; read the Manager's reason |
| Requires recount | Stock moved after you submitted. Count the product again and submit a **new** count | — |
| Stale | — | Stock moved before the Manager reviewed it. Submit a **new** request if it is still needed |

## If something is refused

| Message says | What to do |
|---|---|
| Quantity must be a positive whole number | Type digits only (no decimals, no minus sign, not 0). |
| … cannot be issued | Check the quantity; the shop does not have that many recorded. |
| The transaction date cannot be in the future | Use today's date and time or earlier. |
| Enter a reason or reference | Type the delivery note, order number or reason (up to 255 characters). |
| Stock can only be moved for an active product | The product is archived; ask the Store Manager. |
| already has a pending or approved correction | That entry has been corrected once; ask the Store Manager. |
| Access denied | That page is for another role. Nothing was changed. Use your menu. |

## Glossary

| Term | Meaning |
|---|---|
| Receipt | Stock coming in (a delivery). Shown as *Incoming* with a **+** change. |
| Issue | Stock going out (a sale or order). Shown as *Outgoing* with a **−** change. |
| Adjustment | A change approved by the Store Manager after a count, correction or write-off. It is always a new, linked entry; old entries are never edited. |
| Movement | Any receipt, issue or adjustment. Each has an entry number such as #42. |
| Recorded quantity | What the system says is on hand now. |
| Counted quantity | What you found on the shelf. |
| Difference | Counted minus recorded. A minus number means fewer were found. |
| Minimum stock level | The level the Store Manager set. Below it the product is *low stock*. |
| Low stock | Recorded quantity is **below** (not equal to) the minimum. |
| Correction | A request to fix one of your own receipts or issues that was typed wrongly (reason code *Data Entry Error*). |
| Write-off | A request to remove damaged or lost stock (reason *Damaged Goods* or *Lost Stock*). |
| Reason code | The fixed reason you choose for a correction or write-off. |
| Requires recount / Stale | Your count or request was based on a quantity that has since changed, so it must be done again. |
| Reference | The delivery note, order number or reason you type with a receipt or issue. |
| Archived product | A product no longer sold. It stays in history but cannot receive or issue stock. |
