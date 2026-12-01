<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Unlisted TEST copy of the applicant area (Dec 2026) - for showing the new
 * Application Form pages before they replace the real ones.
 *
 *   /apptest_a2a7k            test dashboard (log in as a student first)
 *   /apptest_a2a7k/personal   new Personal Details form  (views/site/apptest/)
 *   /apptest_a2a7k/education  new Education Details form (views/site/apptest/)
 *
 * The forms save through the normal applicant endpoints, so they work on the
 * logged-in student's own application exactly like the real pages. Only the
 * pages shown are different. Everything else returns 404 here.
 * To remove: delete this file and the views/site/apptest folder.
 */
require_once APPPATH . 'controllers/Applicant.php';

class Apptest_a2a7k extends Applicant
{
    public function _remap($method, $params = array())
    {
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        if ($method === 'index') { $this->testDashboard(); return; }
        if ($method === 'personal') { $this->testPersonal(); return; }
        if ($method === 'education') { $this->testEducation(); return; }
        show_404();
    }

    private function student()
    {
        $u = $this->session->userdata('user_data');
        $roles = $this->config->item('roles_id');
        if (empty($u['userid']) || !isset($roles[$u['user_type']]) || $roles[$u['user_type']] !== 'Student') {
            redirect('home');
        }
        return $u;
    }

    private function testDashboard()
    {
        $u = $this->student();
        $data['stepOne'] = $this->common_model->getApplicationStepOne($u['userid']);
        $this->load->view('site/header');
        $this->load->view('site/apptest/dashboard', $data);
        $this->load->view('site/footer');
    }

    /** Same data as Applicant::applicant_personal_info(), new view. */
    private function testPersonal()
    {
        $u = $this->student();
        $userId = $u['userid'];
        $data['registerData'] = $this->common_model->getUserData($userId);
        $imgArray = $this->common_model->getUserImage($userId);
        $data['userImage'] = count($imgArray) > 0 ? $imgArray[0]['name'] : '';
        $data['dir'] = $u['dir'];
        $data['applicaitonStepOne'] = $this->common_model->getApplicationStepOne($userId);
        $data['missions'] = $this->common_model->getAllMissions();
        $data['get_application_number'] = count($data['applicaitonStepOne']) > 0
            ? $data['applicaitonStepOne'][0]['application_no'] : $this->random_num(15);
        $data['univercities'] = $this->common_model->getUnivercities();
        $this->load->view('site/header', array('include' => true));
        echo $this->load->view('site/apptest/applicant_personal_info', $data, TRUE);
    }

    /** Same data as Applicant::applicant_education_info(), new view. */
    private function testEducation()
    {
        $u = $this->student();
        $data['apply_course_type'] = $u['apply_course_type'];
        $data['applicaitonStepOne'] = $this->common_model->getApplicationStepOne($u['userid']);
        $data['applicaitonStepTwo'] = $this->common_model->getApplicationStepTwo($u['userid']);
        $this->load->view('site/header', array('include' => true));
        echo $this->load->view('site/apptest/applicant_educaion_info', $data, TRUE);
    }
}
