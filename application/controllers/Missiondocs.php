<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Missiondocs - let a Mission upload a MISSING Medical Fitness Certificate
 * and/or Undertaking Form for a student who is already placed / awarded
 * (Nov 2026).
 *
 * Why this exists: the only place a Mission could upload these two PDFs was
 * the Process screen. For a student who is already processed or awarded
 * (status 11), going back through Process regenerates the reference number
 * and overwrites the award details, so Missions had no safe way to add a
 * document that was missed. This page writes ONLY the two document columns,
 * and only when they are empty. Status, reference number, signature and
 * award details are never touched.
 *
 * URL: /missiondocs            -> enter an application number
 *      /missiondocs/upload/<no> -> upload screen for that application
 *
 * Rules:
 *  - Mission login only; the application must belong to the logged-in Mission.
 *  - Application must be confirmed to the Mission or later (status >= 10).
 *  - PDF only, max 2 MB each, real PDF content checked.
 *  - A document that is already on file is shown, never replaced here.
 */
class Missiondocs extends CI_Controller
{
    const DOC_DIR  = 'assets/site/main/mission_documents/';
    const MAX_SIZE = 2097152; // 2 MB

    /** @var int[] mission ids of the logged-in Mission */
    private $missionIds = array();

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->helper(array('url', 'form', 'upload_security'));

        $user = $this->session->userdata('user_data');
        $roles = $this->config->item('roles_id');
        if (!$user || !isset($user['user_type'], $roles[$user['user_type']]) || $roles[$user['user_type']] !== 'Mission') {
            redirect('home');
        }

        $rows = $this->db->select('id')->where('mission_email', (string) $user['email'])
            ->get('iccr_missions')->result_array();
        foreach ($rows as $r) {
            $this->missionIds[] = (int) $r['id'];
        }
        if (empty($this->missionIds)) {
            redirect('mission/dashboard');
        }
    }

    /** Ask for the application number. */
    public function index()
    {
        $appno = strtoupper(trim((string) $this->input->post('application_no', TRUE)));
        if ($appno !== '') {
            redirect('missiondocs/upload/' . rawurlencode($appno));
        }
        $this->_render(array('mode' => 'lookup'));
    }

    /** Show / process the upload for one application. */
    public function upload($appno = '')
    {
        $appno = strtoupper(trim(rawurldecode((string) $appno)));
        if (!preg_match('/^[A-Z0-9]{6,20}$/', $appno)) {
            $this->_render(array('mode' => 'lookup', 'error' => 'Please enter a valid application number.'));
            return;
        }

        $app = $this->_loadApplication($appno);
        if ($app === NULL) {
            $this->_render(array('mode' => 'lookup', 'error' => 'Application ' . $appno . ' was not found for your Mission.'));
            return;
        }
        if ((int) $app['status'] < 10) {
            $this->_render(array('mode' => 'lookup', 'error' => 'Application ' . $appno . ' has not yet been confirmed to the Mission. Please use the Process button on the application for this stage.'));
            return;
        }

        $messages = array();
        $errors = array();

        if ($this->input->method() === 'post') {
            $fields = array(
                'mission_medical_fitness'  => array('input' => 'medical_fitness_doc',  'label' => 'Medical Fitness Certificate', 'tag' => 'mission_medical_fitness'),
                'mission_undertaking_form' => array('input' => 'undertaking_form_doc', 'label' => 'Undertaking Form',            'tag' => 'mission_undertaking_form'),
            );
            $update = array();
            foreach ($fields as $column => $f) {
                if (trim((string) $app[$column]) !== '') {
                    continue; // already on file - never replaced here
                }
                if (empty($_FILES[$f['input']]) || (int) $_FILES[$f['input']]['error'] === UPLOAD_ERR_NO_FILE) {
                    continue; // nothing chosen for this one
                }
                $file = $_FILES[$f['input']];
                if ((int) $file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = $f['label'] . ': the file could not be received (it may be larger than the server allows). Please try a smaller PDF.';
                    continue;
                }
                if ((int) $file['size'] > self::MAX_SIZE) {
                    $errors[] = $f['label'] . ': the file is larger than 2 MB. Please upload a smaller PDF.';
                    continue;
                }
                $head = (string) @file_get_contents($file['tmp_name'], FALSE, NULL, 0, 5);
                if ($head !== '%PDF-') {
                    $errors[] = $f['label'] . ': this is not a valid PDF file.';
                    continue;
                }
                $stored = time() . '_' . $f['tag'] . '_' . $appno . '_' . bin2hex(random_bytes(4)) . '.pdf';
                if (!iccr_safe_move_upload($file, FCPATH . self::DOC_DIR . $stored, 'pdf')) {
                    $errors[] = $f['label'] . ': the file could not be saved. Please try again.';
                    continue;
                }
                $update[$column] = $stored;
            }

            if (!empty($update)) {
                $saved = 0;
                foreach ($update as $column => $stored) {
                    // Only fill an empty column; never overwrite.
                    $this->db->where('application_no', $appno)
                        ->group_start()->where($column . ' IS NULL', NULL, FALSE)->or_where($column, '')->group_end()
                        ->update('iccr_status_mapping', array($column => $stored));
                    if ($this->db->affected_rows() === 1) {
                        $saved++;
                        $messages[] = ($column === 'mission_medical_fitness' ? 'Medical Fitness Certificate' : 'Undertaking Form') . ' uploaded successfully.';
                    } else {
                        @unlink(FCPATH . self::DOC_DIR . $stored);
                        $errors[] = 'A document was already on file and was not replaced.';
                    }
                }
                $user = $this->session->userdata('user_data');
                log_message('info', 'Missiondocs: ' . $saved . ' document(s) added for ' . $appno . ' by ' . (isset($user['email']) ? $user['email'] : '?'));
                $app = $this->_loadApplication($appno);
            } elseif (empty($errors)) {
                $errors[] = 'Please choose at least one PDF to upload.';
            }
        }

        $this->_render(array(
            'mode'     => 'upload',
            'app'      => $app,
            'messages' => $messages,
            'errors'   => $errors,
        ));
    }

    /** One application of this Mission, or NULL. */
    private function _loadApplication($appno)
    {
        $row = $this->db->select('sm.application_no, sm.status, sm.mission_medical_fitness, sm.mission_undertaking_form, d.fullname, d.middlename, d.familyname, d.course_type, o.application_through')
            ->from('iccr_status_mapping sm')
            ->join('iccr_student_application_details d', 'd.application_no = sm.application_no')
            ->join('iccr_student_other_details o', 'o.application_no = sm.application_no')
            ->where('sm.application_no', $appno)
            ->where_in('o.application_through', $this->missionIds)
            ->get()->row_array();
        return $row ? $row : NULL;
    }

    private function _render($data)
    {
        $data += array('error' => '', 'messages' => array(), 'errors' => array());
        $data['docUrl'] = base_url(self::DOC_DIR);
        $this->load->view('mission/header_mission');
        $this->load->view('mission/missiondocs_upload', $data);
        $this->load->view('mission/footer');
    }
}
