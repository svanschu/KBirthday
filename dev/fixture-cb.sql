-- Community Builder part of the dev test data (applied by dev/fixture.sh only if CB is installed).
-- Creates the date field cb_birthday once, gives the fixture users the same birthdates as in Kunena
-- and adds module 9003 (CB integration, profile links).

ALTER TABLE jos_comprofiler ADD COLUMN IF NOT EXISTS cb_birthday DATE NULL DEFAULT NULL;

INSERT INTO jos_comprofiler_fields
 (name, tablecolumns, `table`, title, description, type, required, tabid, ordering, published,
  registration, edit, profile, readonly, searchable, calculated, sys, pluginid, params)
SELECT 'cb_birthday', 'cb_birthday', '#__comprofiler', 'Birthday', '', 'date', 0, 11, 99, 1,
       1, 1, 1, 0, 1, 0, 0, 1, ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM jos_comprofiler_fields WHERE name = 'cb_birthday');

-- CB profiles of the fixture users (CB creates them only on its own user sync)
INSERT INTO jos_comprofiler (id, user_id, approved, confirmed, cb_birthday)
SELECT u.id, u.id, 1, 1, NULLIF(k.birthdate, '1000-01-01')
FROM jos_users u JOIN jos_kunena_users k ON k.userid = u.id
WHERE u.id BETWEEN 9000 AND 9099;

INSERT INTO jos_modules (id, title, content, ordering, position, published, module, access, showtitle, params, client_id, language) VALUES
 (9003, 'Birthday test: CB, profile link', '', 4, 'sidebar-right', 1, 'mod_sw_kbirthday', 1, 1,
  '{"integration":"Comprofiler","swkbcbfield":"cb_birthday","connection":"Profil","layout":"_:default","nextxdays":"30","limit":"20","displayage":"1","calcinterval":"eachtime","displayavatar":"0","displaydate":"1","graphicdate":"text","dateform":"d.m.Y","todaygraphic":"text","hideuser":"9009","includeAll":"1","cache":"0","cache_time":"900","cachemode":"static"}',
  0, '*');
INSERT INTO jos_modules_menu (moduleid, menuid) VALUES (9003, 0);
