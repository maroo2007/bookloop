# Open questions

From spec Section 22, with what the build does until the team decides:

1. **University email domain.** Set to `ecu.edu.eg` in `config/config.example.php` (change `UNIVERSITY_EMAIL_DOMAIN`). The home page and register page say "ECU"; change those words too if the domain changes.
2. **SMTP account.** Not configured: emails go to `storage/mail.log`. Fill the SMTP settings in `config/config.php` for real email.
3. **Suggested price rule (14.3).** Built as proposed: average price of Listed or Sold books with the same course code and edition, else 200 EGP; × 1.0 / 0.8 / 0.6 / 0.4 for New / Good / Fair / Poor; rounded to 5; max 2,000.
4. **Design reference.** Built from the team's screen recording of aardvarkbookclub.com (look and motion only; no text, images, logo or fonts copied). The study notes are kept outside this repo.
5. **Module owners.** Not known yet: add them to the README "Team" section and use them for commits.

New ones:

6. **Pickup hours.** The hold dialog offers every 30-minute slot in the next 48 hours, including night times. Should pickups be limited to campus hours (for example 08:00 to 20:00)?
7. **Admin unblock.** The spec only asks for Block. Should the admin also be able to unblock a user?
8. **Relist edition.** On relist, title, author, edition and course code are locked (P6). If the buyer's copy is a different printing, should edition stay editable?
