@php
    $font = "'Plus Jakarta Sans',Arial,Helvetica,sans-serif";
    $mono = "'Space Mono','Courier New',monospace";
    $navy = '#071D4A';
    $eventDate = $application->event?->eventDateLabel() ?? '—';
    $details = [
        ['Driver Name', $application->fullName(), $application->fullName()],
        ['Discipline', $application->discipline_name, $application->discipline_name],
        ['Round', $application->round ?? '—', $application->round ?? '—'],
        ['Valid For', $eventDate, $eventDate],
    ];
    $label = "font-size:10px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#64748b;";
    $cell = 'padding:14px;vertical-align:top;';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>Your Day License</title>
    <style>
        @media only screen and (max-width: 480px) {
            .outer { padding: 12px 8px !important; }
            .pad { padding: 18px 16px !important; }
            .title { font-size: 20px !important; }
            .d-grid { display: none !important; }
            .m-rows { display: table !important; width: 100% !important; max-height: none !important; overflow: visible !important; }
            .btn-wrap { width: 100% !important; }
            .btn { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:{{ $font }};color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="outer" style="background:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(15,23,42,0.08);">
                    {{-- Header --}}
                    <tr>
                        <td class="pad" style="background:{{ $navy }};background-image:linear-gradient(135deg,#071D4A 0%,#0B2A66 100%);padding:24px;color:#ffffff;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#FFD200;border-radius:4px;padding:3px 8px;font-size:10px;font-weight:bold;letter-spacing:0.5px;color:{{ $navy }};">DIGITAL LICENSE</td>
                                    <td style="padding-left:10px;font-size:11px;font-weight:bold;letter-spacing:0.5px;color:#cbd5e1;">AAP MOTORSPORTS</td>
                                </tr>
                            </table>
                            <div class="title" style="margin-top:10px;font-size:24px;line-height:1.25;font-weight:800;color:#ffffff;">Official Day License Issued</div>
                        </td>
                    </tr>
                    <tr><td style="height:4px;line-height:4px;font-size:0;background:#FFD200;">&nbsp;</td></tr>

                    <tr>
                        <td class="pad" style="padding:24px;">
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.5;">Hi <strong style="color:{{ $navy }};">{{ $application->first_name }}</strong>, your Day License is now active and ready to use.</p>

                            {{-- Details --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:12px;border-collapse:separate;">
                                <tr>
                                    <td style="padding:12px 14px;border-bottom:1px solid #e2e8f0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="vertical-align:middle;">
                                                    <span style="{{ $label }}">License No.</span>
                                                    <span style="margin-left:8px;font-family:{{ $mono }};font-size:16px;font-weight:bold;color:{{ $navy }};">{{ $application->license_no }}</span>
                                                </td>
                                                <td align="right" style="vertical-align:middle;">
                                                    <span style="display:inline-block;background:#dcfce7;border:1px solid #bbf7d0;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:bold;color:#15803d;">&#9679; Active</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0;">
                                        {{-- Tablet / desktop: 2 x 2 grid --}}
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="d-grid" style="table-layout:fixed;">
                                            @foreach (array_chunk($details, 2) as $row)
                                                <tr>
                                                    @foreach ($row as $i => [$name, $value])
                                                        <td width="50%" style="{{ $cell }}{{ $i === 0 ? 'border-right:1px solid #e2e8f0;' : '' }}{{ $loop->parent->first ? '' : 'border-top:1px solid #e2e8f0;' }}">
                                                            <div style="{{ $label }}">{{ $name }}</div>
                                                            <div style="margin-top:4px;font-size:14px;font-weight:bold;color:{{ $navy }};">{{ $value }}</div>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </table>

                                        {{-- Mobile: label / value rows, swapped in by the media query --}}
                                        <!--[if !mso]><!-->
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="m-rows" style="display:none;mso-hide:all;max-height:0;overflow:hidden;">
                                            @foreach ($details as [$name, , $short])
                                                <tr>
                                                    <td style="padding:11px 14px;font-size:12px;color:#64748b;{{ $loop->first ? '' : 'border-top:1px solid #e2e8f0;' }}">{{ $name }}</td>
                                                    <td align="right" style="padding:11px 14px;font-size:13px;font-weight:bold;color:{{ $navy }};{{ $loop->first ? '' : 'border-top:1px solid #e2e8f0;' }}">{{ $short }}</td>
                                                </tr>
                                            @endforeach
                                        </table>
                                        <!--<![endif]-->
                                    </td>
                                </tr>
                            </table>

                            {{-- Button --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" class="btn-wrap" style="margin:24px auto;">
                                <tr>
                                    <td align="center" style="background:#FFD200;border-radius:12px;">
                                        <a href="{{ $licenseUrl }}" class="btn" style="display:inline-block;padding:14px 32px;color:{{ $navy }};font-family:{{ $font }};font-weight:800;font-size:15px;text-decoration:none;">&#129706;&nbsp; Open your Day License &nbsp;&rarr;</a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Race-day tip --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fefce8;border:1px solid #fde68a;border-radius:12px;border-collapse:separate;">
                                <tr>
                                    <td width="34" style="padding:14px 0 14px 14px;vertical-align:top;">
                                        <div style="width:30px;height:30px;line-height:30px;border-radius:8px;background:{{ $navy }};color:#FFD200;font-size:16px;text-align:center;">&#9638;</div>
                                    </td>
                                    <td style="padding:14px;font-size:13px;line-height:1.6;color:#475569;">
                                        Your Day License is valid for every day of the event. Keep it and its gate QR ready at the gate for verification.
                                        You can also <strong style="color:{{ $navy }};">save it as an image</strong> from the license page in case the venue has weak signal.
                                    </td>
                                </tr>
                            </table>

                            {{-- Note --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;border-collapse:separate;">
                                <tr>
                                    <td style="padding:14px;font-size:12px;line-height:1.6;color:#475569;">
                                        <strong style="color:{{ $navy }};">Note:</strong> This Day License is personal and non-transferable. Keep this email&mdash;the link is your copy of the license, so please do not share your link with others.
                                        <div style="margin-top:8px;color:#94a3b8;">Didn't apply for this license? You can safely ignore this email, or contact AAP Motorsports for assistance.</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                <p style="margin:16px 0 0;font-size:11px;color:#94a3b8;">Automobile Association Philippines · FIA Affiliated National Sporting Authority</p>
            </td>
        </tr>
    </table>
</body>
</html>
