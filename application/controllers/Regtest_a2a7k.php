<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Unlisted TEST copy of the student registration page (Nov 2026).
 * URL: /regtest_a2a7k  - not linked anywhere, not indexed by search engines.
 * Shows views/site/register_test.php (a copy of the live register view),
 * so the test copy can be changed without touching the public page.
 * Only this one page is exposed; every other Home method returns 404 here.
 * To remove: delete this file and views/site/register_test.php.
 */
require_once APPPATH . 'controllers/Home.php';

class Regtest_a2a7k extends Home
{
    public function _remap($method, $params = array())
    {
        if ($method !== 'index') {
            show_404();
        }
        $this->index();
    }

    public function index()
    {
        // Dec 2026: registration now needs email OTP and the new captcha, which this
        // old test copy does not have. Send visitors to the real (new) form instead.
        redirect('home/register');
        return;
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $data['captcha'] = $this->createCaptcha(array(
            'min_length' => 5,
            'max_length' => 5,
            'backgrounds' => array(FCPATH . 'assets/site/main/images/captcha_bg/white-carbon.png'),
            'fonts' => array(FCPATH . 'assets/site/main/fonts/captcha_fonts/opensans-semibold-webfont.ttf'),
            'characters' => 'ABCDEFGHJKLMNPRSTUVWXYZabcdefghjkmnprstuvwxyz123456789',
            'min_font_size' => 28,
            'max_font_size' => 28,
            'color' => '#666',
            'angle_min' => 0,
            'angle_max' => 10,
            'shadow' => true,
            'shadow_color' => '#fff',
            'shadow_offset_x' => -1,
            'shadow_offset_y' => 1
        ));
        $this->session->set_userdata('captcha_code', $data['captcha']);

        // Age rules come from the same helper the server uses, so the
        // calendar limits and the server check can never disagree.
        $this->load->helper('a2a_demo'); // works with older live helpers too
        $limits = array();
        foreach (a2a_course_types() as $ct) {
            list($min, $max) = a2a_age_limits($ct);
            $limits[$ct] = array('min' => $min, 'max' => $max);
        }
        $data['age_limits'] = $limits;
        $data['age_ref_date'] = A2A_AGE_REFERENCE_DATE;
        $this->load->view('site/header');
        $this->load->view('site/register_test', $data);
        $this->load->view('site/footer');
    }
}
