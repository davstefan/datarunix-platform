<?php

namespace App\Libraries;

/**
 * BackupBot e-mails from the templates edited in the admin (template_email), in the customer's language, with the
 * same head/footer as the other site e-mails. $vars must already be HTML-escaped. Never throws.
 */
class BackupBotMailer
{
    /** Template variables of a trial request (escaped), shared by the site form and the admin Trials page. */
    public static function trialVars(array $req): array
    {
        helper(['general', 'url']);
        $lang = $req['language'] === 'en' ? 'en' : 'ro';
        $prefix = $lang === 'en' ? 'en/' : '';
        return [
            '_lang' => $lang,
            '_to' => $req['email'],
            'CompanyName' => esc($req['company_name']),
            'ContactName' => esc($req['contact_name']),
            'TaxId' => esc(($req['country'] === 'ZZ' ? '' : $req['country']) . $req['tax_id']),
            'Country' => esc($req['country']),
            'CustomerEmail' => esc($req['email']),
            'Phone' => esc((string)$req['phone']),
            'VerifiedBy' => esc($req['verified_by'] ? strtoupper($req['verified_by']) : 'manual'),
            'TrialDays' => (string)(int)(get_setting('backupbot_trial_days') ?: 30),
            'QuotaGb' => (string)(float)(get_setting('backupbot_trial_quota_gb') ?: 1),
            'DownloadUrl' => site_url($prefix . 'download/backupbot'),
            'DocsUrl' => site_url($prefix . 'docs/backupbot'),
            'AdminUrl' => site_url('admin/backupbot_trials'),
            'ActivationCode' => '',
        ];
    }

    /**
     * The template with its {Variables}. The values are already escaped (some hold HTML): the parser must not
     * escape them again ("Ion & Maria" would arrive as "Ion &amp;amp; Maria").
     */
    private static function fill(string $text, array $vars): string
    {
        return \Config\Services::parser()->setData($vars, 'raw')->renderString($text);
    }

    /**
     * @param array $attachments files to attach: [path => file name shown to the recipient]
     * @return bool true when the e-mail was handed to the mail server
     */
    public function send(string $templateName, string $lang, string $to, array $vars, array $attachments = []): bool
    {
        try {
            if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            $lang = $lang === 'en' ? 'en' : 'ro';
            $template = model(\App\Models\Frontend\Emails_model::class)->GetEmailTemplateByLanguage($templateName, $lang);
            if (!is_array($template) || empty($template['template_subject']) || empty($template['template_content'])) {
                log_message('error', "[BackupBotMailer] missing template {$templateName} ({$lang})");
                return false;
            }
            $settings = get_setting('email_' . $lang);
            if (!is_array($settings) || empty($settings['from_email'])) {
                $settings = get_setting('email_' . get_setting('app_language'));
            }
            $theme = get_setting('app_theme');
            $email = \Config\Services::email();
            if (method_exists($email, 'clear')) {
                $email->clear(true); // the shared instance keeps the previous message's recipients and attachments
            }
            $email->setTo($to);
            $email->setFrom($settings['from_email'], $settings['from_name']);
            if ($attachments && !empty($settings['to_email'])) {
                $email->setReplyTo($settings['to_email'], $settings['from_name']); // the client answers to the office
            }
            foreach ($attachments as $path => $name) {
                $email->attach($path, 'attachment', $name);
            }
            $email->setSubject(self::fill($template['template_subject'], $vars));
            $email->setMessage(view("frontend/{$theme}/emails/head", []) . self::fill($template['template_content'], $vars)
                . view("frontend/{$theme}/emails/footer", []));
            if ($email->send()) {
                return true;
            }
            log_message('error', "[BackupBotMailer] {$templateName} to {$to} failed: " . $email->printDebugger(['headers']));
        } catch (\Throwable $e) {
            log_message('error', "[BackupBotMailer] {$templateName}: " . $e->getMessage());
        }
        return false;
    }
}
