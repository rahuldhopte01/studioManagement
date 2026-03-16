<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Mail;
use App\Mail\CommonEmailTemplate;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Storage;
use Date;

class Utility extends Model
{
    public const NEW_USER_TEMPLATE_ACTION = 'New User';

    public const NEW_USER_TEMPLATE_SUBJECT = 'Set up your account';

    private static $fetchSetting = null;

    private static $storageSetting = null;

    private static $languages = null;

    public static function ensureNewUserInviteConfiguration(?int $createdBy = null): array
    {
        $createdBy = $createdBy ?: creatorId();

        Settings::updateOrInsert(
            [
                'name' => self::NEW_USER_TEMPLATE_ACTION,
                'created_by' => $createdBy,
            ],
            [
                'value' => 1,
            ]
        );
        companySettingCacheForget($createdBy);

        $template = NotificationTemplates::where('action', self::NEW_USER_TEMPLATE_ACTION)
            ->where('type', 'mail')
            ->where('module', 'General')
            ->first();

        if (!$template) {
            $template = new NotificationTemplates();
            $template->action = self::NEW_USER_TEMPLATE_ACTION;
            $template->module = 'General';
            $template->type = 'mail';
            $template->from = config('app.name', 'TicketGo');
            $template->created_by = $createdBy;
            $template->save();
        }

        $defaultTemplate = self::newUserInviteTemplateDefinition();
        $language = NotificationTemplateLangs::where('parent_id', $template->id)
            ->where('lang', 'en')
            ->first();

        if (!$language) {
            $language = new NotificationTemplateLangs();
            $language->parent_id = $template->id;
            $language->lang = 'en';
            $language->module = 'General';
            $language->created_by = $createdBy;
        }

        if (empty($language->subject)) {
            $language->subject = $defaultTemplate['subject'];
        }

        if (empty($language->variables)) {
            $language->variables = $defaultTemplate['variables'];
        }

        if (empty($language->content)) {
            $language->content = $defaultTemplate['content'];
        }

        $language->save();

        return [$template, $language];
    }

    public static function buildNewUserInviteData(User $user): array
    {
        $token = Password::broker()->createToken($user);
        $lang = $user->lang ?: 'en';
        $setupUrl = route('password.reset', [
            'token' => $token,
            'lang' => $lang,
            'email' => $user->email,
        ]);

        return [
            'email' => $user->email,
            'user_name' => $user->name,
            'setup_url' => $setupUrl,
        ];
    }

    public static function newUserInviteTemplateDefinition(): array
    {
        return [
            'subject' => self::NEW_USER_TEMPLATE_SUBJECT,
            'variables' => json_encode([
                'App Name' => 'app_name',
                'Company Name' => 'company_name',
                'App Url' => 'app_url',
                'Email' => 'email',
                'User Name' => 'user_name',
                'Setup URL' => 'setup_url',
            ], JSON_PRETTY_PRINT),
            'content' => '<p>Hello {user_name},</p><p>Your account has been created for {app_name}.</p><p>Use the button below to set your password and activate your login.</p><p><a href="{setup_url}" style="background-color: #2d3748; color: white; padding: 10px 20px; text-align: center; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Set Your Password</a></p><p>If the button does not work, open this link: {setup_url}</p><p>Login email: {email}</p><p>{app_url}</p><p>Thanks,<br>{app_name}</p>',
        ];
    }

    public static function sendEmailTemplate($emailTemplate, $mailTo, $obj)
    {
        if ($emailTemplate === self::NEW_USER_TEMPLATE_ACTION) {
            self::ensureNewUserInviteConfiguration();
        }

        if (Auth::check()) {
            if (Auth::user()->isSuperAdmin()) {
                $usr = User::where('id', Auth::user()->id)->first();
            } else {
                $usr = User::where('id', Auth::user()->rootOwnerId())->first();
            }
        } else {
            $ticket = Ticket::where('id', $obj['originalTicketId'])->first();
            // Once Will reply from user side if ticket created by agent the it will return agent id
            $agentOrAdmin = User::where('id', $ticket->created_by)->first();
            $usr = User::where('id', $agentOrAdmin?->rootOwnerId())->first();
            if (empty($usr)) {
                $usr = User::where('id', $ticket->created_by)->first();
            }
        }
        unset($mailTo[$usr->id]);
        $mailTo = array_values($mailTo);
        $template = NotificationTemplates::where('action', $emailTemplate)->first();
        if (isset($template) && !empty($template)) {
            $settings = getCompanyAllSettings();
            $content = NotificationTemplateLangs::where('parent_id', '=', $template->id)->where('lang', 'LIKE', $usr->lang)->first();
            if (empty($content)) {
                $content = NotificationTemplateLangs::where('parent_id', '=', $template->id)->where('lang', 'LIKE', 'en')->first();
            }
            if (!empty($content->content)) {
                $content->content = self::replaceVariable($content->content, $obj);

                try {
                    setSMTPConfig();
                    Mail::to($mailTo)->send(new CommonEmailTemplate($content, $usr->id, $settings));
                } catch (\Exception $e) {
                    $error = __('E-Mail has been not sent due to SMTP configuration' .  $e->getMessage());
                }

                if (isset($error)) {
                    $arReturn = [
                        'is_success' => false,
                        'error' => $error,
                    ];
                } else {
                    $arReturn = [
                        'is_success' => true,
                        'error' => false,
                    ];
                }
            } else {
                $arReturn = [
                    'is_success' => false,
                    'error' => __('Mail Not Send, Email Template Content Not Found.'),
                ];
            }
            return $arReturn;
        } else {
            return [
                'is_success' => false,
                'error' => __('Mail Not Send. Email Template Not Found.'),
            ];
        }
    }

    public static function replaceVariable($content, $obj)
    {
        $arrVariable = [
            '{app_name}',
            '{company_name}',
            '{ticket_name}',
            '{ticket_id}',
            '{ticket_description}',
            '{app_url}',
            '{email}',
            '{password}',
            '{user_name}',
            '{setup_url}',
            '{ticket_url}',
            '{customer_email}',
            '{agent_email}',
            '{customer_name}',
            '{rating_url}',
        ];

        $arrValue    = [
            'app_name' => '-',
            'company_name' => '-',
            'ticket_name' => '-',
            'ticket_id' => '-',
            'ticket_description' => '-',
            'app_url' => '-',
            'email' => '-',
            'password' => '-',
            'user_name' => '-',
            'setup_url' => '-',
            'ticket_url' => '-',
            'customer_email' => '-',
            'agent_email' => '-',
            'customer_name' => '',
            'rating_url' => '',
        ];

        foreach ($obj as $key => $val) {
            $arrValue[$key] = $val;
        }


        $settings = getCompanyAllSettings();
        $company_name = isset($settings['company_name']) ? $settings['company_name'] : env('APP_NAME');

        $arrValue['app_name']     =  $company_name;
        $arrValue['company_name'] = isset($settings['company_name']) ? $settings['company_name'] : env('APP_NAME');;
        $arrValue['app_url']      = '<a href="' . env('APP_URL') . '" target="_blank">' . env('APP_URL') . '</a>';
        return str_replace($arrVariable, array_values($arrValue), $content);
    }
}
