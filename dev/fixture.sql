-- Dev test data for SchuWeb Birthday (ids 9000-9099). Apply with dev/fixture.sh, which runs cleanup.sql first.
-- Birthdays are relative to CURDATE(), so re-apply the fixture on another day.
-- Table prefix is jos_ (the dev sites are installed with it). CB part: dev/fixture-cb.sql.

-- Users (group Registered = 2). Password is empty: they can't log in, they only provide birthdays.
INSERT INTO jos_users (id, name, username, email, password, block, registerDate, params) VALUES
 (9000, 'Birthday Bot',        'bdbot',     'bdbot@example.test',     '', 0, NOW(), '{}'),
 (9001, 'Anna Today',          'anna',      'anna@example.test',      '', 0, NOW(), '{}'),
 (9002, 'Ben Tomorrow',        'ben',       'ben@example.test',       '', 0, NOW(), '{}'),
 (9003, 'Clara In5Days',       'clara',     'clara@example.test',     '', 0, NOW(), '{}'),
 (9004, 'David In20Days',      'david',     'david@example.test',     '', 0, NOW(), '{}'),
 (9005, 'Eva Yesterday',       'eva',       'eva@example.test',       '', 0, NOW(), '{}'),
 (9006, 'Felix LeapDay',       'felix',     'felix@example.test',     '', 0, NOW(), '{}'),
 (9007, 'Grete NoBirthdate',   'grete',     'grete@example.test',     '', 0, NOW(), '{}'),
 (9008, 'Hans <i>Html</i>',    'hans',      'hans@example.test',      '', 0, NOW(), '{}'),
 (9009, 'Ida Hidden',          'ida',       'ida@example.test',       '', 0, NOW(), '{}'),
 (9010, 'Jan EmptyProfile',    'jan',       'jan@example.test',       '', 0, NOW(), '{}'),
 (9011, 'Kim OldEmptyProfile', 'kim',       'kim@example.test',       '', 0, NOW() - INTERVAL 9 YEAR, '{}'),
 (9012, 'Leo NoRegisterDate',  'leo',       'leo@example.test',       '', 0, '0000-00-00 00:00:00', '{}');

INSERT INTO jos_user_usergroup_map (user_id, group_id)
SELECT id, 2 FROM jos_users WHERE id BETWEEN 9000 AND 9012;

-- Kunena profiles. Grete and the bot get no birthdate: Kunena 6/7 stores the column default 1000-01-01.
INSERT INTO jos_kunena_users (userid, birthdate) VALUES
 (9000, DEFAULT),
 (9001, CURDATE() - INTERVAL 30 YEAR),                      -- today, turns 30
 (9002, CURDATE() + INTERVAL 1 DAY - INTERVAL 25 YEAR),     -- tomorrow
 (9003, CURDATE() + INTERVAL 5 DAY - INTERVAL 40 YEAR),     -- in 5 days
 (9004, CURDATE() + INTERVAL 20 DAY - INTERVAL 35 YEAR),    -- in 20 days (only with nextxdays >= 20)
 (9005, CURDATE() - INTERVAL 1 DAY - INTERVAL 28 YEAR),     -- yesterday: must not be listed
 (9006, '1992-02-29'),                                       -- leap day
 (9007, DEFAULT),                                            -- no birthdate: must not be listed
 (9008, CURDATE() + INTERVAL 2 DAY - INTERVAL 50 YEAR),     -- HTML in the name: must be escaped
 (9009, CURDATE() + INTERVAL 3 DAY - INTERVAL 20 YEAR),     -- hidden via the module option "hideuser"
 (9010, CURDATE()),                                          -- Kunena stores today for a profile saved without birthdate: must not be listed
 (9011, CURDATE() + INTERVAL 1 DAY - INTERVAL 7 YEAR),      -- same, but saved 7 years ago: must not be listed
 (9012, CURDATE() + INTERVAL 4 DAY - INTERVAL 33 YEAR);     -- unknown registration date: must be listed

-- Kunena section + category for the "forum thread" connection (bcatid 9001, bot 9000)
INSERT INTO jos_kunena_categories
 (id, parentid, name, alias, icon, description, headerdesc, topictemplate, class_sfx, params, published, ordering, access)
VALUES
 (9000, 0,    'Birthday test section', 'birthday-test-section', '', '', '', '', '', '{}', 1, 1, 1),
 (9001, 9000, 'Birthdays',             'birthdays',             '', '', '', '', '', '{}', 1, 1, 1);
INSERT INTO jos_kunena_aliases (alias, type, item, state) VALUES
 ('birthday-test-section', 'catid', '9000', 1),
 ('birthdays',             'catid', '9001', 1);

-- Module instances on the Cassiopeia position sidebar-right, all pages.
-- 9000: Kunena integration, plain names, 30 days, published.
-- 9001: Kunena integration, connection "forum thread" (creates a topic for today's birthday on page view), unpublished.
-- 9002: like 9000 but "calculate once per day", unpublished.
INSERT INTO jos_modules (id, title, content, ordering, position, published, module, access, showtitle, params, client_id, language) VALUES
 (9000, 'Birthday test: Kunena, default', '', 1, 'sidebar-right', 1, 'mod_sw_kbirthday', 1, 1,
  '{"integration":"Kunena","connection":"Default","layout":"_:default","nextxdays":"30","limit":"20","displayage":"1","calcinterval":"eachtime","displayavatar":"0","displaydate":"1","graphicdate":"text","dateform":"d.m.Y","todaygraphic":"text","hideuser":"9009","includeAll":"1","cache":"0","cache_time":"900","cachemode":"static"}',
  0, '*'),
 (9001, 'Birthday test: Kunena, forum thread', '', 2, 'sidebar-right', 0, 'mod_sw_kbirthday', 1, 1,
  '{"integration":"Kunena","connection":"Kunena","k20integration":"forum","bcatid":"9001","swkbotid":"9000","layout":"_:default","nextxdays":"30","limit":"20","displayage":"1","calcinterval":"eachtime","displayavatar":"0","displaydate":"0","graphicdate":"text","dateform":"d.m.Y","todaygraphic":"text","hideuser":"9009","includeAll":"1","activatelanguage":"no","cache":"0","cache_time":"900","cachemode":"static"}',
  0, '*'),
 (9002, 'Birthday test: Kunena, once per day', '', 3, 'sidebar-right', 0, 'mod_sw_kbirthday', 1, 1,
  '{"integration":"Kunena","connection":"Default","layout":"_:default","nextxdays":"30","limit":"20","displayage":"1","calcinterval":"oneperday","displayavatar":"0","displaydate":"1","graphicdate":"text","dateform":"d.m.Y","todaygraphic":"text","hideuser":"9009","includeAll":"1","cache":"0","cache_time":"900","cachemode":"static"}',
  0, '*');
INSERT INTO jos_modules_menu (moduleid, menuid) VALUES (9000, 0), (9001, 0), (9002, 0);
