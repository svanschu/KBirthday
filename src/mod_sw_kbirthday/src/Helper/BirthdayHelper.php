<?php
/**
 * @version     sw.build.version
 * @copyright   Copyright (C) 2010 - 2024 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

namespace SchuWeb\Module\Birthday\Site\Helper;

use Joomla\CMS\Cache\Cache;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Date\Date;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\WebAsset\WebAssetItem;
use Joomla\Registry\Registry;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Application\CMSApplicationInterface;


\defined('_JEXEC') or die;

abstract class BirthdayHelper
{

    /**
     * The application instance
     *
     * @var    CMSApplicationInterface
     * @since  3.1.0
     */
    protected $app;

    /**
     * Module parameter
     * 
     * @var     Registry
     * @since  3.1.0
     */
    protected $params;

    /**
     * Database Object
     * 
     * @var     DatabaseDriver
     * @since  3.1.0
     */
    protected $db;

    /**
     * Integration Object
     * 
     * @since  3.1.0
     */
    protected $integration;

    /**
     * Website Time Zone
     * 
     * @var string
     * @since  3.1.0
     */
    protected $soffset;

    /**
     * Time now with the configured Website Time Zone
     * 
     * @var Date
     * @since  3.1.0
     */
    protected $time_now;

    /**
     * @since 1.7.0
     * @param $params
     */
    function __construct($params)
    {
        $this->app    = Factory::getApplication();
        $this->db     = Factory::getContainer()->get(DatabaseInterface::class);
        $this->params = new Registry($params);
        //get the date today
        $config         = $this->app->getConfig();
        $this->soffset  = $config->get('offset');
        $this->time_now = new Date('now', $this->soffset);
    }

    /**
     * Set the helper class for integration
     * 
     * @since   3.1.0
     */
    function setIntegration($integration)
    {
        $this->integration = $integration;
    }

    /**
     * @since 1.6.0
     * @return array  list of users
     */
    private function getBirthdayUser()
    {
        $list = $this->params->get('calcinterval') === 'oneperday' ? $this->getBirthdayDataOfToday() : $this->getBirthdayData();

        foreach ($list ?: [] as $k => $v) {
            //DON'T USE OFFSET! because the birthdate is saved without time 0:00-2h is a day earlier which is wrong!
            $list[$k]['birthdate'] = new Date($v['year'] . '-' . $v['month'] . '-' . $v['day']);
        }

        return $list ?: [];
    }

    /**
     * Is it the birthday of the user? Same calculation as the list, so the list, the forum topic and the mail agree.
     *
     * @param   array  $user  entry of the list of birthdays
     *
     * @return  boolean
     *
     * @since   __BUMP_VERSION__
     */
    protected function isBirthday($user)
    {
        return (int) $user['till'] === 0;
    }

    /**
     * adds the link for the connect param
     * @since 1.7.3
     * @param  $user pass-by-reference
     * @return void
     */
    public abstract function getUserLink(&$user);

    protected function getGraphicDate($date)
    {
        $ret = '<p class="swkb_calendar">'
            . $date->format('j')
            . ' <em>'
            . $date->format('M')
            . '</em></p>';
        return $ret;
    }

    /**
     * Get the subject of/for the forum post
     * @since 1.7.0
     * @param $username
     * @return string subject
     */
    protected function getSubject($username)
    {
        if ($this->params->get('activatelanguage') == 'yes') {
            $lang = $this->params->get('subjectlanguage');
            if (empty ($lang)) {
                $this->app->enqueueMessage(Text::_('SCHUWEB_BIRTHDAY_LANGUAGE_NOSUBJECT'), 'error');
                return null;
            }
            $subject = self::getWantedLangString($lang, 'SCHUWEB_BIRTHDAY_SUBJECT', $username);
        } else {
            $conf    = $this->app->getConfig();
            $subject = self::getWantedLangString($conf->get('language'), 'SCHUWEB_BIRTHDAY_SUBJECT', $username);
        }
        return $subject;
    }

    protected function getMessage($username)
    {
        if ($this->params->get('activatelanguage') == 'yes') {
            $lang = $this->params->get('messagelanguage');
            if (empty ($lang)) {
                $this->app->enqueueMessage(Text::_('SCHUWEB_BIRTHDAY_LANGUAGE_NOMESSAGE'), 'error');
                return;
            }
            $langa = explode(",", $lang);
            foreach ($langa as $value) {
                $value    = trim($value);
                $marray[] = self::getWantedLangString($value, 'SCHUWEB_BIRTHDAY_MESSAGE', $username);
            }
            $message = implode('\n\n', $marray);
        } else {
            $conf    = $this->app->getConfig();
            $message = self::getWantedLangString($conf->get('language'), 'SCHUWEB_BIRTHDAY_MESSAGE', $username);
        }
        return $message;
    }

    /**
     * Get strings for multi language support
     * @since 1.7.0
     * @param $lang the needed language in ISO format xx-XX
     * @param $arg which argument should be trabslated
     * @param $username insert into translated string
     * @return string
     */
    private function getWantedLangString($lang, $arg, $username)
    {
        $exist = file_exists(JPATH_BASE . '/language/' . $lang . '/' . 'mod_sw_kbirthday.ini');
        if ($exist == FALSE) {
            $this->app->enqueueMessage(Text::sprintf('SCHUWEB_BIRTHDAY_LANGUAGE_NOTEXIST', $lang), 'error');
            return null;
        }
        $language = Factory::getContainer()->get(\Joomla\CMS\Language\LanguageFactoryInterface::class)->createLanguage($lang);
        $language->load('mod_sw_kbirthday');
        $string = $language->_($arg);
        $string = sprintf($string, $username);
        return $string;
    }

    /**
     * Add date to sring
     * @param $user pass-by-refernce
     * @return void
     * @since 1.7.0
     */
    private function addDate(&$user)
    {
        $bdate        = $user['birthdate']->format($this->params->get('dateform'), true);
        $user['date'] = Text::sprintf('SCHUWEB_BIRTHDAY_DATE', $bdate);
    }

    /**
     * Add number of days till birthdate and language string
     * @param  $tillstring pass-by-refernce
     * @return void
     * @since 1.6.0
     */
    private function addDaysTill(&$tillstring)
    {
        if (empty ($tillstring['till']) || $tillstring['till'] == 0) {
            if ($this->params->get('todaygraphic') === 'graphic') {
                $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
                $style = '.swkb_today{
					background: url("' . URI::base() . '/media/mod_sw_kbirthday/img/birthday16x16.png") no-repeat center top transparent scroll;
					height: 16px;
					width: 16px;
					display: inline-block;}';
                $wa->addInlineStyle($style);
                $tillstring['day_string'] = '<span class="swkb_today"> </span> ';
            } else
                $tillstring['day_string'] = Text::_('SCHUWEB_BIRTHDAY_TODAY');
        } elseif ($tillstring['till'] == 1)
            $tillstring['day_string'] = Text::sprintf('SCHUWEB_BIRTHDAY_DAY', $tillstring['till']);
        else
            $tillstring['day_string'] = Text::sprintf('SCHUWEB_BIRTHDAY_DAYS', $tillstring['till']);
    }

    /*
     * Get the list of the user who have birthday in next days
     * @since 1.6.0
     * @return Array
     */
    function getUserBirthday($params)
    {
        $list        = self::getBirthdayUser();
        $dage        = $this->params->get('displayage');
        $ddate       = $this->params->get('displaydate');
        $avatar      = $this->params->get('displayavatar');
        $graphicdate = $this->params->get('graphicdate');
        if ($graphicdate === 'graphic') {
            $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
            $wai = new WebAssetItem('schuweb_birthday.calendar.css', 'media/mod_sw_kbirthday/css/calendar.css');
            $wa->registerAndUseStyle($wai);
        }
        $tgraphic = '';
        if ($this->params->get('todaygraphic') === 'graphic')
            $tgraphic = '_GRAPHIC';
        if (!empty ($list)) {
            foreach ($list as $k => $v) {
                if ($this->hideUser($v) === true) {
                    unset($list[$k]);
                } else {
                    $this->addDaysTill($v);
                    $this->getUserLink($v);
                    //Show Avatar?
                    if ($avatar)
                        $list[$k]['avatar'] = $this->integration->getAvatar($v['userid']);
                    //Should we display the age?
                    if ($dage)
                        $v['age'] = Text::sprintf('SCHUWEB_BIRTHDAY_ADD_AGE', $v['age']);
                    else
                        $v['age'] = '';
                    //Should we display the date?
                    $v['date'] = $graphic = '';
                    if ($ddate && $graphicdate === 'text')
                        self::addDate($v);
                    elseif ($ddate && $graphicdate === 'graphic')
                        $graphic = self::getGraphicDate($v['birthdate']);
                    $list[$k]['link'] = $graphic . '<span>' . Text::sprintf('SCHUWEB_BIRTHDAY_HAVEBIRTHDAYIN' . $tgraphic, $v['link'], $v['day_string'], $v['age'], $v['date']) . '</span>';
                }
            }
        }
        return $list;
    }

    private function hideUser($user)
    {
        $hideUser = $this->params->get('hideuser');
        if (!empty ($hideUser)) {
            $users = explode(',', $hideUser);
            $users = $users ? $users : array();

            foreach ($users as $uid) {
                if ($uid == $user['userid']) {
                    return true;
                }
                ;
            }
        }

        if ($this->params->get('includeAll', 1) != 1) {
            $userGroups        = \Joomla\CMS\User\UserHelper::getUserGroups($user['userid']);
            $includeUserGroups = $this->params->get('usergrouplist', array());
            $res               = array_diff($includeUserGroups, $userGroups);

            if (count($includeUserGroups) == count($res)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the information from all users which have birthday in a defined space of time.
     *
     * @return array|null  null if the query failed
     */
    private function getBirthdayData()
    {
        $query     = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('b.username'),
                $this->db->quoteName('b.name'),
                $this->db->quoteName('b.id') . ' AS ' . $this->db->quoteName('userid'),
                $this->db->quoteName('b.email')
            ]);

        $birthdayFields = $this->integration->getBirthdayDatabaseFields();

        $birthdate = 'a.' . $birthdayFields['birthdate'];
        // The date of the website, not CURDATE(): the database can be in another time zone
        $today     = $this->db->quote($this->time_now->format('Y-m-d', true));
        $age       = '(YEAR(' . $today . ') - YEAR(' . $birthdate . ') + (RIGHT(' . $today . ',5)>RIGHT(DATE(' . $birthdate . '),5)))';

        $query->select('YEAR(' . $birthdate . ') AS year')
            ->select('MONTH(' . $birthdate . ') AS month')
            ->select('DAYOFMONTH(' . $birthdate . ') AS day')
            ->select('DATEDIFF(DATE(' . $birthdate . ') + INTERVAL ' . $age . ' YEAR, ' . $today . ') AS till');
        if ($this->params->get('displayage'))
            $query->select($age . ' AS age');
        $query->from($birthdayFields['fromtable'] . ' AS a')
            ->innerJoin('#__users AS b ON a.' . $birthdayFields['userid'] . ' = b.id')
            // No birthdate: NULL, 0000-00-00, 0001-01-01 or 1000-01-01 (default since Kunena 6.4)
            ->where('YEAR(a.' . $birthdayFields['birthdate'] . ') > 1000')
            ->having('till >= 0')
            ->having('till <= ' . $this->params->get('nextxdays'))
            ->order('till');

        if (!empty($birthdayFields['condition'])) {
            $query->where($birthdayFields['condition']);
        }

        // Nobody is born after the registration, see KunenaHelper. Skip the check if the registration date is unknown.
        if (!empty($birthdayFields['beforeRegistration'])) {
            $query->where(
                '(YEAR(b.registerDate) = 0 OR a.' . $birthdayFields['birthdate'] . ' < DATE(b.registerDate))'
            );
        }

        $query->order($this->db->escape($birthdayFields['$order']));
        $this->db->setQuery($query, 0, $this->params->get('limit'));

        try {
            return $this->db->loadAssocList();
        } catch (\RuntimeException $e) {
            Log::add('Can\'t load user birthdates! ' . $e->getMessage(), Log::ERROR, 'mod_sw_kbirthday');
        }

        return null;
    }

    /**
     * The birthdays calculated once per day. Every set of module options has its own entry in the Joomla cache, with the
     * day it was calculated for.
     *
     * @return array|null  null if the birthdays can't be loaded
     *
     * @since  __BUMP_VERSION__
     */
    private function getBirthdayDataOfToday()
    {
        $today   = $this->time_now->format('Y-m-d', true);
        $options = [];

        foreach (['integration', 'connection', 'k20integration', 'swkbcbfield', 'nextxdays', 'limit', 'displayage'] as $name) {
            $options[$name] = $this->params->get($name);
        }

        $id    = md5(json_encode($options));
        $cache = new Cache(['defaultgroup' => 'mod_sw_kbirthday', 'caching' => true, 'lifetime' => 1440]);

        try {
            $entry = json_decode((string) $cache->get($id), true);

            if (isset($entry['day'], $entry['birthdays']) && $entry['day'] === $today) {
                return $entry['birthdays'];
            }
        } catch (\Throwable $e) {
            Log::add('The list of birthdays can\'t be read from the cache: ' . $e->getMessage(), Log::WARNING, 'mod_sw_kbirthday');
        }

        $birthdays = $this->getBirthdayData();

        // Don't keep a failed query for the whole day
        if ($birthdays !== null) {
            try {
                $cache->store(json_encode(['day' => $today, 'birthdays' => $birthdays]), $id);
            } catch (\Throwable $e) {
                Log::add('The list of birthdays can\'t be cached: ' . $e->getMessage(), Log::WARNING, 'mod_sw_kbirthday');
            }
        }

        return $birthdays;
    }
}
