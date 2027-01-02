-- Removes the dev test data of dev/fixture.sql (ids 9000-9099) and everything the module created from it.

DELETE m FROM jos_kunena_messages_text m JOIN jos_kunena_messages p ON p.id = m.mesid WHERE p.catid BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_messages        WHERE catid BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_topics          WHERE category_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_user_categories WHERE category_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_aliases         WHERE type = 'catid' AND item BETWEEN '9000' AND '9099';
DELETE FROM jos_kunena_categories      WHERE id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_user_topics     WHERE user_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_users           WHERE userid BETWEEN 9000 AND 9099;

DELETE FROM jos_modules_menu WHERE moduleid BETWEEN 9000 AND 9099;
DELETE FROM jos_modules      WHERE id BETWEEN 9000 AND 9099;

DELETE FROM jos_user_usergroup_map WHERE user_id BETWEEN 9000 AND 9099;
DELETE FROM jos_users              WHERE id BETWEEN 9000 AND 9099;

-- Module state: thread/mail bookkeeping ("once per day" is in the Joomla cache: php cli/joomla.php cache:clean)
DELETE FROM jos_schuweb_birthday_message WHERE userid BETWEEN 9000 AND 9099;
DELETE FROM jos_sw_kbirthday             WHERE uid BETWEEN 9000 AND 9099;
