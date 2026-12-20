-- Removes the CB profiles of the fixture users (the cb_birthday field itself stays).
DELETE FROM jos_comprofiler WHERE id BETWEEN 9000 AND 9099;
