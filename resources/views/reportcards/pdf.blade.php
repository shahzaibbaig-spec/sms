<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report Card</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 28px;
            line-height: 1.35;
        }
        .header-table, .details-table, .summary-table, .marks-table, .remarks-table, .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .logo-wrap {
            width: 80px;
        }
        .logo-wrap img {
            width: 72px;
            height: 72px;
            object-fit: contain;
        }
        .school-title {
            font-size: 22px;
            font-weight: 700;
            color: {{ $accentColor }};
            margin: 0;
            padding: 0;
        }
        .school-subtitle {
            font-size: 12px;
            color: #4b5563;
            margin-top: 4px;
        }
        .report-tag {
            text-align: right;
            font-size: 11px;
            color: #6b7280;
        }
        .section-title {
            margin-top: 16px;
            margin-bottom: 6px;
            font-weight: 700;
            color: {{ $accentColor }};
            font-size: 13px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 4px;
        }
        .details-table td {
            border: 1px solid #e5e7eb;
            padding: 6px 8px;
        }
        .label {
            width: 22%;
            background: #f9fafb;
            color: #4b5563;
            font-weight: 600;
        }
        .marks-table th {
            background: {{ $accentColor }};
            color: #ffffff;
            border: 1px solid #d1d5db;
            padding: 7px 6px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .2px;
        }
        .marks-table td {
            border: 1px solid #e5e7eb;
            padding: 6px;
            vertical-align: top;
        }
        .marks-table tfoot td {
            font-weight: 700;
            background: #f9fafb;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .remarks-table td {
            border: 1px solid #e5e7eb;
            padding: 8px;
            vertical-align: top;
        }
        .summary-table td {
            border: 1px solid #e5e7eb;
            padding: 7px 8px;
        }
        .summary-label {
            background: #f9fafb;
            color: #4b5563;
            font-weight: 600;
            width: 25%;
        }
        .signature-box {
            border-top: 1px solid #374151;
            width: 180px;
            text-align: center;
            font-size: 11px;
            padding-top: 4px;
            margin-top: 38px;
        }
        .signature-img {
            height: 42px;
            display: block;
            margin: 0 auto 4px auto;
        }
        .muted {
            color: #6b7280;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="logo-wrap">
                @if ($schoolLogoDataUri)
                    <img src="{{ $schoolLogoDataUri }}" alt="School Logo">
                @endif
            </td>
            <td>
                <p class="school-title">{{ $schoolName }}</p>
                @if (! empty($schoolAddress))
                    <div class="school-subtitle">{{ $schoolAddress }}</div>
                @endif
                <div class="school-subtitle">Official Student Report Card</div>
            </td>
            <td class="report-tag">
                <div><strong>Term:</strong> {{ $reportCard->term }}</div>
                <div><strong>Status:</strong> {{ ucfirst((string) $reportCard->status) }}</div>
                <div><strong>Generated:</strong> {{ $generatedAt->format('Y-m-d H:i') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Student Details</div>
    <table class="details-table">
        <tr>
            <td class="label">Student Name</td>
            <td>{{ $reportCard->student?->full_name ?? 'N/A' }}</td>
            <td class="label">Admission No</td>
            <td>{{ $reportCard->student?->admission_no ?: $reportCard->student?->admission_number ?: 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Academic Year</td>
            <td>{{ $reportCard->academicYear?->name ?? 'N/A' }}</td>
            <td class="label">Class / Section</td>
            <td>{{ $reportCard->schoolClass?->name ?? 'N/A' }} {{ $reportCard->section?->name ?? '' }}</td>
        </tr>
    </table>

    <div class="section-title">Subject-wise Performance</div>
    <table class="marks-table">
        <thead>
            <tr>
                <th style="width: 34%;">Subject</th>
                <th style="width: 14%;">Total</th>
                <th style="width: 14%;">Obtained</th>
                <th style="width: 14%;">%</th>
                <th style="width: 12%;">Grade</th>
                <th style="width: 12%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reportCard->reportCardSubjects as $subjectRow)
                <tr>
                    <td>
                        {{ $subjectRow->subject?->name ?? 'N/A' }}
                        @if (! empty($subjectRow->subject?->code))
                            <span class="muted">({{ $subjectRow->subject->code }})</span>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format((float) $subjectRow->total_marks, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $subjectRow->obtained_marks, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $subjectRow->percentage, 2) }}</td>
                    <td class="text-center">{{ $subjectRow->grade ?: '-' }}</td>
                    <td>{{ $subjectRow->remarks ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">No subject marks available.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td class="text-right"><strong>Totals</strong></td>
                <td class="text-right">{{ number_format((float) $reportCard->total_marks, 2) }}</td>
                <td class="text-right">{{ number_format((float) $reportCard->obtained_marks, 2) }}</td>
                <td class="text-right">{{ number_format((float) $reportCard->percentage, 2) }}</td>
                <td class="text-center">{{ $reportCard->overall_grade ?: '-' }}</td>
                <td>-</td>
            </tr>
        </tfoot>
    </table>

    <div class="section-title">Summary</div>
    <table class="summary-table">
        <tr>
            <td class="summary-label">Overall Percentage</td>
            <td>{{ number_format((float) $reportCard->percentage, 2) }}%</td>
            <td class="summary-label">Overall Grade</td>
            <td>{{ $reportCard->overall_grade ?: '-' }}</td>
        </tr>
        @if ($showGpa)
            <tr>
                <td class="summary-label">Overall GPA</td>
                <td>{{ $overallGpa !== null ? number_format((float) $overallGpa, 2) : '-' }}</td>
                <td class="summary-label">Approved At</td>
                <td>{{ $reportCard->approved_at?->format('Y-m-d H:i') ?? '-' }}</td>
            </tr>
        @endif
        @if ($reportCard->template?->show_attendance)
            <tr>
                <td class="summary-label">Attendance Percentage</td>
                <td>{{ $reportCard->attendance_percentage !== null ? number_format((float) $reportCard->attendance_percentage, 2).'%' : '-' }}</td>
                <td class="summary-label">Approved At</td>
                <td>{{ $reportCard->approved_at?->format('Y-m-d H:i') ?? '-' }}</td>
            </tr>
        @endif
    </table>

    @if ($showRemarks && ($reportCard->template?->show_teacher_remarks || $showPrincipalRemarks))
        <div class="section-title">Remarks</div>
        <table class="remarks-table">
            @if ($reportCard->template?->show_teacher_remarks)
                <tr>
                    <td style="width: 20%; background: #f9fafb; font-weight: 600;">Teacher Remark</td>
                    <td>{{ $reportCard->teacher_remark ?: '-' }}</td>
                </tr>
            @endif
            @if ($showPrincipalRemarks)
                <tr>
                    <td style="width: 20%; background: #f9fafb; font-weight: 600;">Principal Remark</td>
                    <td>{{ $reportCard->principal_remark ?: '-' }}</td>
                </tr>
            @endif
        </table>
    @endif

    <table class="footer-table" style="margin-top: 40px;">
        <tr>
            <td style="width: 50%;">
                <div class="signature-box">
                    Teacher Signature
                </div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div class="signature-box" style="margin-left: auto;">
                    @if ($reportCard->template?->show_principal_signature && $principalSignatureDataUri)
                        <img class="signature-img" src="{{ $principalSignatureDataUri }}" alt="Principal Signature">
                    @endif
                    Principal Signature
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
