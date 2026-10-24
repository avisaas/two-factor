<?php

return [
    'form' => [
        'toolbar' => [
            'buttons' => [
                'save' => [
                    'label'                   => 'lang:igniter::admin.button_save',
                    'class'                   => 'btn btn-primary',
                    'data-request'            => 'onSave',
                    'data-progress-indicator' => 'lang:igniter::admin.text_saving',
                ],
            ],
        ],
        'tabs' => [
            'fields' => [
                'database_status' => [
                    'tab' => 'Database Health',
                    'label' => 'Database Status',
                    'type' => 'partial',
                    'path' => 'avisaas.twofactor::partials.database_status',
                    'cssClass' => 'col-md-12',
                ],

                
                'setup_panel' => [
                    'tab'      => 'Setup',
                    'label'    => '',
                    'type'     => 'partial',
                    'path'     => 'avisaas.twofactor::partials.setup_panel',
                    'cssClass' => 'col-md-12',
                ],

                
                'website_domain' => [
                    'tab'      => 'License',
                    'label'    => 'Website Domain',
                    'type'     => 'text',
                    'disabled' => true,
                    'default'  => env('APP_URL'),
                    'comment'  => 'Your website domain (read-only).',
                    'cssClass' => 'col-md-6',
                ],

                
                'enable_2fa' => [
                    'tab'      => 'General',
                    'label'    => 'Enable Two Factor Authentication',
                    'type'     => 'switch',
                    'default'  => false,
                    'comment'  => 'Require all admin users with 2FA configured to verify before accessing the dashboard.',
                    'cssClass' => 'col-md-6',
                ],

                
                'sms_provider' => [
                    'tab'      => 'SMS',
                    'label'    => 'SMS Provider',
                    'type'     => 'select',
                    'options'  => [
                        ''       => '— Disabled —',
                        'twilio' => 'Twilio',
                        'vonage' => 'Vonage (Nexmo)',
                    ],
                    'default'  => '',
                    'comment'  => 'Choose the SMS provider for phone-based 2FA codes.',
                    'cssClass' => 'col-md-6',
                ],

                
                'twilio_sid' => [
                    'tab'      => 'SMS',
                    'label'    => 'Twilio Account SID',
                    'type'     => 'text',
                    'comment'  => 'Required when Twilio is selected.',
                    'cssClass' => 'col-md-6',
                ],
                'twilio_auth_token' => [
                    'tab'      => 'SMS',
                    'label'    => 'Twilio Auth Token',
                    'type'     => 'text',
                    'comment'  => 'Required when Twilio is selected.',
                    'cssClass' => 'col-md-6',
                ],
                'twilio_from_number' => [
                    'tab'      => 'SMS',
                    'label'    => 'Twilio From Number',
                    'type'     => 'text',
                    'comment'  => 'Your Twilio phone number (e.g. +1234567890).',
                    'cssClass' => 'col-md-6',
                ],

                
                'vonage_api_key' => [
                    'tab'      => 'SMS',
                    'label'    => 'Vonage API Key',
                    'type'     => 'text',
                    'comment'  => 'Required when Vonage is selected.',
                    'cssClass' => 'col-md-6',
                ],
                'vonage_api_secret' => [
                    'tab'      => 'SMS',
                    'label'    => 'Vonage API Secret',
                    'type'     => 'text',
                    'comment'  => 'Required when Vonage is selected.',
                    'cssClass' => 'col-md-6',
                ],
                'vonage_from' => [
                    'tab'      => 'SMS',
                    'label'    => 'Vonage From Name/Number',
                    'type'     => 'text',
                    'default'  => 'Avisaas',
                    'comment'  => 'Sender ID shown on the SMS (e.g. Avisaas or +1234567890).',
                    'cssClass' => 'col-md-6',
                ],
            ],
        ],

        'fields' => [],

        'rules' => [],
    ],
];
