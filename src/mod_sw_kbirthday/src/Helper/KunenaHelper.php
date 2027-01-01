<?php
/**
 * @version     sw.build.version
 * @copyright   Copyright (C) 2010 - 2024 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */
namespace SchuWeb\Module\Birthday\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Date\Date;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\User\KunenaUserHelper;
use Kunena\Forum\Libraries\Forum\KunenaForum;
use Kunena\Forum\Libraries\Forum\Category\KunenaCategoryHelper;
use Kunena\Forum\Libraries\Forum\Topic\KunenaTopicHelper;

\defined('_JEXEC') or die;

class KunenaHelper extends BirthdayHelper
{
    /**
     * adds the link for the connect param
     * @since 1.7.3
     * @param  $user pass-by-reference
     * @return void
     */
    public function getUserLink(& $user)
    {
        $fail = false;

        if (!KunenaForum::enabled() || !KunenaForum::isCompatible('6.0')) {
            // Kunena is not installed or enabled
            $fail = true;
        }

        $user['link'] = '';

        $integration = $this->params->get('integration');
        if ( !($integration == 'jomsocial' || $integration == 'comprofiler' || $fail )) {
            $username = KunenaFactory::getUser($user['userid'])->getName();

            if (($user['birthdate']->format('z') + $user['correction']) == $this->time_now->format('z')) {
                
                $query = $this->db->getQuery(true);
                $query->select('a.topicid, b.first_post_time AS year, b.category_id AS catid')
                    ->from('#__schuweb_birthday_message AS a')
                    ->leftJoin('#__kunena_topics AS b ON b.id = a.topicid')
                    ->where("a.userid=" . $this->db->escape($user['userid']));
                $this->db->setQuery($query, 0, 1);
                $post = $this->db->loadAssoc();
                $catid = $this->params->get('bcatid');

                if (!empty($post))
                    $postyear = new Date($post['year'], $this->soffset);

                if (empty($post) && !empty($catid) ||
                    !empty($post) && !empty($catid) && $postyear->format('Y', true) < $this->time_now->format('Y', true)
                ) {
                    if (!empty($post)) {
                        $query = $this->db->getQuery(true);
                        $query->delete('#__schuweb_birthday_message')
                            ->where('userid=' . $this->db->escape($user['userid']))
                            ->where('topicid=' . $this->db->escape($post['topicid']));
                        $this->db->setQuery($query);
                        $this->db->execute();
                    }

                    $botid = $this->db->escape($this->params->get('swkbotid'));
                    $message = $this->db->escape(self::getMessage($username));
                    $subject = $this->db->escape(self::getSubject($username));

                    if (empty($message) || empty($subject)){
                    	Factory::$application->enqueueMessage("Message and or subject are empty. Are the language files for KBirthday installed proberly?", 'error');
                    	return;
                    }

                    if ($botid != 0) {
                        $_user = KunenaUserHelper::get($botid);
                        $fields = array(
                            'name' => $_user->getName(''),
                            'email' => null,
                            'subject' => $subject,
                            'message' => str_replace('\n', "\n", html_entity_decode($message, ENT_COMPAT, 'UTF-8')),
                            'icon_id' => 0,
                            'tags' => null,
                            'mytags' => null,
                            'subscribe' => 0,
                        );

                        $safefields = array (
                            'category_id' => (int)$catid
                        );

                        $topic   = null;
                        $message = null;

                        // A failing thread must never break the page the module is shown on
                        try {
                            $category = KunenaCategoryHelper::get((int)$catid);
                            if (!$category->exists()) {
                                throw new \RuntimeException('Kunena category ' . (int)$catid . ' does not exist');
                            }

                            // Only log it: Kunena caches the categories of the first checked user, so this can fail wrongly
                            try {
                                $category->tryAuthorise('topic.create', $_user);
                            } catch (\Exception $e) {
                                Log::add(
                                    'The bot user may not create topics in Kunena category ' . (int)$catid . ': ' . $e->getMessage(),
                                    Log::WARNING,
                                    'mod_sw_kbirthday'
                                );
                            }

                            list($topic, $message) = $category->newTopic($fields, $_user, $safefields);

                            if (!$message->save()) {
                                throw new \RuntimeException('Kunena could not save the message');
                            }

                            // Save the new topic to the topic user matching table, otherwise the next visitor creates another one
                            $query = $this->db->getQuery(true);
                            $query->insert('#__schuweb_birthday_message')
                                ->set('userid = ' . (int)$user['userid'])
                                ->set('topicid = ' . (int)$topic->id);
                            $this->db->setQuery($query);
                            $this->db->execute();
                        } catch (\Throwable $e) {
                            Log::add(
                                'Birthday thread for user ' . (int)$user['userid'] . ' failed: ' . $e->getMessage(),
                                Log::ERROR,
                                'mod_sw_kbirthday'
                            );
                            $this->removeEmptyTopic($topic, $message);
                            $user['link'] = KunenaUserHelper::get($user['userid'])->getLink($username);

                            return;
                        }

                        //TODO alt tag
                        $user['link'] = '<a href="' . $message->getUrl($catid, true) . '">' . $username . '</a>';
                    } else {
                        Log::add('The user ID for the bot creating Kunena threads does not exist', Log::WARNING, 'mod_sw_kbirthday');
                        $user['link'] = $username;
                    }

                } elseif (!empty($post)) {
                    //TODO alt tag
                    $user['link'] = '<a href="' . KunenaTopicHelper::get($post['topicid'])->getUrl($post['catid'], true, 'first') . '">' . $username . '</a>';

                }
            } else {
                $user['link'] = KunenaUserHelper::get($user['userid'])->getLink($username);
            }
        } else {
            $user['link'] = $this->integration->getProfileLink($user);
        }
    }

    /**
     * Kunena stores the topic before the message. Remove the topic if its message could not be saved.
     *
     * @param   object|null  $topic    the new topic
     * @param   object|null  $message  the new message
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    private function removeEmptyTopic($topic, $message)
    {
        try {
            if ($topic && $message && $topic->exists() && !$message->exists()) {
                $topic->delete();
            }
        } catch (\Throwable $e) {
            Log::add('Empty birthday topic could not be removed: ' . $e->getMessage(), Log::WARNING, 'mod_sw_kbirthday');
        }
    }
}
