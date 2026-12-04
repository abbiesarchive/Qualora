<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isStatusUpdate ? __('Application status updated') : __('Application tracked') }} - {{ config('app.name', 'Qualora') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #FBF6EF; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #2D2230;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #FBF6EF; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; background-color: #FFFFFF; border-radius: 20px; border: 1px solid #F3EADD; overflow: hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="padding: 28px 32px 20px; border-bottom: 1px solid #F3EADD;">
                            <p style="margin: 0; font-size: 20px; font-weight: 700; color: #D45F4A; letter-spacing: -0.02em;">
                                {{ config('app.name', 'Qualora') }}
                            </p>
                            <h1 style="margin: 10px 0 0; font-size: 22px; line-height: 1.3; color: #2D2230;">
                                {{ $isStatusUpdate ? __('Your scholarship application status has been updated') : __('Your scholarship application is now being tracked') }}
                            </h1>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding: 24px 32px;">
                            <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6; color: #2D2230;">
                                {{ __('Hi :name,', ['name' => $user->name]) }}
                            </p>
                            <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #6B5B6E;">
                                @if ($isStatusUpdate)
                                    {{ __('We have updated the tracked status for your scholarship application below. You can keep monitoring key dates anytime from your dashboard.') }}
                                @else
                                    {{ __('Your scholarship application has been recorded in Qualora so you can easily monitor deadlines and announcement dates.') }}
                                @endif
                            </p>

                            {{-- Summary Card --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #FBF6EF; border: 1px solid #F3EADD; border-radius: 14px; padding: 18px 20px;">
                                <tr>
                                    <td style="padding-bottom: 10px;">
                                        <p style="margin: 0; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #6B5B6E;">
                                            {{ __('Scholarship') }}
                                        </p>
                                        <p style="margin: 4px 0 0; font-size: 16px; font-weight: 700; color: #2D2230;">
                                            {{ $scholarship->name }}
                                        </p>
                                        <p style="margin: 2px 0 0; font-size: 13px; color: #6B5B6E;">
                                            {{ $scholarship->provider }}
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; border-top: 1px solid #F3EADD;">
                                        <span style="font-size: 12px; color: #6B5B6E;">{{ __('Current Application Status') }}:</span><br>
                                        <span style="display: inline-block; margin-top: 6px; padding: 4px 12px; border-radius: 999px; background-color: #FFE3DA; color: #8F3C2E; font-size: 12px; font-weight: 700;">
                                            {{ $application->status_label }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; border-top: 1px solid #F3EADD; font-size: 13px; line-height: 1.7; color: #2D2230;">
                                        <strong>{{ __('Date submitted:') }}</strong> {{ $application->applied_at->translatedFormat('d M Y') }}<br>
                                        @if ($application->registration_number)
                                            <strong>{{ __('Registration no.:') }}</strong> {{ $application->registration_number }}<br>
                                        @endif
                                        @if ($scholarship->deadline)
                                            <strong>{{ __('Deadline') }}:</strong> {{ $scholarship->deadline->translatedFormat('d M Y') }}<br>
                                        @endif
                                        @if ($scholarship->announcement_date)
                                            <strong>{{ __('Announcement') }}:</strong> {{ $scholarship->announcement_date->translatedFormat('d M Y') }}
                                            @if ($scholarship->days_until_announcement !== null && $scholarship->days_until_announcement > 0)
                                                ({{ __(':count days remaining', ['count' => $scholarship->days_until_announcement]) }})
                                            @endif
                                            <br>
                                        @endif
                                        @if ($application->notes)
                                            <strong>{{ __('Notes') }}:</strong> {{ $application->notes }}
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            {{-- Action Links (URI Implementation) --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top: 24px;">
                                <tr>
                                    <td align="center" style="padding-bottom: 12px;">
                                        <a href="{{ $scholarshipUrl }}" style="display: inline-block; padding: 12px 24px; border-radius: 999px; background-color: #E8745F; color: #FFFFFF; font-size: 14px; font-weight: 600; text-decoration: none;">
                                            {{ __('View Scholarship Details') }}
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="font-size: 13px; color: #6B5B6E;">
                                        <a href="{{ $dashboardUrl }}" style="color: #B34A38; font-weight: 600; text-decoration: underline;">
                                            {{ __('Open Application Tracker') }}
                                        </a>
                                        &nbsp;&middot;&nbsp;
                                        <a href="{{ $scholarship->apply_url }}" style="color: #B34A38; font-weight: 600; text-decoration: underline;">
                                            {{ __('Visit official website') }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding: 18px 32px; background-color: #FBF6EF; border-top: 1px solid #F3EADD; font-size: 12px; line-height: 1.5; color: #6B5B6E; text-align: center;">
                            {{ __('Always verify requirements and deadlines on the official scholarship website.') }}<br>
                            &copy; {{ date('Y') }} {{ config('app.name', 'Qualora') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
