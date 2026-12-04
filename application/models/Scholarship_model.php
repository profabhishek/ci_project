<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Scholarship sections, section-aware course/university lists and the
 * course master (duplicate-free course names). Dec 2026.
 *
 * Every method works before application/sql/scholarship_sections_setup.sql
 * has been run: it then falls back to the old behaviour (all sections open,
 * no section filter on old data), so the code can be deployed first.
 */
class Scholarship_model extends CI_Model
{
    const T_SECTIONS = 'iccr_scholarship_sections';
    const T_REQUESTS = 'iccr_course_requests';

    /** Course match score (0-100) from which a name counts as a "possible duplicate". */
    const SIMILAR_AT = 85;

    private $colCache = array();
    private $sectionsCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('a2a_eligibility', 'a2a_scholarship'));
    }

    /* ==============================================================
       Setup checks
       ============================================================== */

    public function has_column($table, $col)
    {
        $k = $table . '.' . $col;
        if (!isset($this->colCache[$k])) {
            $this->colCache[$k] = $this->db->table_exists($table) && $this->db->field_exists($col, $table);
        }
        return $this->colCache[$k];
    }

    public function sections_ready()
    {
        return $this->db->table_exists(self::T_SECTIONS);
    }

    public function student_column_ready()
    {
        return $this->has_column('iccr_student_details', 'scholarship_section');
    }

    public function course_master_ready()
    {
        return $this->has_column('iccr_nomenclature', 'normalized_key') && $this->has_column('iccr_nomenclature', 'merged_into');
    }

    public function requests_ready()
    {
        return $this->db->table_exists(self::T_REQUESTS);
    }

    public function setup_status()
    {
        return array(
            'sections' => $this->sections_ready(),
            'student'  => $this->student_column_ready(),
            'master'   => $this->course_master_ready(),
            'requests' => $this->requests_ready(),
        );
    }

    /* ==============================================================
       Sections
       ============================================================== */

    /** All sections (rules + admin settings), in display order. */
    public function sections()
    {
        if ($this->sectionsCache !== null) {
            return $this->sectionsCache;
        }
        $rows = array();
        if ($this->sections_ready()) {
            foreach ($this->db->order_by('sort_order', 'ASC')->get(self::T_SECTIONS)->result_array() as $r) {
                $rows[$r['code']] = $r;
            }
        }
        $out = array();
        foreach (a2a_sections_rules() as $code => $rule) {
            $db = isset($rows[$code]) ? $rows[$code] : array();
            $out[$code] = array_merge($rule, array(
                'title'             => !empty($db['title']) ? $db['title'] : $rule['title'],
                'tagline'           => isset($db['tagline']) ? $db['tagline'] : '',
                'description'       => isset($db['description']) ? (string) $db['description'] : '',
                // no table yet = behave like before (everything open)
                'is_open'           => isset($db['is_open']) ? ((int) $db['is_open'] === 1) : !$this->sections_ready(),
                'closed_message'    => !empty($db['closed_message']) ? $db['closed_message'] : 'Registration for this scholarship is closed at present.',
                'allowed_countries' => $this->parse_ids(isset($db['allowed_countries']) ? $db['allowed_countries'] : ''),
                'sort_order'        => isset($db['sort_order']) ? (int) $db['sort_order'] : 0,
                'updated_at'        => isset($db['updated_at']) ? $db['updated_at'] : null,
                'updated_by'        => isset($db['updated_by']) ? $db['updated_by'] : '',
            ));
        }
        uasort($out, function ($a, $b) { return $a['sort_order'] - $b['sort_order']; });
        return $this->sectionsCache = $out;
    }

    public function section($code)
    {
        $all = $this->sections();
        return (is_string($code) && isset($all[$code])) ? $all[$code] : null;
    }

    public function parse_ids($csv)
    {
        $ids = array();
        foreach (preg_split('/[\s,]+/', (string) $csv) as $p) {
            if (ctype_digit($p) && (int) $p > 0) { $ids[(int) $p] = (int) $p; }
        }
        return array_values($ids);
    }

    /** Countries a section's form may offer (all non-India countries when unrestricted). */
    public function countries_for_section($code)
    {
        $sec = $this->section($code);
        $all = $this->common_model->getCountriesByIdNotInCurrent();
        if (!$sec || empty($sec['allowed_countries'])) {
            return $all;
        }
        $allowed = array_flip($sec['allowed_countries']);
        return array_values(array_filter($all, function ($c) use ($allowed) { return isset($allowed[(int) $c['id']]); }));
    }

    /** Admin: change one section. $values keys: is_open, title, tagline, description, closed_message, allowed_countries */
    public function save_section($code, array $values, array $admin, $ap)
    {
        if (!$this->sections_ready() || !a2a_section_rule($code)) {
            return false;
        }
        $old = $this->db->get_where(self::T_SECTIONS, array('code' => $code))->row_array();
        if (!$old) {
            return false;
        }
        $set = array();
        foreach (array('is_open', 'title', 'tagline', 'description', 'closed_message', 'allowed_countries') as $k) {
            if (array_key_exists($k, $values) && (string) $values[$k] !== (string) $old[$k]) {
                $set[$k] = $values[$k];
            }
        }
        if (!$set) {
            return 0;
        }
        $set['updated_at'] = date('Y-m-d H:i:s');
        $set['updated_by'] = (string) $admin['email'];
        $this->db->where('code', $code)->update(self::T_SECTIONS, $set);
        foreach ($set as $k => $v) {
            if ($k === 'updated_at' || $k === 'updated_by') { continue; }
            $ap->audit($admin, 'update', self::T_SECTIONS, $code, $k, $old[$k], $v, 'Scholarship section');
        }
        $this->sectionsCache = null;
        return count($set) - 2;
    }

    /* ==============================================================
       Students
       ============================================================== */

    public function set_student_section($uid, $code)
    {
        if (!$this->student_column_ready() || !a2a_section_rule($code)) {
            return false;
        }
        $this->db->where('uid', (int) $uid)->update('iccr_student_details', array('scholarship_section' => $code));
        return true;
    }

    /**
     * Section of a logged-in student: stored value, else worked out from the
     * old data (a2a_section_from_legacy). Cached in the session.
     */
    public function student_section($uid)
    {
        $uid = (int) $uid;
        if ($uid <= 0) { return null; }
        $cache = $this->session->userdata('a2a_section');
        if (is_array($cache) && isset($cache['uid']) && (int) $cache['uid'] === $uid && array_key_exists('code', $cache)) {
            return $cache['code'];
        }
        $cols = 'apply_course_type, country_of_domicile' . ($this->student_column_ready() ? ', scholarship_section' : '');
        $row = $this->db->select($cols)->from('iccr_student_details')->where('uid', $uid)->limit(1)->get()->row_array();
        $code = null;
        if ($row) {
            if (!empty($row['scholarship_section']) && a2a_section_rule($row['scholarship_section'])) {
                $code = $row['scholarship_section'];
            } else {
                $app = $this->db->select('course_type')->from('iccr_student_application_details')
                    ->where('uid', $uid)->limit(1)->get()->row_array();
                $code = a2a_section_from_legacy($row['apply_course_type'], $app ? $app['course_type'] : null, $row['country_of_domicile']);
            }
        }
        $this->session->set_userdata('a2a_section', array('uid' => $uid, 'code' => $code));
        return $code;
    }

    /* ==============================================================
       Application Form lists (section + programme aware)
       ============================================================== */

    /** Common filters: visible mapping, active university, active not-merged course. */
    private function mapping_filters($alias = 'm')
    {
        $this->db->where($alias . '.view', 1);
        $this->db->where('u.status', 1);
        $this->db->where('n.status', 1);
        if ($this->course_master_ready()) {
            $this->db->where('n.merged_into IS NULL', null, false);
        }
    }

    /**
     * Course streams (iccr_course_type) a student may pick: allowed by the
     * section AND offered by at least one active university for the programme.
     * $section NULL = no section filter (very old registrations).
     */
    public function course_types_for($section, $programme)
    {
        $this->db->select('ct.id, ct.course_type')
            ->from('iccr_course_type ct')
            ->join('iccr_university_mapping m', 'm.course_type = ct.id')
            ->join('iccr_univercities u', 'u.id = m.university_id')
            ->join('iccr_nomenclature n', 'n.id = m.nomenclature_id')
            ->where('ct.status', 1)
            ->where('m.programme_id', (int) $programme);
        $this->mapping_filters();
        $rows = $this->db->group_by(array('ct.id', 'ct.course_type'))->order_by('ct.course_type', 'ASC')->get()->result_array();
        if ($section === null) {
            return $rows;
        }
        return array_values(array_filter($rows, function ($r) use ($section) {
            return a2a_section_allows_course_type($section, $r['id']);
        }));
    }

    /** Course names (nomenclature) offered for a programme + stream. */
    public function courses_for($programme, $courseType)
    {
        $this->db->select('n.id, n.title')
            ->from('iccr_nomenclature n')
            ->join('iccr_university_mapping m', 'm.nomenclature_id = n.id')
            ->join('iccr_univercities u', 'u.id = m.university_id')
            ->where('m.programme_id', (int) $programme)
            ->where('m.course_type', (int) $courseType);
        $this->mapping_filters();
        return $this->db->group_by(array('n.id', 'n.title'))->order_by('n.title', 'ASC')->get()->result_array();
    }

    /** Universities that offer one course name for a programme + stream. */
    public function universities_for($programme, $courseType, $nomenclatureId)
    {
        $this->db->select("u.id, COALESCE(NULLIF(TRIM(u.title), ''), u.name) AS title, u.priority", false)
            ->from('iccr_univercities u')
            ->join('iccr_university_mapping m', 'm.university_id = u.id')
            ->join('iccr_nomenclature n', 'n.id = m.nomenclature_id')
            ->where('m.programme_id', (int) $programme)
            ->where('m.course_type', (int) $courseType)
            ->where('m.nomenclature_id', (int) $nomenclatureId);
        $this->mapping_filters();
        return $this->db->group_by(array('u.id', 'u.title', 'u.name', 'u.priority'))
            ->order_by('u.priority', 'DESC')->order_by('title', 'ASC')->get()->result_array();
    }

    /** Server-side check used when the Application Form is saved. */
    public function offer_exists($universityId, $nomenclatureId, $programme, $courseType)
    {
        $this->db->select('m.id')
            ->from('iccr_university_mapping m')
            ->join('iccr_univercities u', 'u.id = m.university_id')
            ->join('iccr_nomenclature n', 'n.id = m.nomenclature_id')
            ->where('m.university_id', (int) $universityId)
            ->where('m.nomenclature_id', (int) $nomenclatureId)
            ->where('m.programme_id', (int) $programme)
            ->where('m.course_type', (int) $courseType);
        $this->mapping_filters();
        return $this->db->limit(1)->get()->num_rows() > 0;
    }

    /* ==============================================================
       Course master (iccr_nomenclature)
       ============================================================== */

    /** Fill normalized_key for rows that have none (or all rows with $all). Returns rows updated. */
    public function rebuild_keys($all = false)
    {
        if (!$this->course_master_ready()) { return 0; }
        $this->db->select('id, title, normalized_key')->from('iccr_nomenclature');
        if (!$all) { $this->db->where('(normalized_key IS NULL OR normalized_key = \'\')', null, false); }
        $rows = $this->db->get()->result_array();
        $batch = array();
        foreach ($rows as $r) {
            $k = a2a_course_key($r['title']);
            if ($k !== (string) $r['normalized_key']) {
                $batch[] = array('id' => (int) $r['id'], 'normalized_key' => $k);
            }
        }
        foreach (array_chunk($batch, 500) as $chunk) {
            $this->db->update_batch('iccr_nomenclature', $chunk, 'id');
        }
        return count($batch);
    }

    /** Active (not merged) master rows with their usage counts. */
    public function course_list($q, $filter, $limit, $offset)
    {
        $apply = function () use ($q, $filter) {
            $this->db->from('iccr_nomenclature n');
            if ($this->course_master_ready()) {
                if ($filter === 'merged') { $this->db->where('n.merged_into IS NOT NULL', null, false); }
                else { $this->db->where('n.merged_into IS NULL', null, false); }
            }
            if ($filter === 'hidden') { $this->db->where('n.status', 0); }
            if ($filter === 'unused') {
                $this->db->where('NOT EXISTS (SELECT 1 FROM iccr_university_mapping mm WHERE mm.nomenclature_id = n.id)', null, false);
            }
            if ($q !== '') {
                $this->db->group_start()->like('n.title', $q);
                if (ctype_digit($q)) { $this->db->or_where('n.id', (int) $q); }
                $this->db->group_end();
            }
        };
        $apply();
        $total = $this->db->count_all_results();
        $apply();
        $sel = 'n.id, n.title, n.status, (SELECT COUNT(*) FROM iccr_university_mapping mm WHERE mm.nomenclature_id = n.id) AS used,'
             . ' (SELECT COUNT(DISTINCT mm.university_id) FROM iccr_university_mapping mm WHERE mm.nomenclature_id = n.id) AS unis';
        if ($this->course_master_ready()) { $sel .= ', n.normalized_key, n.merged_into, n.created_source, n.created_at'; }
        $rows = $this->db->select($sel, false)->order_by('n.title', 'ASC')->limit($limit, $offset)->get()->result_array();
        return array($rows, $total);
    }

    public function course($id)
    {
        return $this->db->get_where('iccr_nomenclature', array('id' => (int) $id))->row_array();
    }

    /**
     * Possible duplicates of a title among active courses.
     * Returns array('key' => ..., 'exact' => rows, 'similar' => rows with 'score').
     */
    public function find_duplicates($title, $excludeId = 0)
    {
        $key = a2a_course_key($title);
        $res = array('key' => $key, 'exact' => array(), 'similar' => array());
        if ($key === '') { return $res; }
        $this->rebuild_keys();
        $first = strtok($key, ' ');
        $this->db->select('id, title, normalized_key, status')->from('iccr_nomenclature');
        if ($this->course_master_ready()) {
            $this->db->where('merged_into IS NULL', null, false);
            // candidates: same key, or same degree word (first token)
            $this->db->group_start()->where('normalized_key', $key)->or_like('normalized_key', $first, 'after')->group_end();
        }
        if ($excludeId) { $this->db->where('id !=', (int) $excludeId); }
        foreach ($this->db->get()->result_array() as $r) {
            $rk = isset($r['normalized_key']) && $r['normalized_key'] !== '' ? $r['normalized_key'] : a2a_course_key($r['title']);
            if ($rk === $key) {
                $res['exact'][] = $r;
                continue;
            }
            $score = a2a_course_similarity($key, $rk);
            if ($score >= self::SIMILAR_AT) {
                $r['score'] = $score;
                $res['similar'][] = $r;
            }
        }
        usort($res['similar'], function ($a, $b) { return $b['score'] - $a['score']; });
        $res['similar'] = array_slice($res['similar'], 0, 15);
        return $res;
    }

    /** Insert a new master course (caller has already checked duplicates). Returns id. */
    public function add_course($title, $source, array $admin, $ap)
    {
        $row = array('title' => $title, 'status' => 1);
        if ($this->course_master_ready()) {
            $row['normalized_key'] = a2a_course_key($title);
            $row['created_source'] = $source;
            $row['created_at'] = date('Y-m-d H:i:s');
        }
        $this->db->insert('iccr_nomenclature', $row);
        $id = (int) $this->db->insert_id();
        if ($id && $ap) {
            $ap->audit($admin, 'insert', 'iccr_nomenclature', $id, 'title', null, $title, 'Course master: ' . $source);
        }
        return $id;
    }

    public function rename_course($id, $title, array $admin, $ap)
    {
        $old = $this->course($id);
        if (!$old) { return false; }
        $set = array('title' => $title);
        if ($this->course_master_ready()) { $set['normalized_key'] = a2a_course_key($title); }
        $this->db->where('id', (int) $id)->update('iccr_nomenclature', $set);
        $ap->audit($admin, 'update', 'iccr_nomenclature', $id, 'title', $old['title'], $title, 'Course master: rename');
        return true;
    }

    public function set_course_status($id, $status, array $admin, $ap)
    {
        $old = $this->course($id);
        if (!$old) { return false; }
        $this->db->where('id', (int) $id)->update('iccr_nomenclature', array('status' => $status ? 1 : 0));
        $ap->audit($admin, 'status', 'iccr_nomenclature', $id, 'status', $old['status'], $status ? 1 : 0, 'Course master');
        return true;
    }

    /**
     * Merge duplicate course names into one ($keepId). University mappings
     * and pending requests move to the kept course; the duplicates stay in
     * the table (so old applications still show their course name) but are
     * marked merged_into and never offered again.
     */
    public function merge_courses($keepId, array $dupIds, array $admin, $ap)
    {
        if (!$this->course_master_ready()) { return array(false, 'Run application/sql/scholarship_sections_setup.sql first.'); }
        $keep = $this->course($keepId);
        if (!$keep || !empty($keep['merged_into'])) { return array(false, 'The course to keep was not found or is itself merged.'); }
        $dupIds = array_values(array_unique(array_filter(array_map('intval', $dupIds), function ($i) use ($keepId) { return $i > 0 && $i !== (int) $keepId; })));
        if (!$dupIds) { return array(false, 'Choose at least one duplicate to merge.'); }
        $rows = $this->db->where_in('id', $dupIds)->where('merged_into IS NULL', null, false)->get('iccr_nomenclature')->result_array();
        if (!$rows) { return array(false, 'Those courses are already merged.'); }

        $this->db->trans_start();
        $moved = 0;
        foreach ($rows as $r) {
            $this->db->where('nomenclature_id', (int) $r['id'])->update('iccr_university_mapping', array('nomenclature_id' => (int) $keepId));
            $moved += $this->db->affected_rows();
            if ($this->requests_ready()) {
                $this->db->where('nomenclature_id', (int) $r['id'])->update(self::T_REQUESTS, array('nomenclature_id' => (int) $keepId));
            }
            $this->db->where('id', (int) $r['id'])->update('iccr_nomenclature', array('merged_into' => (int) $keepId));
            $ap->audit($admin, 'update', 'iccr_nomenclature', $r['id'], 'merged_into', null, $keepId,
                'Merged "' . $r['title'] . '" into "' . $keep['title'] . '"');
        }
        // A university may now be mapped twice to the same course: hide the extra rows
        $this->db->query('UPDATE iccr_university_mapping m
            JOIN (SELECT MIN(id) keep_id, university_id, programme_id, course_type
                  FROM iccr_university_mapping WHERE nomenclature_id = ? AND view = 1
                  GROUP BY university_id, programme_id, course_type HAVING COUNT(*) > 1) d
              ON d.university_id = m.university_id AND d.programme_id = m.programme_id AND d.course_type = m.course_type
            SET m.view = 0
            WHERE m.nomenclature_id = ? AND m.view = 1 AND m.id <> d.keep_id', array((int) $keepId, (int) $keepId));
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return array(false, 'Database error. Nothing was merged.');
        }
        return array(true, count($rows) . ' duplicate name(s) merged into "' . $keep['title'] . '"; ' . $moved . ' university mapping(s) moved.');
    }

    /** Groups of active courses whose names normalise to the same key. */
    public function duplicate_groups($limit = 200)
    {
        if (!$this->course_master_ready()) { return array(); }
        $this->rebuild_keys();
        $keys = $this->db->query("SELECT normalized_key, COUNT(*) c FROM iccr_nomenclature
            WHERE merged_into IS NULL AND normalized_key IS NOT NULL AND normalized_key <> ''
            GROUP BY normalized_key HAVING c > 1 ORDER BY c DESC, normalized_key ASC LIMIT " . (int) $limit)->result_array();
        if (!$keys) { return array(); }
        $list = array_column($keys, 'normalized_key');
        $rows = $this->db->select('n.id, n.title, n.status, n.normalized_key,'
                . ' (SELECT COUNT(*) FROM iccr_university_mapping mm WHERE mm.nomenclature_id = n.id) AS used', false)
            ->from('iccr_nomenclature n')->where('n.merged_into IS NULL', null, false)
            ->where_in('n.normalized_key', $list)->order_by('n.id', 'ASC')->get()->result_array();
        $groups = array();
        foreach ($rows as $r) { $groups[$r['normalized_key']][] = $r; }
        // most-used name first: that is the suggested one to keep
        foreach ($groups as &$g) { usort($g, function ($a, $b) { return ($b['used'] - $a['used']) ?: ($a['id'] - $b['id']); }); }
        unset($g);
        return $groups;
    }

    /** Count of duplicate groups (dashboard). */
    public function duplicate_group_count()
    {
        if (!$this->course_master_ready()) { return 0; }
        $r = $this->db->query("SELECT COUNT(*) c FROM (SELECT normalized_key FROM iccr_nomenclature WHERE merged_into IS NULL
            AND normalized_key IS NOT NULL AND normalized_key <> '' GROUP BY normalized_key HAVING COUNT(*) > 1) x")->row_array();
        return $r ? (int) $r['c'] : 0;
    }

    /* ==============================================================
       Course requests from universities
       ============================================================== */

    public function programmes_for_requests()
    {
        return $this->db->select('id, name')->from('iccr_programme')->where_in('id', array(1, 2, 4, 8, 12, 13))
            ->order_by('id', 'ASC')->get()->result_array();
    }

    public function active_course_types()
    {
        return $this->db->select('id, course_type')->from('iccr_course_type')->where('status', 1)
            ->order_by('course_type', 'ASC')->get()->result_array();
    }

    /** Valid course stream for a programme (AYUSH programmes only take the AYUSH stream, Diploma/Certificate only arts streams). */
    public function course_type_fits_programme($programme, $courseType)
    {
        $p = (int) $programme; $ct = (int) $courseType;
        if ($p === 8) { return $ct === 1; }
        if ($p === 12 || $p === 13) { return a2a_section_allows_course_type('arts', $ct); }
        if ($p === 4) { return $ct !== 1 && $ct !== 21; }
        return $ct !== 21; // UG / PG: general streams or AYUSH
    }

    /** Master courses a university can pick for a programme + stream (searchable list). */
    public function master_courses_for($programme, $courseType)
    {
        // Names already used for this programme + stream anywhere, plus every other active name
        $this->db->select('n.id, n.title, MAX(m.programme_id = ' . (int) $programme . ' AND m.course_type = ' . (int) $courseType . ') AS fits', false)
            ->from('iccr_nomenclature n')
            ->join('iccr_university_mapping m', 'm.nomenclature_id = n.id', 'left')
            ->where('n.status', 1);
        if ($this->course_master_ready()) { $this->db->where('n.merged_into IS NULL', null, false); }
        return $this->db->group_by(array('n.id', 'n.title'))->order_by('fits', 'DESC')->order_by('n.title', 'ASC')->get()->result_array();
    }

    public function mapping_exists($universityId, $programme, $courseType, $nomenclatureId)
    {
        return $this->db->select('id')->from('iccr_university_mapping')
            ->where(array('university_id' => (int) $universityId, 'programme_id' => (int) $programme,
                          'course_type' => (int) $courseType, 'nomenclature_id' => (int) $nomenclatureId, 'view' => 1))
            ->limit(1)->get()->num_rows() > 0;
    }

    public function pending_request_exists($universityId, $programme, $courseType, $nomenclatureId, $key)
    {
        $this->db->from(self::T_REQUESTS)->where(array('university_id' => (int) $universityId, 'programme_id' => (int) $programme,
            'course_type' => (int) $courseType, 'status' => 'pending'));
        if ($nomenclatureId) { $this->db->where('nomenclature_id', (int) $nomenclatureId); }
        else { $this->db->where('normalized_key', $key); }
        return $this->db->count_all_results() > 0;
    }

    public function create_request(array $r)
    {
        $r['created_at'] = date('Y-m-d H:i:s');
        $r['status'] = 'pending';
        $this->db->insert(self::T_REQUESTS, $r);
        return (int) $this->db->insert_id();
    }

    public function requests_for_university($universityId)
    {
        return $this->db->select('r.*, p.name AS programme_name, ct.course_type AS course_type_name, n.title AS course_title', false)
            ->from(self::T_REQUESTS . ' r')
            ->join('iccr_programme p', 'p.id = r.programme_id', 'left')
            ->join('iccr_course_type ct', 'ct.id = r.course_type', 'left')
            ->join('iccr_nomenclature n', 'n.id = r.nomenclature_id', 'left')
            ->where('r.university_id', (int) $universityId)
            ->order_by('r.id', 'DESC')->limit(200)->get()->result_array();
    }

    public function request_list($status, $limit, $offset)
    {
        $apply = function () use ($status) {
            $this->db->from(self::T_REQUESTS . ' r');
            if ($status !== '') { $this->db->where('r.status', $status); }
        };
        $apply();
        $total = $this->db->count_all_results();
        $apply();
        $rows = $this->db->select("r.*, p.name AS programme_name, ct.course_type AS course_type_name, n.title AS course_title,
                COALESCE(NULLIF(TRIM(u.title), ''), u.name) AS university_name", false)
            ->join('iccr_programme p', 'p.id = r.programme_id', 'left')
            ->join('iccr_course_type ct', 'ct.id = r.course_type', 'left')
            ->join('iccr_nomenclature n', 'n.id = r.nomenclature_id', 'left')
            ->join('iccr_univercities u', 'u.id = r.university_id', 'left')
            ->order_by("r.status = 'pending'", 'DESC', false)->order_by('r.id', 'DESC')
            ->limit($limit, $offset)->get()->result_array();
        return array($rows, $total);
    }

    public function request($id)
    {
        return $this->db->get_where(self::T_REQUESTS, array('id' => (int) $id))->row_array();
    }

    public function pending_request_count()
    {
        if (!$this->requests_ready()) { return 0; }
        return (int) $this->db->where('status', 'pending')->count_all_results(self::T_REQUESTS);
    }

    /**
     * Approve: use $useCourseId (an existing master course) or create the
     * proposed name, then map the university to it.
     */
    public function approve_request($id, $useCourseId, $note, array $admin, $ap)
    {
        $req = $this->request($id);
        if (!$req || $req['status'] !== 'pending') { return array(false, 'Request not found or already decided.'); }
        $this->db->trans_start();
        $courseId = (int) $useCourseId ?: (int) $req['nomenclature_id'];
        if ($courseId) {
            $c = $this->course($courseId);
            if (!$c || (int) $c['status'] !== 1 || !empty($c['merged_into'])) {
                $this->db->trans_complete();
                return array(false, 'The chosen master course is not active.');
            }
        } else {
            $title = a2a_clean_course_title($req['proposed_title']);
            $dups = $this->find_duplicates($title);
            if ($dups['exact']) {
                $courseId = (int) $dups['exact'][0]['id']; // never create a second copy
            } else {
                $courseId = $this->add_course($title, 'university-request', $admin, $ap);
            }
        }
        $mapId = null;
        if (!$this->mapping_exists($req['university_id'], $req['programme_id'], $req['course_type'], $courseId)) {
            $this->db->insert('iccr_university_mapping', array(
                'university_id' => (int) $req['university_id'], 'programme_id' => (int) $req['programme_id'],
                'course_type' => (int) $req['course_type'], 'course_id' => null, 'nomenclature_id' => $courseId, 'view' => 1,
            ));
            $mapId = (int) $this->db->insert_id();
            $ap->audit($admin, 'insert', 'iccr_university_mapping', $mapId, 'nomenclature_id', null, $courseId, 'Course request #' . $id . ' approved');
        }
        $this->db->where('id', (int) $id)->update(self::T_REQUESTS, array(
            'status' => 'approved', 'nomenclature_id' => $courseId, 'mapping_id' => $mapId,
            'admin_note' => mb_substr((string) $note, 0, 500), 'reviewed_by' => (string) $admin['email'], 'reviewed_at' => date('Y-m-d H:i:s'),
        ));
        $ap->audit($admin, 'update', self::T_REQUESTS, $id, 'status', 'pending', 'approved', $note);
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) { return array(false, 'Database error. Nothing changed.'); }
        return array(true, $mapId ? 'Approved: the university now offers this course.' : 'Approved (the university was already mapped to this course).');
    }

    public function reject_request($id, $note, array $admin, $ap)
    {
        $req = $this->request($id);
        if (!$req || $req['status'] !== 'pending') { return array(false, 'Request not found or already decided.'); }
        $this->db->where('id', (int) $id)->update(self::T_REQUESTS, array(
            'status' => 'rejected', 'admin_note' => mb_substr((string) $note, 0, 500),
            'reviewed_by' => (string) $admin['email'], 'reviewed_at' => date('Y-m-d H:i:s'),
        ));
        $ap->audit($admin, 'update', self::T_REQUESTS, $id, 'status', 'pending', 'rejected', $note);
        return array(true, 'Request rejected.');
    }
}
