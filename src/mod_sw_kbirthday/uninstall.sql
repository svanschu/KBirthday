-- @version     sw.build.version
-- @copyright   Copyright (C) 2010 - 2024 Sven Schultschik. All rights reserved
-- @license     GPL-3.0-or-later
-- @author      Sven Schultschik (extensions@schultschik.de)
-- @link        extensions.schultschik.de

DROP TABLE #__sw_kbirthday;

-- @since 1.9.0
DROP TABLE #__schuweb_birthday_message;

-- cache of versions before __BUMP_VERSION__
DROP TABLE IF EXISTS #__schuweb_birthday;
