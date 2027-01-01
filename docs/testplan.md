# Test plan
Method: equivalence partitioning and boundary value analysis. Run `php tests/run.php`.

| Unit | Valid | Invalid / boundary | Tests |
|---|---|---|---|
| register, login | password 6+ | 5 characters, taken name, wrong password | GEN-01 |
| add, listRows | all fields, description 500 | blank, 501 | CF-01 to CF-04 |
| savePhoto | PNG/JPEG up to 2 MB | other file type | CF-03, LF-01 |
| classes, events | today or later | yesterday, 30 February, 24:00, Sunday | TT-01, TT-02 |
| bookings, freeSlots | place free | full, unknown time, not owner | SB-01, SB-02 |
| donors, donations | valid group and phone | bad values, repeat, unapproved | BD-01, BD-02 |
| offers, requests | other student's offer | own offer, decided twice | TF-01 |
| act, handle | allowed role | wrong role, missing record, unknown route | all, GEN-02 |
