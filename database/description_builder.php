<?php
/**
 * Build a detailed, realistic internship description.
 * Input is a position row joined with employer fields.
 */
function build_position_description(array $p): string
{
    $title    = trim((string)($p['position_title'] ?? $p['title'] ?? 'INTERN'));
    $company  = trim((string)($p['company_name'] ?? 'THE COMPANY'));
    $industry = trim((string)($p['industry'] ?? 'General'));
    $location = trim((string)($p['location'] ?? 'the Philippines'));
    $setup    = trim((string)($p['work_setup'] ?? 'On-site'));
    $type     = trim((string)($p['position_type'] ?? 'Required Internship'));
    $deadline = $p['application_deadline'] ?? $p['deadline'] ?? null;
    $allowance = (float)($p['allowance'] ?? 0);

    $allowanceText = $allowance > 0
        ? 'PHP ' . number_format($allowance, 2) . ' monthly allowance'
        : 'No allowance';
    $deadlineText = ($deadline === null || $deadline === '')
        ? 'No fixed deadline (apply while the post is open)'
        : 'Apply on or before ' . date('F j, Y', strtotime((string)$deadline));

    // Small deterministic variety so posts do not all read the same.
    $seed = abs(crc32($title . '|' . $company . '|' . $type));
    $slots = [1, 2, 3, 4, 5][$seed % 5];
    $hours = [300, 486, 600][$seed % 3];
    $schedule = ['Monday to Friday, 8 hours/day', 'Monday to Friday, 8:00 AM to 5:00 PM', 'Weekdays, 8 hours/day'][$seed % 3];
    $start = ['June 2027', 'July 2027', 'August 2027'][$seed % 3];
    $end   = ['August 2027', 'September 2027', 'October 2027'][$seed % 3];

    $industryLower = mb_strtolower($industry, 'UTF-8');
    $titleLower = mb_strtolower($title, 'UTF-8');

    if (strpos($industryLower, 'bank') !== false || strpos($industryLower, 'finance') !== false) {
        $aboutCompany = "{$company} operates in the {$industry} sector in {$location}, serving customers with regulated financial services. The team values accuracy, confidentiality, and professional service in day-to-day work.";
        $walkaway = ['Exposure to professional banking workflows', 'Mentoring from experienced staff', 'Certificate of completion and evaluation'];
    } elseif (strpos($industryLower, 'telecom') !== false || strpos($industryLower, 'technology') !== false || strpos($titleLower, 'developer') !== false || strpos($titleLower, 'it') !== false || strpos($titleLower, 'data') !== false) {
        $aboutCompany = "{$company} is a {$industry} organization based in {$location}, known for building and supporting reliable digital services. Interns work with teams that value clear communication, practical problem-solving, and steady improvement.";
        $walkaway = ['Hands-on experience with real team workflows', 'Mentoring and feedback from a supervisor', 'Certificate of completion and possible job offer'];
    } elseif (strpos($industryLower, 'food') !== false || strpos($industryLower, 'hospitality') !== false) {
        $aboutCompany = "{$company} is part of the {$industry} industry in {$location}, serving customers through fast-paced daily operations. The workplace emphasizes teamwork, service quality, and safe, consistent processes.";
        $walkaway = ['Practical operations experience', 'Supervisor evaluation and certificate', 'Strong foundation for future service roles'];
    } else {
        $aboutCompany = "{$company} is a {$industry} organization in {$location} with a focus on dependable day-to-day operations. Interns are guided by staff who value professionalism, accountability, and learning by doing.";
        $walkaway = ['Real workplace exposure', 'Mentoring and end-of-internship evaluation', 'Certificate of completion'];
    }

    $roleFocus = "As a {$title}, you will support the team with supervised tasks related to the role. You will learn how the work is planned, documented, and reviewed in a professional setting.";
    if (strpos($titleLower, 'marketing') !== false || strpos($titleLower, 'social') !== false || strpos($titleLower, 'content') !== false) {
        $roleFocus = "As a {$title}, you will help the team prepare content, track campaign materials, and organize simple reports. The role is a good fit for students who want hands-on exposure to communications work.";
        $responsibilities = ['Assist in preparing content or campaign materials', 'Organize schedules, files, and simple reports', 'Coordinate with the team on assigned tasks', 'Track feedback and update documentation', 'Support day-to-day communications activities'];
        $requirements = ['Currently enrolled in a related course', 'Clear written and verbal communication', 'Comfortable using basic productivity tools', 'Willing to learn and follow feedback'];
    } elseif (strpos($titleLower, 'developer') !== false || strpos($titleLower, 'it') !== false || strpos($titleLower, 'qa') !== false || strpos($titleLower, 'data') !== false || strpos($titleLower, 'cloud') !== false || strpos($titleLower, 'network') !== false) {
        $responsibilities = ['Assist with assigned technical tasks under supervision', 'Document findings, changes, or test results clearly', 'Join team check-ins and report progress', 'Follow coding, testing, or support procedures', 'Help troubleshoot simple issues as guided'];
        $requirements = ['Currently enrolled in IT/CS or a related course', 'Basic understanding of relevant tools or concepts', 'Careful attention to detail', 'Willingness to learn and ask questions'];
    } elseif (strpos($titleLower, 'finance') !== false || strpos($titleLower, 'account') !== false || strpos($titleLower, 'bank') !== false || strpos($titleLower, 'risk') !== false) {
        $responsibilities = ['Assist with records, reports, or data checks', 'Organize documents and verify basic details', 'Support routine team transactions or reviews', 'Maintain confidentiality of sensitive information', 'Prepare simple summaries for supervisors'];
        $requirements = ['Currently enrolled in a business or finance-related course', 'Comfortable with numbers and spreadsheets', 'High attention to accuracy and confidentiality', 'Professional communication skills'];
    } else {
        $responsibilities = ['Support daily tasks assigned by the supervisor', 'Prepare simple reports or documentation', 'Coordinate with team members on schedules and deliverables', 'Observe and follow workplace procedures', 'Ask questions and apply feedback during the internship'];
        $requirements = ['Currently enrolled in a related course', 'Good communication and time management', 'Willingness to learn in a professional setting', 'Able to follow instructions and meet deadlines'];
    }

    $docs = [
        'PUP CCIS endorsement letter / MOA (prepared outside InternTrack)',
        'Updated resume (PDF)',
        'School ID or valid student identification',
        'Medical certificate from a clinic or school physician',
        'NBI or barangay clearance, if required by the employer',
    ];

    if ($setup === 'Remote') {
        $arrangement = [
            'Work setup: Remote, with regular online check-ins',
            'Schedule: ' . $schedule . ' (Philippine time)',
            'Equipment: intern provides a reliable computer and internet connection',
            'Dress code: presentable attire for video calls',
            'Supervision: tasks and feedback handled by an assigned supervisor',
        ];
    } elseif ($setup === 'Hybrid') {
        $arrangement = [
            'Work setup: Hybrid, with at least 2 days onsite in ' . $location,
            'Schedule: ' . $schedule,
            'Equipment: company provides onsite workstation; intern brings personal device when remote if needed',
            'Dress code: business casual onsite, presentable for online meetings',
            'Supervision: assigned supervisor for onsite and remote tasks',
        ];
    } else {
        $arrangement = [
            'Work setup: On-site in ' . $location,
            'Schedule: ' . $schedule,
            'Equipment: company provides necessary onsite tools or workstation access',
            'Dress code: business casual or company-prescribed attire',
            'Supervision: daily guidance from an assigned supervisor',
        ];
    }

    $lines = [];
    $lines[] = '## About this internship';
    $lines[] = '- Type: ' . $type;
    $lines[] = '- Slots available: ' . $slots;
    $lines[] = '- Allowance: ' . $allowanceText;
    $lines[] = '- Schedule: ' . $schedule;
    $lines[] = '- Target start/end: ' . $start . ' to ' . $end;
    $lines[] = '- Required OJT hours: ' . $hours . ' hours';
    $lines[] = '- Application window: ' . $deadlineText;
    $lines[] = '';
    $lines[] = '## About the company';
    $lines[] = $aboutCompany;
    $lines[] = '';
    $lines[] = '## About the role';
    $lines[] = $roleFocus;
    $lines[] = '';
    $lines[] = '## Key responsibilities';
    foreach ($responsibilities as $item) { $lines[] = '- ' . $item; }
    $lines[] = '';
    $lines[] = '## Requirements';
    foreach ($requirements as $item) { $lines[] = '- ' . $item; }
    $lines[] = '';
    $lines[] = '## Documents to prepare outside InternTrack';
    foreach ($docs as $item) { $lines[] = '- ' . $item; }
    $lines[] = '';
    $lines[] = '## Work arrangement';
    foreach ($arrangement as $item) { $lines[] = '- ' . $item; }
    $lines[] = '';
    $lines[] = '## What you walk away with';
    foreach ($walkaway as $item) { $lines[] = '- ' . $item; }

    $text = implode("\n", $lines);
    if (mb_strlen($text, 'UTF-8') > 2200) {
        $text = mb_substr($text, 0, 2197, 'UTF-8') . '...';
    }
    return $text;
}
