# Read the inventory code in 10 minutes

This edition includes Revision 3. The clerk can page through older movements. Settings validates each time zone once per request. The test script checks export times. Earlier SDD screenshots and timings describe the earlier build.

## Follow one receipt

Imagine the shop has 10 chairs. A clerk receives 3 more. Start with these files in order. Open each file in your editor and search for the word in backticks.

1. **public/index.php** — Find `'receive'`. This line tells PHP which controller should run and which role may use the page. PHP checks the role before calling the method.
2. **app/controllers/StockController.php** — Find `receive()`. It passes `Incoming` to the shared form. The same form handles an issue by passing `Outgoing`.
3. **app/views/clerk/movement_form.php** — Find `name="quantity"`. The clerk types 3 here. The selected product has a database ID. The visible product name helps the clerk choose the right chair.
4. **app/controllers/StockController.php** — Find `is_post()`. On a normal page visit this is false. After the clerk submits the form it is true. PHP reads the quantity from the form and the clerk ID from the signed-in account.
5. **app/models/StockService.php** — Find `record(`. The service checks that 3 is a positive whole number. It locks the product row while calculating the new balance. This prevents two people changing the same balance at the same time.
6. **app/models/StockService.php** — Find `apply(`. The INSERT records a movement of +3. The UPDATE changes the balance to 13 and increases the stock revision. That revision helps the manager spot a count that has gone out of date.
7. **app/core/Database.php** — Find `transaction(`. If the steps succeed, commit saves them together. If a step fails, rollback undoes the unfinished work.

Now trace an issue of 4 chairs starting from 13. The clerk enters 4. The service uses -4. The balance becomes 9. What happens if the clerk asks for 10 next? Look for the check against zero in StockService.

## Read the PHP

| Code | Meaning |
|---|---|
| `$quantity` | A variable holding one value. |
| `$product['current_quantity']` | Read one field from the product row. |
| `(int)` | Convert a value to an integer. |
| `===` | Check both value and type. |
| `$a ?? $b` | Use the first value if present and non-null. Otherwise use the second. |
| `foreach` | Repeat the same steps for each item, such as each product in a menu. |
| `StockService::record(...)` | Call a method belonging to a class. |
| `$statement->execute(...)` | Ask a prepared database statement to run with supplied values. |
| `e(...)` | Escape text before displaying it in HTML. |
| `throw` and `catch` | Stop an invalid operation and handle the error. |

## Where to look next

- Products, search and low stock — app/models/ProductModel.php. Check how quantity equal to the minimum is treated.
- Physical counts — app/models/CountService.php. Compare submit with decide. If the recorded quantity is 10 and the clerk counts 8, the difference is -2. Stock stays at 10 until an eligible approval.
- Corrections and write-offs — app/models/RequestService.php. Correcting a receipt of 5 to 7 adds 2. Correcting an issue of 5 to 7 subtracts 2.
- Reports — app/models/ReportService.php. Follow the movement filters into the CSV output.
- Staff and access — app/core/Auth.php and app/controllers/AdminController.php. The server checks permissions even if someone enters a page address directly.

## Working safely

Use one copy at a time. Keep the supplied folder structure. Opening a second folder does not create a separate database. Check config/config.php before running anything. The existing schema import and test scripts reset the named database. Use only an isolated test database for those operations. No schema import is needed for these readability edits.

The SDD is unchanged. Its routes, roles, tables and class structure still guide the code. Variable names and line numbers may differ from earlier screenshots. Historical results bundled with the source describe earlier runs. The separate beginner checks file records the PHP checks run on this copy.
