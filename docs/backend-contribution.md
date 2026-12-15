# Backend contribution · Chapters 3 and 4

## Chapter 3 · Design

The database uses five tables. A user can place multiple orders. An order contains multiple order items, with each item referring to a product. The item stores the quantity, name and price at the time of purchase, allowing historical receipts to remain accurate after product information changes. A separate contact message table supports the planned customer enquiry page.

The account page offers registration and sign-in. A customer who reaches checkout while signed out is directed to sign-in and returned to checkout after authentication. The checkout view presents quantities, subtotals and the total before requesting the recipient and delivery address. The administrator view combines a product form with an inventory table and provides actions for editing or archiving a product.

## Chapter 4 · Implementation

The PHP application connects to MySQL through PDO. Prepared statements handle user-provided values, form input is validated on the server, and dynamic text is escaped before rendering. Registration hashes passwords, and sign-in regenerates the session identifier after successful verification. State-changing forms require CSRF tokens. Product administration checks the current account role against the database.

Checkout derives prices from the database and checks for changes to the cart or prices after the customer viewed the total. The transaction locks the product rows, validates availability, inserts the order and its item records, and updates stock. A failed transaction is rolled back. Product removal from the storefront is implemented by archiving, preserving existing order references.

Insert the final desktop wireframes for Account, Admin Products and Checkout after the group adopts the shared navigation and style guide.
