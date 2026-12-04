<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Registration safeguards (Dec 2026)
 *
 *  1. Email OTP   - table iccr_reg_otp (one row per email) and iccr_reg_otp_log
 *                   (one row per code sent, for the send limits).
 *  2. Repeat-applicant check - looks for the same person under a different
 *                   email / passport / year, using passport no., national ID,
 *                   name + date of birth + nationality, parents' names,
 *                   mobile number and the passport image itself.
 *       BLOCK  = certain: same passport (or same national ID of the same
 *                country) that has already taken an ICCR scholarship.
 *       REVIEW = likely: registration is saved but listed in
 *                Admin Panel > Duplicate review (table iccr_reg_dup_flags).
 *  3. Fingerprints - iccr_reg_fingerprints keeps the passport-image hash and a
 *                   normalised name of every new registration for later checks.
 *
 * Tables are created by application/sql/reg_otp_duplicate_setup.sql.
 */
class Reg_guard_model extends CI_Model
{
    /** iccr_status_mapping.status values that mean the scholarship was taken. */
    const AWARDED = array(11, 13, 14);
    /** Reached the award stage but not (yet) taken: 10 confirmed, 12 declined, 15 withdrawn. */
    const AWARD_STAGE = array(10, 12, 15);

    const OTP_TTL = 600;          // code valid for 10 minutes
    const OTP_MAX_TRIES = 5;      // wrong guesses per code
    const OTP_RESEND_GAP = 60;    // seconds between two codes to one email
    const OTP_MAX_PER_EMAIL = 5;  // codes per email per hour
    const OTP_MAX_PER_IP = 15;    // codes per IP address per hour
    const OTP_PROOF_TTL = 1800;   // a verified email stays valid for 30 minutes

    private $ready = NULL;

    /* =========================================================
       Setup
       ========================================================= */

    /** TRUE when the SQL setup has been run on this database. */
    public function ready()
    {
        if ($this->ready === NULL) {
            $this->ready = $this->db->table_exists('iccr_reg_otp') && $this->db->table_exists('iccr_reg_otp_log')
                && $this->db->table_exists('iccr_reg_dup_flags') && $this->db->table_exists('iccr_reg_fingerprints');
        }
        return $this->ready;
    }

    /* =========================================================
       1. Email OTP
       ========================================================= */

    /**
     * Checks the send limits. Returns '' when a new code may be sent,
     * otherwise the message to show.
     */
    public function otp_send_problem($email, $ip)
    {
        $row = $this->db->get_where('iccr_reg_otp', array('email' => $email), 1)->row_array();
        if ($row && strtotime($row['last_sent_at']) > time() - self::OTP_RESEND_GAP) {
            $wait = self::OTP_RESEND_GAP - (time() - strtotime($row['last_sent_at']));
            return 'A code was just sent. Please wait ' . max(1, $wait) . ' seconds before asking for a new one.';
        }
        $hourAgo = date('Y-m-d H:i:s', time() - 3600);
        $perEmail = $this->db->where('email', $email)->where('created_at >', $hourAgo)->count_all_results('iccr_reg_otp_log');
        if ($perEmail >= self::OTP_MAX_PER_EMAIL) {
            return 'Too many codes were sent to this email address. Please try again after an hour.';
        }
        $perIp = $this->db->where('ip', $ip)->where('created_at >', $hourAgo)->count_all_results('iccr_reg_otp_log');
        if ($perIp >= self::OTP_MAX_PER_IP) {
            return 'Too many codes were requested from this network. Please try again after an hour.';
        }
        return '';
    }

    /** Creates a new 6-digit code for $email (replacing any older one) and returns it. */
    public function otp_create($email, $ip)
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'email' => $email,
            'otp_hash' => password_hash($code, PASSWORD_DEFAULT),
            'attempts' => 0,
            'expires_at' => date('Y-m-d H:i:s', time() + self::OTP_TTL),
            'verified_at' => NULL,
            'last_sent_at' => $now,
            'ip' => $ip,
            'updated_at' => $now,
        );
        if ($this->db->get_where('iccr_reg_otp', array('email' => $email), 1)->num_rows()) {
            $this->db->where('email', $email)->update('iccr_reg_otp', $row);
        } else {
            $row['created_at'] = $now;
            $this->db->insert('iccr_reg_otp', $row);
        }
        $this->db->insert('iccr_reg_otp_log', array('email' => $email, 'ip' => $ip, 'created_at' => $now));
        return $code;
    }

    /** Removes the code again (used when the email could not be sent). */
    public function otp_cancel($email)
    {
        $this->db->where('email', $email)->delete('iccr_reg_otp');
    }

    /**
     * Checks a typed code. Returns array(TRUE, '') or array(FALSE, message).
     * Every guess counts; after OTP_MAX_TRIES the code is dead.
     */
    public function otp_verify($email, $typed)
    {
        $row = $this->db->get_where('iccr_reg_otp', array('email' => $email), 1)->row_array();
        if (!$row) {
            return array(FALSE, 'Please ask for a code first.');
        }
        if (!empty($row['verified_at']) || $row['otp_hash'] === '') {
            return array(FALSE, 'This code has already been used. Please ask for a new code.');
        }
        if (strtotime($row['expires_at']) < time()) {
            return array(FALSE, 'This code has expired. Please ask for a new code.');
        }
        if ((int) $row['attempts'] >= self::OTP_MAX_TRIES) {
            return array(FALSE, 'Too many wrong codes. Please ask for a new code.');
        }
        $this->db->set('attempts', 'attempts + 1', FALSE)->set('updated_at', date('Y-m-d H:i:s'))
                 ->where('email', $email)->update('iccr_reg_otp');
        if (!preg_match('/^\d{6}$/', (string) $typed) || !password_verify((string) $typed, $row['otp_hash'])) {
            $left = self::OTP_MAX_TRIES - ((int) $row['attempts'] + 1);
            return array(FALSE, $left > 0 ? 'Wrong code. ' . $left . ($left === 1 ? ' try' : ' tries') . ' left.' : 'Wrong code. Please ask for a new code.');
        }
        // A code works once
        $this->db->where('email', $email)->update('iccr_reg_otp', array(
            'verified_at' => date('Y-m-d H:i:s'), 'otp_hash' => '', 'expires_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        return array(TRUE, '');
    }

    /** After a successful registration the email's code row is not needed any more. */
    public function otp_done($email)
    {
        $this->db->where('email', $email)->delete('iccr_reg_otp');
    }

    /* =========================================================
       2. Repeat-applicant check
       ========================================================= */

    /** Upper-case letters only, words sorted: "Ravi  kumar" and "KUMAR RAVI" give the same key. */
    public static function name_key()
    {
        $parts = array();
        foreach (func_get_args() as $p) {
            foreach (preg_split('/\s+/', strtoupper(preg_replace('/[^A-Za-z ]/', ' ', (string) $p))) as $w) {
                if ($w !== '') { $parts[] = $w; }
            }
        }
        sort($parts);
        return implode(' ', $parts);
    }

    /** First + last word match (middle names often left out or moved). */
    private static function names_match($keyA, $keyB)
    {
        if ($keyA === '' || $keyB === '') { return FALSE; }
        if ($keyA === $keyB) { return TRUE; }
        $a = explode(' ', $keyA);
        $b = explode(' ', $keyB);
        // every word of the shorter name appears in the longer one, and at least 2 words
        $short = count($a) <= count($b) ? $a : $b;
        $long = count($a) <= count($b) ? $b : $a;
        return count($short) >= 2 && !array_diff($short, $long);
    }

    /** The ways a date of birth has been stored over the years. */
    private static function dob_variants($d, $m, $y)
    {
        $d = (int) $d; $m = (int) $m; $y = (int) $y;
        return array_values(array_unique(array(
            sprintf('%02d/%02d/%04d', $d, $m, $y), sprintf('%d/%d/%04d', $d, $m, $y),
            sprintf('%02d-%02d-%04d', $d, $m, $y), sprintf('%04d-%02d-%02d', $y, $m, $d),
        )));
    }

    private static function status_word($s)
    {
        $w = array(10 => 'confirmed to Mission', 11 => 'awarded and accepted', 12 => 'offer declined', 13 => 'visa / travel stage',
                   14 => 'arrived in India', 15 => 'withdrawn');
        return isset($w[(int) $s]) ? $w[(int) $s] : 'status ' . (int) $s;
    }

    /**
     * Looks for the same person in earlier registrations.
     *
     * $c keys: email, passport_no, unique_id, country, fname, mname, lname,
     *          dd, mm, yyyy, mobile, father (array of 3), mother (array of 3),
     *          passport_sha1 (may be ''), exclude_uid (0 before saving).
     *
     * Returns array('block' => [messages], 'flags' => [[code, level, text, match_uid]]).
     */
    public function assess(array $c)
    {
        $out = array('block' => array(), 'flags' => array());
        $exclude = isset($c['exclude_uid']) ? (int) $c['exclude_uid'] : 0;
        $year = (int) date('Y');
        $flag = function ($code, $level, $text, $uid) use (&$out) {
            $out['flags'][] = array('code' => $code, 'level' => $level, 'text' => $text, 'match_uid' => (int) $uid);
        };

        // ---- a) Same passport number in an earlier year ----
        if ($c['passport_no'] !== '') {
            $rows = $this->db->query(
                "SELECT u.id, YEAR(u.created) AS yr, sm.status, sm.application_no
                   FROM iccr_student_details d
                   JOIN iccr_users u ON u.id = d.uid AND u.user_type = 1
                   LEFT JOIN iccr_status_mapping sm ON sm.uid = u.id
                  WHERE d.passport_no = ? AND u.id <> ? LIMIT 50",
                array($c['passport_no'], $exclude))->result_array();
            foreach ($rows as $r) {
                $st = (int) $r['status'];
                if (in_array($st, self::AWARDED, TRUE)) {
                    $out['block'][] = 'This passport number has already been used for an ICCR scholarship (' . (int) $r['yr'] . '). A scholarship can be taken only once. If you think this is a mistake, please contact ICCR.';
                    break;
                }
                if (in_array($st, self::AWARD_STAGE, TRUE)) {
                    $flag('PASSPORT_AWARD_STAGE', 'high', 'Same passport no. reached the award stage in ' . (int) $r['yr'] . ' (' . self::status_word($st) . ', ' . $r['application_no'] . ').', $r['id']);
                }
            }
        }

        // ---- b) Same national ID of the same country ----
        if ($c['unique_id'] !== '' && empty($out['block'])) {
            $rows = $this->db->query(
                "SELECT u.id, YEAR(u.created) AS yr, sm.status, sm.application_no
                   FROM iccr_users u
                   LEFT JOIN iccr_status_mapping sm ON sm.uid = u.id
                  WHERE u.unique_id = ? AND u.user_country = ? AND u.user_type = 1 AND u.id <> ? LIMIT 50",
                array($c['unique_id'], (int) $c['country'], $exclude))->result_array();
            foreach ($rows as $r) {
                $st = (int) $r['status'];
                if (in_array($st, self::AWARDED, TRUE)) {
                    $out['block'][] = 'This Citizenship/Local/Domestic Number has already been used for an ICCR scholarship (' . (int) $r['yr'] . '). A scholarship can be taken only once. If you think this is a mistake, please contact ICCR.';
                    break;
                }
                if (in_array($st, self::AWARD_STAGE, TRUE)) {
                    $flag('NATID_AWARD_STAGE', 'high', 'Same national ID reached the award stage in ' . (int) $r['yr'] . ' (' . self::status_word($st) . ', ' . $r['application_no'] . ').', $r['id']);
                }
            }
        }
        if (!empty($out['block'])) {
            return $out;   // certain match: no need to look further
        }

        // ---- c) Same name + date of birth + nationality, different passport / email ----
        $myName = self::name_key($c['fname'], $c['mname'], $c['lname']);
        $myFather = self::name_key($c['father'][0], $c['father'][1], $c['father'][2]);
        $myMother = self::name_key($c['mother'][0], $c['mother'][1], $c['mother'][2]);
        $dobs = self::dob_variants($c['dd'], $c['mm'], $c['yyyy']);
        $rows = $this->db->query(
            "SELECT u.id, u.username, u.student_mname, u.student_lname, u.email_id, YEAR(u.created) AS yr,
                    d.passport_no, d.father_fname, d.father_mname, d.father_lname, d.mother_fname, d.mother_mname, d.mother_lname,
                    sm.status, sm.application_no
               FROM iccr_student_details d
               JOIN iccr_users u ON u.id = d.uid AND u.user_type = 1
               LEFT JOIN iccr_status_mapping sm ON sm.uid = u.id
              WHERE d.date_of_birth IN ? AND u.user_country = ? AND u.id <> ?
              LIMIT 300",
            array($dobs, (int) $c['country'], $exclude))->result_array();
        foreach ($rows as $r) {
            $sameName = self::names_match($myName, self::name_key($r['username'], $r['student_mname'], $r['student_lname']));
            $sameFather = $myFather !== '' && self::names_match($myFather, self::name_key($r['father_fname'], $r['father_mname'], $r['father_lname']));
            $sameMother = $myMother !== '' && self::names_match($myMother, self::name_key($r['mother_fname'], $r['mother_mname'], $r['mother_lname']));
            $st = (int) $r['status'];
            $where = ' (' . (int) $r['yr'] . ', ' . ($r['application_no'] ? $r['application_no'] . ', ' . self::status_word($st) : 'no application') . ', passport ' . $r['passport_no'] . ')';
            if ($sameName && in_array($st, array_merge(self::AWARDED, self::AWARD_STAGE), TRUE)) {
                $flag('NAME_DOB_AWARDED', 'high', 'Same name, date of birth and nationality as a past scholar' . $where . '.', $r['id']);
            } elseif ($sameName && (int) $r['yr'] === $year) {
                $flag('NAME_DOB_SAME_YEAR', 'high', 'Same name, date of birth and nationality already registered this year with ' . $r['email_id'] . $where . '.', $r['id']);
            } elseif (!$sameName && ($sameFather || $sameMother) && in_array($st, self::AWARDED, TRUE)) {
                $flag('PARENTS_DOB_AWARDED', 'medium', "Same date of birth, nationality and " . ($sameFather ? "father's" : "mother's") . ' name as a past scholar, but a different name' . $where . '.', $r['id']);
            }
        }

        // ---- d) Same mobile number this year ----
        if ($c['mobile'] !== '') {
            $r = $this->db->query(
                "SELECT id, email_id FROM iccr_users WHERE mobile_no = ? AND user_type = 1 AND created >= ? AND id <> ? LIMIT 1",
                array($c['mobile'], $year . '-01-01 00:00:00', $exclude))->row_array();
            if ($r) {
                $flag('MOBILE_SAME_YEAR', 'medium', 'Same mobile number already used this year by ' . $r['email_id'] . '.', $r['id']);
            }
        }

        // ---- e) Exactly the same passport image file ----
        if (!empty($c['passport_sha1']) && $this->ready()) {
            $r = $this->db->query(
                "SELECT f.uid, u.email_id FROM iccr_reg_fingerprints f JOIN iccr_users u ON u.id = f.uid
                  WHERE f.passport_img_sha1 = ? AND f.uid <> ? LIMIT 1",
                array($c['passport_sha1'], $exclude))->row_array();
            if ($r) {
                $flag('SAME_PASSPORT_IMAGE', 'high', 'Exactly the same passport image file was uploaded by ' . $r['email_id'] . '.', $r['uid']);
            }
        }
        return $out;
    }

    /** Saves the fingerprint and, when there are flags, one review entry. Never stops a registration. */
    public function record($uid, array $c, array $flags)
    {
        if (!$this->ready()) {
            if ($flags) { log_message('error', 'Duplicate check: setup SQL not run, flags for uid ' . (int) $uid . ' not saved: ' . json_encode($flags)); }
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->insert('iccr_reg_fingerprints', array(
            'uid' => (int) $uid,
            'name_key' => mb_substr(self::name_key($c['fname'], $c['mname'], $c['lname']), 0, 120),
            'dob' => sprintf('%04d-%02d-%02d', (int) $c['yyyy'], (int) $c['mm'], (int) $c['dd']),
            'country' => (int) $c['country'],
            'passport_img_sha1' => (string) $c['passport_sha1'],
            'created_at' => $now,
        ));
        if (!$flags) { return; }
        $level = 'medium';
        foreach ($flags as $f) { if ($f['level'] === 'high') { $level = 'high'; } }
        $this->db->insert('iccr_reg_dup_flags', array(
            'uid' => (int) $uid,
            'email' => $c['email'],
            'full_name' => mb_substr(trim($c['fname'] . ' ' . $c['mname'] . ' ' . $c['lname']), 0, 150),
            'level' => $level,
            'reasons' => json_encode($flags),
            'status' => 0,
            'created_at' => $now,
        ));
    }

    /* =========================================================
       Admin Panel > Duplicate review
       ========================================================= */

    public function review_counts()
    {
        $out = array(0 => 0, 1 => 0, 2 => 0);
        if (!$this->ready()) { return $out; }
        foreach ($this->db->query('SELECT status, COUNT(*) n FROM iccr_reg_dup_flags GROUP BY status')->result_array() as $r) {
            $out[(int) $r['status']] = (int) $r['n'];
        }
        return $out;
    }

    public function review_list($status, $limit, $offset)
    {
        return $this->db->query(
            "SELECT f.*, u.status AS login_status, u.user_country, u.created AS registered_at, c.country_name
               FROM iccr_reg_dup_flags f
               LEFT JOIN iccr_users u ON u.id = f.uid
               LEFT JOIN iccr_countries c ON c.id = u.user_country
              WHERE f.status = ?
              ORDER BY (f.level = 'high') DESC, f.id DESC
              LIMIT ? OFFSET ?",
            array((int) $status, (int) $limit, (int) $offset))->result_array();
    }

    public function review_get($id)
    {
        return $this->db->get_where('iccr_reg_dup_flags', array('id' => (int) $id), 1)->row_array();
    }

    /** Side-by-side details of the new registration and the records it matched. */
    public function person($uid)
    {
        return $this->db->query(
            "SELECT u.id, u.username, u.student_mname, u.student_lname, u.email_id, u.mobile_no, u.unique_id, u.created, u.status AS login_status,
                    c.country_name, d.passport_no, d.date_of_birth, d.father_fname, d.father_lname, d.mother_fname, d.mother_lname,
                    sm.application_no, sm.status AS app_status
               FROM iccr_users u
               LEFT JOIN iccr_student_details d ON d.uid = u.id
               LEFT JOIN iccr_countries c ON c.id = u.user_country
               LEFT JOIN iccr_status_mapping sm ON sm.uid = u.id
              WHERE u.id = ? LIMIT 1", array((int) $uid))->row_array();
    }

    /** Marks a review entry decided. $status 1 = genuine, 2 = duplicate. */
    public function review_decide($id, $status, $note, $admin)
    {
        $this->db->where('id', (int) $id)->where('status', 0)->update('iccr_reg_dup_flags', array(
            'status' => (int) $status,
            'admin_note' => mb_substr((string) $note, 0, 500),
            'reviewed_by' => mb_substr($admin['fname'] . ' <' . $admin['email'] . '>', 0, 150),
            'reviewed_at' => date('Y-m-d H:i:s'),
        ));
        return $this->db->affected_rows();
    }
}
