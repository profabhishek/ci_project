<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * a2a_demo_helper - used ONLY by the unlisted test pages
 * (/regtest_a2a7k and /apptest_a2a7k), Dec 2026.
 *
 * Lets the test pages run on a server whose real helpers/libraries are older,
 * without changing anything the real pages use:
 *  - uses the A2A cut-off date 01 July 2027 for the test pages;
 *  - loads helpers/a2a_eligibility_helper.php if present, and only adds the
 *    functions that copy is missing (every definition is function_exists-guarded);
 *  - carries its own copy of the Education Details row table.
 */

// Test pages show the 2027 cut-off. If the real eligibility helper defines the
// constant with an "if (!defined(...))" guard, this value is the one used.
if (!defined('A2A_AGE_REFERENCE_DATE')) {
    define('A2A_AGE_REFERENCE_DATE', '2027-07-01');
}
if (is_file(APPPATH . 'helpers/a2a_eligibility_helper.php')) {
    $a2aDemoCi = get_instance();
    $a2aDemoCi->load->helper('a2a_eligibility');
}

if (!defined('A2A_DEMO_EDU_MIN_YEAR')) {
    define('A2A_DEMO_EDU_MIN_YEAR', 1950);
}

if (!function_exists('a2a_course_types')) {
    function a2a_course_types()
    {
        return array(1, 2, 4, 8, 12, 13);
    }
}

if (!function_exists('a2a_age_limits')) {
    /** array(min, max) in years; max NULL = no upper limit. */
    function a2a_age_limits($course_type = null)
    {
        switch ((int) $course_type) {
            case 1: case 2:  return array(18, 35);
            case 12: case 13: return array(18, null);
            default:         return array(18, 40);
        }
    }
}

if (!function_exists('a2a_ref_parts')) {
    function a2a_ref_parts()
    {
        return array_map('intval', explode('-', A2A_AGE_REFERENCE_DATE));
    }
}

if (!function_exists('a2a_ref_label')) {
    function a2a_ref_label()
    {
        return date('d F Y', strtotime(A2A_AGE_REFERENCE_DATE));
    }
}

if (!function_exists('a2a_demo_education_rows')) {
    /**
     * Same table as A2a_application_validator::educationRows():
     * key => array(label, required) for a Level of Course id.
     */
    function a2a_demo_education_rows($programmeId)
    {
        $all = array(
            'secondary/high_school' => 'Secondary / High School (10th)',
            'high_school/college'   => 'Higher Secondary / College (12th)',
            'undergraduate'         => 'Undergraduate',
            'postgraduate'          => 'Postgraduate',
            'phd'                   => 'PhD',
        );
        $show = array();
        $need = array();
        switch ((int) $programmeId) {
            case 12: case 13:
                $show = array('secondary/high_school', 'high_school/college');
                break;
            case 1:
                $show = array('secondary/high_school', 'high_school/college', 'undergraduate');
                $need = array('secondary/high_school', 'high_school/college');
                break;
            case 2:
                $show = array('secondary/high_school', 'high_school/college', 'undergraduate', 'postgraduate');
                $need = array('secondary/high_school', 'high_school/college', 'undergraduate');
                break;
            case 4: case 8:
                $show = array_keys($all);
                $need = array('secondary/high_school', 'high_school/college', 'undergraduate', 'postgraduate');
                break;
        }
        $rows = array();
        foreach ($show as $k) {
            $rows[$k] = array($all[$k], in_array($k, $need, true));
        }
        return $rows;
    }
}
