<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * This form is only accessible by an editing teacher and will display the enroled user in the course.
 * The teacher will then be able to give networking access to selected users by changing a checkbox status
 * that is hidden in their profile
 *
 * @package block_group_network
 * @author Edouard Poncelet (edouard.poncelet@gmail.com)
 * @copyright valeisti (http://www.valeisti.fr)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');

/**
 * Block group network single form class.
 */
class block_group_network_single_form extends moodleform {

    /**
     * Form definition.
     */
    public function definition() {
        global $COURSE, $DB;

        $mform =& $this->_form;

        // Calculating platform field.

        $mnethost = $DB->get_record('mnet_host', ['id' => $this->_customdata['mnethostid']]);

        preg_match('/http:\/\/(.*?)\./', $mnethost->wwwroot, $matches);
        $hostradical = str_replace('-', '', $matches[1]);
        $fieldname = 'access'.strtoupper($hostradical);

        if (!($netfield = $DB->get_record('user_info_field', ['shortname' => $fieldname]))) {
            throw new moodle_exception('accessnetworknotinitialized', 'block_group_network');
        }

        $mform->addElement('hidden', 'fieldid', $netfield->id);
        $mform->setType('fieldid', PARAM_INT);
        $mform->addElement('hidden', 'platformid', $this->_customdata['mnethostid']);
        $mform->setType('platformid', PARAM_INT);
        $mform->addElement('hidden', 'courseid', $COURSE->id);
        $mform->setType('courseid', PARAM_INT);

        // We select every student in the course and will compare them to the network possibilities.

        $coursecontext = context_course::instance($COURSE->id);

        if ($users = get_enrolled_users($coursecontext)) {

            $authorisedusers = [];
            $unauthorisedusers = [];
            foreach ($users as $auser) {
                if (has_capability('block/group_network:manageaccess', $coursecontext, $auser->id, false)) {
                    continue;
                }

                $tag = $DB->get_record('user_info_data', ['userid' => $auser->id, 'fieldid' => $netfield->id]);
                if ($tag && ($tag->data == 1)) {
                    $authorisedusers[$auser->id] = fullname($auser);
                } else {
                    $unauthorisedusers[$auser->id] = fullname($auser);
                }
            }

            $html = '<center><table width="400" class="accessformlabels"><tr>';
            $html .= '<td align="center"><b>'.get_string('enabled', 'block_group_network').'</b></td>';
            $html .= '<td align="center"><b>'.get_string('disabled', 'block_group_network').'</b></td>';
            $html .= '</tr></table></center>';
            $mform->addElement('html', $html);

            $attrs = ['size' => 10, 'style' => 'width:200px'];
            $group1 = [];
            $label = get_string('authorized', 'block_group_network');
            $group1[0] = & $mform->createElement('select', 'authorized', $label, $authorisedusers, $attrs);
            $label = get_string('unauthorized', 'block_group_network');
            $group1[1] = & $mform->createElement('select', 'unauthorized', $label, $unauthorisedusers, $attrs);
            $group1[0]->setMultiple(true);
            $group1[1]->setMultiple(true);
            $mform->addGroup($group1, 'accessess', get_string('accessinstructions', 'block_group_network'), '', false);

            $group2 = [];
            $group2[0] = & $mform->createElement('submit', 'disableusers', get_string('disable', 'block_group_network'));
            $group2[1] = & $mform->createElement('submit', 'enableusers', get_string('enable', 'block_group_network'));
            $group2[2] = & $mform->createElement('cancel', 'cancelbutton', get_string('cancel'));
            $mform->addGroup($group2, 'submits', '', '', false);

        } else {
            $mform->addElement('static', 'static1', get_string('nostudents', 'block_group_network'));
        }

    }

    /**
     * Form validation.
     * @param object $data
     * @param array $files
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function validation($data, $files = []) {
        $errors = [];

        return $errors;
    }
}
