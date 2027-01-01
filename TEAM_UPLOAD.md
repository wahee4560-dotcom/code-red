# How each member uploads their test file (one shared repository)
Leader once: create the repository, upload the project, then Settings > Collaborators: add all members and iacobcl.
Each member, from their OWN GitHub account:
1. Accept the invitation (email or github.com/notifications).
2. Open the repository, click the branch box (main), type `test-yourname`, click Create branch.
3. Open the `tests` folder > Add file > Upload files > drop your one test file.
4. Message: `Add <module> tests (<test IDs>)`, then Commit changes.
5. Click "Compare & pull request" > Create pull request. Ask another member to review, then Merge.

| Member | File | Module |
|---|---|---|
| Wahee Saif | tests/test_campus_fix.php | Campus Fix |
| Eman | tests/test_lost_found.php | Lost and Found |
| Haleema Umar | tests/test_timetable.php | Timetable and Events |
| Aliza Kashif | tests/test_booking.php | Slot Booking |
| Aleeza | tests/test_blood.php | Blood Donation |
| Hafsa | tests/test_tutor.php | Tutor Finder |

Before uploading: run `php tests/run.php`, read your file, and be ready to explain each line.
