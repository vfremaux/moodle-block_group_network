<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

/**
 * Declare the group_network block
 * The purpose of this block is to give a wizard to the teacher to
 * give his students access to other mnet platforms, using the protocols
 * from the user_mnet_hosts.
 *
 * The wizard has 2 possible actions: either giving the required profil field to selected student
 * or give that field to a whole group of students inside the course.
 *
 * This block doesn't have any cron need.
 *
 * @package block_group_network
 * @author Edouard Poncelet (edouard.poncelet@gmail.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @copyright valeisti (http://www.valeisti.fr)
 */
class block_group_network extends block_list {

    /**
     * Standard initialization.
     */
    public function init() {
        $this->title = get_string('group_network', 'block_group_network');
    }

    /**
     * This block is not supposed to be configurable. It automatically provides the teacher with the two options.
     */
    public function has_config() {
        return false;
    }

    /**
     * This block is VERY specific. It can only be placed in a course by an editing teacher.
     */
    public function applicable_formats() {
           return ['admin' => true, 'course-view' => true];
    }

    /**
     * This block will display two links, wich will trigger the single or group wizards.
     */

    /**
     * Block content.
     * @return mixed
     */
    public function get_content() {
        global $COURSE, $DB, $OUTPUT;

        $context = context_course::instance($COURSE->id);

        // Only for logged in users!
        if (!isloggedin() || isguestuser()) {
            return false;
        }

        if (!is_enabled_auth('mnet')) {
            // No need to query anything remote related.
            debugging('mnet authentication plugin is not enabled', DEBUG_ALL);
            return '';
        }

        // Ignore deleted peers.
        $peers = $DB->get_records('mnet_host', ['deleted' => 0]);

        // You need to have at least 3 hosts: You, AllHost and 1 Peer.
        if (!count($peers) >= 3) {
            throw new moodle_exception('errorpeernum', 'block_group_network');
            return '';
        }

        if ($this->content !== null) {
            return $this->content;
        }

        // The teacher is the ONLY ONE who should see content in this block.
        if (has_capability('block/group_network:manageaccess', $context)) {

            $this->content = new stdClass;
            $this->content->items = [];
            $this->content->icons = [];
            $this->content->footer = '';

            $courseid = $COURSE->id;

            // Creating the first link for "single" user networking.
            $singlewizard = get_string('single_netwizard', 'block_group_network');
            $icon  = '<img src="'.$OUTPUT->image_url('/t/edit').'" class="icon" />';
            $params = ['courseid' => $courseid, 'blockid' => $this->instance->id];
            $singleurl = new moodle_url('/blocks/group_network/single.php', $params);
            $this->content->items[] = '<a href="'.$singleurl.'">'.$singlewizard.'</a><br/>';
            $this->content->icons[] = $icon;

            // Creating the link for the group version.
            $groups = groups_get_all_groups($COURSE->id);
            if (!empty($groups)) {
                $groupwizard = get_string('group_netwizard', 'block_group_network');
                $icon  = '<img src="'.$OUTPUT->image_url('/i/users').'" class="icon" />';
                $groupurl = new moodle_url('/blocks/group_network/group.php', $params);
                $this->content->items[] = '<a href="'.$groupurl.'">'.$groupwizard.'</a><br/>';
                $this->content->icons[] = $icon;
            }

            $this->content->footer = '';
            return $this->content;
        } else {
            $this->content = new stdClass;
            $this->content->items = [];
            $this->content->icons = [];
            $this->content->footer = '';
            return $this->content;
        }
    }
}
