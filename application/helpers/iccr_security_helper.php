<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * iccr_security_helper (Dec 2026 hotfix for live).
 *
 * Live files call two functions that no deployed helper defined:
 *   iccr_safe_move_uploaded_file()  - controllers/Mission.php ~4634,
 *                                     controllers/Headquarter.php ~894
 *   iccr_mission_doc_link()         - views/mission/viewApplication.php ~1561
 * This file defines them (and the upload check they use) on its own, so it
 * works whatever version of upload_security_helper.php is on the server.
 * Every function is wrapped in function_exists(), so if another helper
 * already defines one, that definition is kept and nothing is redeclared.
 * Loaded through $autoload['helper'] in config/autoload.php.
 */

if (!function_exists('iccr_safe_move_upload')) {

    /**
     * Validate and move an uploaded file (guarded move_uploaded_file()).
     * $file is one $_FILES entry (name, tmp_name). Returns TRUE/FALSE.
     * Checks: real uploaded file, no ".." in the destination, extension
     * whitelist on both the original name and the destination, real MIME
     * type (finfo), and a no-script .htaccess in the destination folder.
     */
    function iccr_safe_move_upload($file, $target_file, $allowed = 'jpg|jpeg|png|gif|pdf|doc|docx')
    {
        if (!is_array($file) || !isset($file['tmp_name'], $file['name'])) {
            return FALSE;
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return FALSE;
        }

        // Block path traversal in the destination.
        $normalized = str_replace('\\', '/', $target_file);
        if (strpos($normalized, '..') !== FALSE) {
            return FALSE;
        }

        // 1. Extension whitelist (based on the LAST extension only).
        $allowed_ext = explode('|', strtolower($allowed));
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowed_ext, TRUE)) {
            log_message('error', 'Upload rejected (extension): ' . $file['name']);
            return FALSE;
        }

        // Destination must also end in a whitelisted extension so a
        // user-controlled name can never yield an executable file.
        $target_ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (!in_array($target_ext, $allowed_ext, TRUE)) {
            log_message('error', 'Upload rejected (target extension): ' . $target_file);
            return FALSE;
        }

        // 2. Real MIME type check via finfo (never trust the client).
        if (function_exists('finfo_open')) {
            $allowed_mime = array(
                'image/jpeg', 'image/pjpeg', 'image/png', 'image/gif',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                // .docx files are zip containers; some PHP builds report them so:
                'application/zip', 'application/octet-stream',
            );
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            // Explicitly reject anything PHP/script-like regardless of list.
            if (strpos((string) $mime, 'php') !== FALSE
                || strpos((string) $mime, 'x-httpd') !== FALSE
                || strpos((string) $mime, 'html') !== FALSE) {
                log_message('error', 'Upload rejected (mime ' . $mime . '): ' . $file['name']);
                return FALSE;
            }
            if (!in_array($mime, $allowed_mime, TRUE) && strpos((string) $mime, 'image/') !== 0) {
                log_message('error', 'Upload rejected (mime ' . $mime . '): ' . $file['name']);
                return FALSE;
            }
        }

        // Defense in depth: make sure the destination folder carries a
        // no-script-execution .htaccess (covers runtime-created folders).
        $dir = dirname($normalized);
        if (is_dir($dir) && !file_exists($dir . '/.htaccess') && is_writable($dir)) {
            @file_put_contents($dir . '/.htaccess',
                "# Uploaded files must never execute as scripts\n"
                . "<IfModule mod_php5.c>\nphp_flag engine off\n</IfModule>\n"
                . "<IfModule mod_php7.c>\nphp_flag engine off\n</IfModule>\n"
                . "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phps .cgi .pl\n"
                . "RemoveType .php .phtml\n"
                . "<FilesMatch \"\\.(php|php\\d|phtml|phar|cgi|pl|py|sh)$\">\nRequire all denied\n</FilesMatch>\n");
        }

        return move_uploaded_file($file['tmp_name'], $target_file);
    }
}

if (!function_exists('iccr_safe_move_uploaded_file')) {

    /**
     * Guarded replacement for move_uploaded_file().
     *
     * Accepts either style of call:
     *   iccr_safe_move_uploaded_file($_FILES['x']['tmp_name'], $target)
     *   iccr_safe_move_uploaded_file($_FILES['x'], $target [, 'pdf|jpg'])
     * Returns TRUE/FALSE exactly like move_uploaded_file().
     */
    function iccr_safe_move_uploaded_file($source, $target_file, $allowed = 'jpg|jpeg|png|gif|pdf|doc|docx')
    {
        if (is_array($source)) {
            return iccr_safe_move_upload($source, $target_file, $allowed);
        }
        $tmp = (string) $source;
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            log_message('error', 'Upload rejected (not an uploaded file): ' . $target_file);
            return FALSE;
        }
        // Rebuild a $_FILES-style entry so the same checks run
        // (extension of the destination, real MIME type, no traversal).
        $file = array('tmp_name' => $tmp, 'name' => basename(str_replace('\\', '/', (string) $target_file)));
        foreach ($_FILES as $f) {
            if (is_array($f) && isset($f['tmp_name']) && $f['tmp_name'] === $tmp && isset($f['name'])) {
                $file['name'] = $f['name'];
                break;
            }
        }
        return iccr_safe_move_upload($file, $target_file, $allowed);
    }
}

if (!function_exists('iccr_mission_doc_link')) {

    /**
     * HTML for a document the Mission uploaded (Medical Fitness Certificate /
     * Undertaking Form, stored in assets/site/main/mission_documents/).
     * Returns a Download link when the file exists, otherwise a plain label.
     * Optional 2nd argument: link text (default "Download").
     */
    function iccr_mission_doc_link($fileName, $label = 'Download')
    {
        $fileName = trim((string) $fileName);
        if ($fileName === '') {
            return 'Not uploaded';
        }
        $fileName = basename(str_replace('\\', '/', $fileName));
        $rel = 'assets/site/main/mission_documents/' . $fileName;
        if (!file_exists(FCPATH . $rel)) {
            return '<span class="label label-warning" title="'
                . htmlspecialchars($fileName, ENT_QUOTES, 'UTF-8') . '">File not found</span>';
        }
        return '<a target="_blank" rel="noopener" href="' . site_url() . 'assets/site/main/mission_documents/'
            . rawurlencode($fileName) . '"><span class="label label-success">'
            . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</span></a>';
    }
}
