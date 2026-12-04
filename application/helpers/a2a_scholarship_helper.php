<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * A2A scholarship sections (Dec 2026) - the fixed rules in one place.
 *
 * The three registration forms:
 *   general = General Scholarship Scheme        (UG / PG / PhD, every course except AYUSH)
 *   arts    = Performing Arts & Languages        (Diploma / Certificate)
 *   ayush   = AYUSH Scholarship Scheme           (UG / PG / PhD in AYUSH)
 *
 * What can be changed from the Admin Panel (iccr_scholarship_sections):
 * title, text, open/closed switch, allowed countries. What lives here (code):
 * which levels and course streams belong to each section, because those
 * decide which universities/courses a student is shown and must not be
 * changed by accident.
 *
 * Programme ids = iccr_programme (= iccr_student_details.apply_course_type).
 * Course types  = iccr_course_type.
 */

if (!function_exists('a2a_sections_rules')) {
    function a2a_sections_rules()
    {
        return array(
            'general' => array(
                'code'       => 'general',
                'title'      => 'General Scholarship Scheme',
                'short'      => 'General',
                'icon'       => 'fa-graduation-cap',
                'programmes' => array(1 => 'Undergraduate (UG)', 2 => 'Postgraduate (PG)', 4 => 'Doctorate (PhD)'),
                // every course stream except AYUSH (1) and Diploma in Yoga (21)
                'course_types_exclude' => array(1, 21),
                'course_types_only'    => null,
                'age_text'   => 'UG / PG: 18 to 35 years · PhD: 18 to 40 years',
            ),
            'arts' => array(
                'code'       => 'arts',
                'title'      => 'Indian Performing Arts & Languages Scholarship',
                'short'      => 'Performing Arts & Languages',
                'icon'       => 'fa-music',
                'programmes' => array(12 => 'Diploma', 13 => 'Certificate'),
                // Arts & Humanities (3), Fine Arts (15), Performing Arts (16), Languages (17)
                'course_types_exclude' => array(),
                'course_types_only'    => array(3, 15, 16, 17),
                'age_text'   => '18 years or above · no upper age limit',
            ),
            'ayush' => array(
                'code'       => 'ayush',
                'title'      => 'AYUSH Scholarship Scheme',
                'short'      => 'AYUSH',
                'icon'       => 'fa-leaf',
                'programmes' => array(1 => 'Undergraduate (UG) - AYUSH', 2 => 'Postgraduate (PG) - AYUSH', 8 => 'Doctorate (PhD) - AYUSH'),
                // Ayurveda, Yoga, Unani, Siddha and Homeopathy only
                'course_types_exclude' => array(),
                'course_types_only'    => array(1),
                'age_text'   => 'UG / PG: 18 to 35 years · PhD: 18 to 40 years',
            ),
        );
    }
}

if (!function_exists('a2a_section_codes')) {
    function a2a_section_codes()
    {
        return array_keys(a2a_sections_rules());
    }
}

if (!function_exists('a2a_section_rule')) {
    /** Rules for one section, or NULL for an unknown code. */
    function a2a_section_rule($code)
    {
        $all = a2a_sections_rules();
        return (is_string($code) && isset($all[$code])) ? $all[$code] : null;
    }
}

if (!function_exists('a2a_section_allows_programme')) {
    function a2a_section_allows_programme($code, $programme)
    {
        $r = a2a_section_rule($code);
        return $r !== null && isset($r['programmes'][(int) $programme]);
    }
}

if (!function_exists('a2a_section_allows_course_type')) {
    function a2a_section_allows_course_type($code, $courseType)
    {
        $r = a2a_section_rule($code);
        if ($r === null) {
            return false;
        }
        $ct = (int) $courseType;
        if ($ct <= 0) {
            return false;
        }
        if (is_array($r['course_types_only'])) {
            return in_array($ct, $r['course_types_only'], true);
        }
        return !in_array($ct, $r['course_types_exclude'], true);
    }
}

if (!function_exists('a2a_section_from_legacy')) {
    /**
     * Section for a student who registered before sections existed
     * (scholarship_section is NULL). Mirrors the old portal rules exactly:
     *   Diploma/Certificate -> arts, PhD (Ayush) -> ayush, PhD -> general;
     *   UG/PG -> the stream already saved on the application (AYUSH or not);
     *   no application yet -> the old Application Form rule: Iran (46) and
     *   Israel (49) could pick any stream, everyone else only AYUSH.
     */
    function a2a_section_from_legacy($applyType, $savedCourseType = null, $country = null)
    {
        $t = (int) $applyType;
        if ($t === 12 || $t === 13) { return 'arts'; }
        if ($t === 8) { return 'ayush'; }
        if ($t === 4) { return 'general'; }
        if ($t === 1 || $t === 2) {
            if ((int) $savedCourseType === 1) { return 'ayush'; }
            if ((int) $savedCourseType > 1) { return 'general'; }
            return in_array((int) $country, array(46, 49), true) ? 'general' : 'ayush';
        }
        return null; // other (old) programmes: no section filter
    }
}

if (!function_exists('a2a_dob_bounds')) {
    /**
     * Calendar limits for a programme: array(min 'Y-m-d', max 'Y-m-d').
     * Same rule as a2a_check_age(): max = cut-off date - min age;
     * min = cut-off date - max age (or 100 years when there is no upper limit,
     * which only stops impossible dates).
     */
    function a2a_dob_bounds($programme)
    {
        if (!function_exists('a2a_age_limits')) {
            get_instance()->load->helper('a2a_eligibility');
        }
        list($minAge, $maxAge) = a2a_age_limits($programme);
        $ref = DateTime::createFromFormat('!Y-m-d', A2A_AGE_REFERENCE_DATE);
        $latest = (clone $ref)->modify('-' . (int) $minAge . ' years');
        $earliest = (clone $ref)->modify('-' . ($maxAge === null ? A2A_NO_LIMIT_MAX_AGE : (int) $maxAge) . ' years');
        return array($earliest->format('Y-m-d'), $latest->format('Y-m-d'));
    }
}

if (!defined('A2A_NO_LIMIT_MAX_AGE')) {
    // "No upper limit" still rejects impossible birth dates (older than this)
    define('A2A_NO_LIMIT_MAX_AGE', 100);
}

/* =====================================================================
   Course-name normalisation (duplicate detection)
   "B.Tech", "B. Tech", "BTech", "Bachelor of Technology" -> same key.
   ===================================================================== */

if (!function_exists('a2a_course_key')) {
    function a2a_course_key($title)
    {
        $s = strtoupper(html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8'));
        $s = str_replace(array('&', '+'), array(' AND ', ' AND '), $s);
        // Dotted abbreviations: B.TECH / PH.D / M.SC -> BTECH / PHD / MSC
        // ("B. TECH" with a space is joined further below)
        $s = preg_replace('/\b([A-Z]{1,2})\.(?=[A-Z])/', '$1', $s);
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s);
        $s = ' ' . trim(preg_replace('/\s+/', ' ', $s)) . ' ';

        // Full degree names -> standard short form
        $deg = array(
            'TECHNOLOGY' => 'TECH', 'ENGINEERING' => 'E', 'SCIENCE' => 'SC', 'ARTS' => 'A', 'COMMERCE' => 'COM',
            'PHARMACY' => 'PHARM', 'PHARMACEUTICS' => 'PHARM', 'BUSINESS ADMINISTRATION' => 'BA', 'COMPUTER APPLICATIONS?' => 'CA',
            'DESIGN' => 'DES', 'FINE ARTS?' => 'FA', 'ARCHITECTURE' => 'ARCH', 'EDUCATION' => 'ED', 'LAWS?' => 'L',
            'PHILOSOPHY' => 'PHIL', 'VETERINARY SCIENCE' => 'VSC', 'SOCIAL WORK' => 'SW', 'MUSIC' => 'MUS',
            'PERFORMING ARTS?' => 'PA', 'VISUAL ARTS?' => 'VA', 'LIBRARY AND INFORMATION SCIENCES?' => 'LIS',
            'JOURNALISM AND MASS COMMUNICATION' => 'JMC', 'MASS COMMUNICATION AND JOURNALISM' => 'JMC',
            'HOTEL MANAGEMENT' => 'HM', 'PHYSIOTHERAPY' => 'PT', 'PLANNING' => 'PLAN', 'FISHERIES SCIENCE' => 'FSC',
        );
        foreach ($deg as $long => $short) {
            $pfx = ($short === 'L') ? array('BACHELORS?' => 'LLB', 'MASTERS?' => 'LLM') : array('BACHELORS?' => 'B' . $short, 'MASTERS?' => 'M' . $short);
            foreach ($pfx as $p => $code) {
                $s = preg_replace('/ ' . $p . ' (?:OF |IN )?(?:THE )?' . $long . ' /', ' ' . $code . ' ', $s);
            }
        }
        $s = preg_replace('/ DOCTOR(?:ATE)? (?:OF |IN )?PHILOSOPHY /', ' PHD ', $s);
        $s = preg_replace('/ BACHELORS? (?:OF |IN )?AYURVEDIC MEDICINE AND SURGERY /', ' BAMS ', $s);
        $s = preg_replace('/ BACHELORS? (?:OF |IN )?HOMOE?OPATHIC MEDICINE AND SURGERY /', ' BHMS ', $s);
        $s = preg_replace('/ BACHELORS? (?:OF |IN )?UNANI MEDICINE AND SURGERY /', ' BUMS ', $s);
        $s = preg_replace('/ BACHELORS? (?:OF |IN )?SIDDHA MEDICINE AND SURGERY /', ' BSMS ', $s);
        $s = preg_replace('/ BACHELORS? (?:OF |IN )?BUSINESS MANAGEMENT /', ' BBM ', $s);

        $tokens = explode(' ', trim($s));

        // "B PHARMACY" / "M TECH" -> "BPHARMACY" / "MTECH"
        $joined = array();
        for ($i = 0, $n = count($tokens); $i < $n; $i++) {
            $t = $tokens[$i];
            if (($t === 'B' || $t === 'M') && $i + 1 < $n && preg_match('/^(TECH|SC|A|COM|PHARM|PHARMA|PHARMACY|PHAR|PHARMACEUTICAL|E|ED|DES|ARCH|FA|PHIL|VSC|CA|BA|SW|MUS|PA|VA|LIS|JMC|PLAN|FSC|VOC)$/', $tokens[$i + 1])) {
                $t .= $tokens[++$i];
            }
            $joined[] = $t;
        }

        $syn = array(
            'BPHARMA' => 'BPHARM', 'BPHAR' => 'BPHARM', 'MPHAR' => 'MPHARM', 'BPHARMACEUTICAL' => 'BPHARM', 'MPHARMACEUTICAL' => 'MPHARM', 'YEARS' => 'YEAR', 'YRS' => 'YEAR', 'YR' => 'YEAR', 'BPHARMACY' => 'BPHARM', 'MPHARMA' => 'MPHARM', 'MPHARMACY' => 'MPHARM',
            'HOMOEOPATHY' => 'HOMEOPATHY', 'HONOURS' => 'HONS', 'HONORS' => 'HONS', 'HON' => 'HONS',
            'ENGG' => 'ENGINEERING', 'ENGINEERNG' => 'ENGINEERING', 'ENGINEERIG' => 'ENGINEERING', 'ENG' => 'ENGINEERING',
            'TECH' => 'TECHNOLOGY', 'TECHNOLOGIES' => 'TECHNOLOGY', 'MGMT' => 'MANAGEMENT', 'MGT' => 'MANAGEMENT', 'MANAGMENT' => 'MANAGEMENT',
            'COMP' => 'COMPUTER', 'SCI' => 'SCIENCE', 'SCIENCES' => 'SCIENCE', 'STUDY' => 'STUDIES',
            'BARCH' => 'BARCH', 'BSC' => 'BSC', 'LLB' => 'LLB',
        );
        $stop = array('AND' => 1, 'OF' => 1, 'IN' => 1, 'THE' => 1, 'WITH' => 1, 'FOR' => 1, 'A' => 1, 'AN' => 1, 'ON' => 1,
                      'SPECIALIZATION' => 1, 'SPECIALISATION' => 1, 'COURSE' => 1, 'PROGRAMME' => 1, 'PROGRAM' => 1, 'DEGREE' => 1, 'WITHIN' => 1);
        $out = array();
        foreach ($joined as $t) {
            if ($t === '' || isset($stop[$t])) { continue; }
            if (isset($syn[$t])) { $t = $syn[$t]; }
            if (!empty($out) && end($out) === $t) { continue; } // "BPHARM BPHARM" -> "BPHARM"
            $out[] = $t;
        }
        return substr(implode(' ', $out), 0, 255);
    }
}

if (!function_exists('a2a_course_similarity')) {
    /** 0..100 - how alike two normalised keys are (token overlap + spelling). */
    function a2a_course_similarity($keyA, $keyB)
    {
        if ($keyA === '' || $keyB === '') { return 0; }
        if ($keyA === $keyB) { return 100; }
        $a = array_unique(explode(' ', $keyA));
        $b = array_unique(explode(' ', $keyB));
        // Names that differ only by generic words ("BTECH CIVIL" vs "BTECH CIVIL ENGINEERING")
        $generic = array('ENGINEERING', 'TECHNOLOGY', 'SCIENCE', 'STUDIES', 'HONS', 'GENERAL', 'REGULAR', 'FULL', 'TIME', 'MAIN');
        $diff = array_merge(array_diff($a, $b), array_diff($b, $a));
        if ($a[0] === $b[0] && $diff && !array_diff($diff, $generic)) { return 92; }
        $inter = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));
        $jac = $union ? ($inter / $union) * 100 : 0;
        similar_text($keyA, $keyB, $pct);
        // both must agree the names are close; the degree token (first word) must match
        if ($a[0] !== $b[0]) { return (int) round(min($jac, $pct) * 0.6); }
        return (int) round(($jac + $pct) / 2);
    }
}

if (!function_exists('a2a_clean_course_title')) {
    /** Tidy a course title typed by a person: single spaces, no control chars, max 200. */
    function a2a_clean_course_title($title)
    {
        $t = strip_tags(html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8'));
        $t = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $t);
        $t = trim(preg_replace('/\s+/u', ' ', $t));
        return mb_substr($t, 0, 200);
    }
}
