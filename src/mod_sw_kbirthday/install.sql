-- @version     sw.build.version
-- @copyright   Copyright (C) 2010 - 2024 Sven Schultschik. All rights reserved
-- @license     GPL-3.0-or-later
-- @author      Sven Schultschik (extensions@schultschik.de)
-- @link        extensions.schultschik.de


CREATE TABLE IF NOT EXISTS `#__sw_kbirthday` (
  `uid` int(11) NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `uid` (`uid`)
);

-- @since 1.9.0
CREATE TABLE IF NOT EXISTS `#__schuweb_birthday_message` (
  `userid` int(11) NOT NULL DEFAULT '0',
  `topicid` int(11) NOT NULL,
  PRIMARY KEY (`userid`)
);
