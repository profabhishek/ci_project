<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Captcha for the student registration form (Dec 2026).
 *
 * Built with Gregwar/Captcha (MIT, copied into application/third_party/Gregwar),
 * which draws distorted text with random lines and fonts, entirely on this
 * server - nothing is sent to an outside service.
 *
 *  - Capital letters and digits only, without look-alikes (no O/0, I/1, S/5 ...),
 *    so the applicant never has to guess the case.
 *  - The answer is kept only in the session, is valid for 10 minutes and can be
 *    used ONCE: a wrong guess also uses it up, and a new image must be loaded.
 *  - Other forms (login etc.) keep the old captcha; only registration uses this.
 */
class Reg_captcha
{
    const SESSION_KEY = 'reg_captcha';
    const LENGTH = 5;
    const CHARSET = 'ABCDEFGHJKLMNPQRTUVWXYZ2346789';
    const TTL = 600;

    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $dir = APPPATH . 'third_party/Gregwar/Captcha/';
        require_once $dir . 'PhraseBuilderInterface.php';
        require_once $dir . 'PhraseBuilder.php';
        require_once $dir . 'CaptchaBuilderInterface.php';
        require_once $dir . 'CaptchaBuilder.php';
    }

    /** Makes a new captcha, stores the answer in the session and returns a data: URI for the <img>. */
    public function create()
    {
        $phrase = '';
        $max = strlen(self::CHARSET) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $phrase .= self::CHARSET[random_int(0, $max)];
        }
        $builder = new \Gregwar\Captcha\CaptchaBuilder($phrase);
        $builder->setBackgroundColor(255, 255, 255);
        $builder->setMaxBehindLines(4);
        $builder->setMaxFrontLines(1);
        $builder->setDistortion(TRUE);
        $builder->build(170, 50);
        $this->CI->session->set_userdata(self::SESSION_KEY, array('code' => $phrase, 'at' => time()));
        return $builder->inline(85);
    }

    /** TRUE when $typed matches. Case does not matter. Always uses the captcha up. */
    public function check($typed)
    {
        $s = $this->CI->session->userdata(self::SESSION_KEY);
        $this->CI->session->unset_userdata(self::SESSION_KEY);
        if (!is_array($s) || empty($s['code']) || empty($s['at']) || time() - (int) $s['at'] > self::TTL) {
            return FALSE;
        }
        $typed = strtoupper(preg_replace('/\s+/', '', (string) $typed));
        if ($typed === '' || strlen($typed) !== self::LENGTH) {
            return FALSE;
        }
        return hash_equals((string) $s['code'], $typed);
    }
}
