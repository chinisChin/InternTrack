<?php
/**
 * ONE-TIME demo data loader. Open http://localhost/interntrack/database/seed.php in a browser.
 * It refuses to run when the accounts table is not empty. DELETE OR RENAME THIS FILE AFTER SEEDING.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/description_builder.php';

$pageTitle = 'Seed demo data';

/** Build a tiny but structurally valid one-page PDF, with a correct xref table. */
function seed_sample_pdf(): string
{
    $stream = "BT /F1 16 Tf 72 720 Td (InternTrack sample resume) Tj ET\n";
    $objects = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] "
            . "/Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n",
        "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n",
        "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }
    $xrefPosition = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1)
         . " /Root 1 0 R >>\nstartxref\n" . $xrefPosition . "\n%%EOF\n";
    return $pdf;
}

$mysqli = db();
$error = null;
$demoRows = [];
$seedCounts = ['employers' => 0, 'positions' => 0, 'students' => 0, 'applications' => 0];

$result = $mysqli->query('SELECT COUNT(*) AS total FROM accounts'); // No variables, so no prepare needed.
$existingAccounts = (int)$result->fetch_assoc()['total'];

if ($existingAccounts > 0) {
    $error = 'The accounts table already has ' . $existingAccounts
           . ' row(s). Refusing to seed twice: drop/recreate the database first if you want fresh demo data.';
} else {
    $demoHash = password_hash('Password123!', PASSWORD_DEFAULT); // One documented password for every demo user.
    $pdf = seed_sample_pdf();
    $writtenFiles = [];
    $inTransaction = false;

    // [email, company, industry, location, website, is_verified, first, last, job_title, phone]
    $employers = [
        ['hr.megaworld@example.test', 'MEGAWORLD CORPORATION', 'Real Estate', 'Makati City', 'https://www.megaworld.example.com', 1, 'MARIA', 'SANTOS', 'HR MANAGER', '0917 100 0001'],
        ['careers.globe@example.test', 'GLOBE TELECOM INC.', 'Telecommunications', 'Bonifacio Global City', 'https://www.globe.example.com', 1, 'JOSE', 'CRUZ', 'TALENT ACQUISITION HEAD', '0917 100 0002'],
        ['hr.smart@example.test', 'SMART COMMUNICATIONS INC.', 'Telecommunications', 'Mandaluyong City', 'https://www.smart.example.com', 1, 'ANA', 'REYES', 'RECRUITMENT LEAD', '0917 100 0003'],
        ['jobs.jollibee@example.test', 'JOLLIBEE FOODS CORPORATION', 'Food and Beverage', 'Quezon City', 'https://www.jollibee.example.com', 1, 'PEDRO', 'BAUTISTA', 'HR OFFICER', '0917 100 0004'],
        ['hr.accenture@example.test', 'ACCENTURE PHILIPPINES', 'Information Technology', 'Makati City', 'https://www.accenture.example.com', 1, 'LARA', 'VILLANUEVA', 'CAMPUS RECRUITER', '0917 100 0005'],
        ['hr.ayala@example.test', 'AYALA LAND INC.', 'Real Estate', 'Makati City', 'https://www.ayalaland.example.com', 1, 'MARK', 'DELA CRUZ', 'HR BUSINESS PARTNER', '0917 100 0006'],
        ['hr.meralco@example.test', 'MERALCO', 'Energy', 'Pasig City', 'https://www.meralco.example.com', 1, 'NINA', 'GARCIA', 'TALENT SPECIALIST', '0917 100 0007'],
        ['hr.sanmiguel@example.test', 'SAN MIGUEL CORPORATION', 'Conglomerate', 'Manila', 'https://www.sanmiguel.example.com', 0, 'LIZA', 'MENDOZA', 'HR SPECIALIST', '0917 100 0008'],
        ['hr.bdo@example.test', 'BDO UNIBANK INC.', 'Banking', 'Makati City', 'https://www.bdo.example.com', 0, 'RIZAL', 'SANTOS', 'RECRUITER', '0917 100 0009'],
        ['hr.unionbank@example.test', 'UNIONBANK OF THE PHILIPPINES', 'Banking', 'Pasig City', 'https://www.unionbank.example.com', 0, 'PAOLO', 'LIM', 'HR ASSOCIATE', '0917 100 0010'],
    ];

    // [employer index (0-based), title, type, allowance, setup, deadline, is_open, legacy description ignored]
    $positions = [
        [0, 'IT INTERN', 'Required Internship', '5000.00', 'On-site', null, 1, ''],
        [0, 'MARKETING INTERN', 'Voluntary Internship', '0.00', 'Hybrid', '2027-06-30', 1, ''],
        [0, 'FINANCE INTERN', 'Required Internship', '3000.00', 'On-site', '2020-05-01', 1, ''],
        [0, 'HR INTERN', 'Voluntary Internship', '0.00', 'On-site', null, 0, ''],
        [1, 'NETWORK ENGINEER INTERN', 'Required Internship', '6000.00', 'On-site', '2027-08-15', 1, ''],
        [1, 'DATA ANALYST INTERN', 'Required Internship', '4500.00', 'Remote', null, 1, ''],
        [1, 'CUSTOMER EXPERIENCE INTERN', 'Voluntary Internship', '0.00', 'Remote', '2027-07-01', 1, ''],
        [1, 'LEGAL INTERN', 'Required Internship', '0.00', 'Hybrid', '2020-03-10', 1, ''],
        [2, 'MOBILE DEVELOPER INTERN', 'Required Internship', '7000.00', 'Hybrid', '2027-09-30', 1, ''],
        [2, 'CONTENT WRITER INTERN', 'Voluntary Internship', '0.00', 'Remote', null, 1, ''],
        [2, 'QA TESTER INTERN', 'Required Internship', '3500.00', 'On-site', '2027-05-20', 1, ''],
        [2, 'OPERATIONS INTERN', 'Required Internship', '0.00', 'On-site', null, 0, ''],
        [3, 'KITCHEN OPERATIONS INTERN', 'Required Internship', '4000.00', 'On-site', '2027-10-01', 1, ''],
        [3, 'SOCIAL MEDIA INTERN', 'Voluntary Internship', '0.00', 'Remote', null, 1, ''],
        [3, 'SUPPLY CHAIN INTERN', 'Required Internship', '5500.00', 'Hybrid', '2027-11-15', 1, ''],
        [3, 'BRAND DESIGN INTERN', 'Voluntary Internship', '0.00', 'Hybrid', '2027-08-01', 1, ''],
        [4, 'SOFTWARE ENGINEERING INTERN', 'Required Internship', '8000.00', 'Hybrid', '2027-10-15', 1, ''],
        [4, 'CYBERSECURITY INTERN', 'Required Internship', '7500.00', 'On-site', '2027-09-01', 1, ''],
        [4, 'BUSINESS ANALYST INTERN', 'Required Internship', '6000.00', 'Remote', null, 1, ''],
        [4, 'UX RESEARCH INTERN', 'Voluntary Internship', '0.00', 'Remote', '2027-10-10', 1, ''],
        [5, 'PROJECT MANAGEMENT INTERN', 'Required Internship', '4500.00', 'On-site', '2027-07-20', 1, ''],
        [5, 'PROPERTY MARKETING INTERN', 'Voluntary Internship', '0.00', 'Hybrid', null, 1, ''],
        [5, 'ACCOUNTING INTERN', 'Required Internship', '3500.00', 'On-site', '2027-08-30', 1, ''],
        [5, 'SITE OPERATIONS INTERN', 'Required Internship', '0.00', 'On-site', null, 0, ''],
        [6, 'ELECTRICAL ENGINEERING INTERN', 'Required Internship', '6500.00', 'On-site', '2027-11-01', 1, ''],
        [6, 'IT SUPPORT INTERN', 'Required Internship', '3000.00', 'Hybrid', '2027-12-01', 1, ''],
        [6, 'SAFETY COMPLIANCE INTERN', 'Voluntary Internship', '0.00', 'On-site', null, 1, ''],
        [6, 'DATA ENTRY INTERN', 'Required Internship', '2000.00', 'On-site', null, 0, ''],
        [7, 'ACCOUNTING INTERN', 'Required Internship', '2500.00', 'On-site', null, 1, ''],
        [7, 'ADMIN SUPPORT INTERN', 'Voluntary Internship', '0.00', 'On-site', '2020-02-01', 1, ''],
        [7, 'PROCUREMENT INTERN', 'Required Internship', '3000.00', 'Hybrid', '2027-09-15', 1, ''],
        [7, 'CORPORATE COMMUNICATIONS INTERN', 'Voluntary Internship', '0.00', 'Remote', null, 1, ''],
        [8, 'BANKING OPERATIONS INTERN', 'Required Internship', '6500.00', 'On-site', '2027-07-31', 1, ''],
        [8, 'RISK ANALYST INTERN', 'Required Internship', '0.00', 'Remote', null, 1, ''],
        [8, 'CUSTOMER SERVICE INTERN', 'Required Internship', '4000.00', 'Hybrid', '2027-08-20', 1, ''],
        [8, 'FINANCE INTERN', 'Required Internship', '5000.00', 'On-site', null, 0, ''],
        [9, 'DIGITAL BANKING INTERN', 'Required Internship', '7000.00', 'Hybrid', '2027-10-05', 1, ''],
        [9, 'DATA ANALYST INTERN', 'Required Internship', '5500.00', 'Remote', null, 1, ''],
        [9, 'BRANCH OPERATIONS INTERN', 'Required Internship', '0.00', 'On-site', '2020-01-15', 1, ''],
        [9, 'PRODUCT DESIGN INTERN', 'Voluntary Internship', '0.00', 'Remote', '2027-09-25', 1, ''],
    ];

    // [email, first, last, course, year_level, phone]
    $students = [
        ['juan.cruz@example.test', 'JUAN', 'CRUZ', 'BSIT', '3rd', '0917 200 0001'],
        ['maria.santos@example.test', 'MARIA', 'SANTOS', 'BSBA', '4th', '0917 200 0002'],
        ['ana.reyes@example.test', 'ANA', 'REYES', 'BSIT', '2nd', '0917 200 0003'],
        ['ben.delosantos@example.test', 'BEN', 'DELOS SANTOS', 'BSCSE', '3rd', '0917 200 0004'],
        ['chris.yap@example.test', 'CHRIS', 'YAP', 'BSIT', '5th', '0917 200 0005'],
        ['lea.torres@example.test', 'LEA', 'TORRES', 'BSBA', '3rd', '0917 200 0006'],
        ['miguel.ramos@example.test', 'MIGUEL', 'RAMOS', 'BSIT', '4th', '0917 200 0007'],
        ['sofia.lim@example.test', 'SOFIA', 'LIM', 'BSCSE', '2nd', '0917 200 0008'],
        ['kyle.garcia@example.test', 'KYLE', 'GARCIA', 'BSIT', '1st', '0917 200 0009'],
        ['patricia.ong@example.test', 'PATRICIA', 'ONG', 'BSBA', '4th', '0917 200 0010'],
    ];

    // [student index, position index, status] — every status appears, including Withdrawn.
    $applications = [
        [0, 0, 'Applied'],        [1, 0, 'Interview/Exam'], [2, 1, 'Applied'],
        [3, 4, 'Accepted'],       [4, 5, 'Interview/Exam'], [5, 6, 'Applied'],
        [6, 8, 'Rejected'],       [7, 9, 'Withdrawn'],      [8, 10, 'Applied'],
        [9, 12, 'Accepted'],      [0, 13, 'Interview/Exam'],[1, 14, 'Rejected'],
        [2, 16, 'Applied'],       [3, 17, 'Withdrawn'],     [4, 18, 'Accepted'],
        [5, 19, 'Interview/Exam'],[6, 20, 'Applied'],       [7, 21, 'Rejected'],
        [8, 22, 'Withdrawn'],     [9, 24, 'Applied'],       [0, 25, 'Accepted'],
        [1, 26, 'Interview/Exam'],[2, 28, 'Rejected'],      [3, 30, 'Applied'],
        [4, 31, 'Withdrawn'],     [5, 32, 'Accepted'],      [6, 33, 'Interview/Exam'],
        [7, 34, 'Applied'],       [8, 36, 'Rejected'],      [9, 37, 'Withdrawn'],
        [0, 39, 'Applied'],       [1, 5, 'Rejected'],       [2, 18, 'Withdrawn'],
        [3, 32, 'Interview/Exam'],[4, 16, 'Applied'],       [5, 0, 'Accepted'],
        [6, 24, 'Withdrawn'],     [7, 12, 'Interview/Exam'],[8, 1, 'Rejected'],
        [9, 20, 'Accepted'],
    ];

    try {
        $mysqli->begin_transaction();
        $inTransaction = true;

        $employerIds = [];
        foreach ($employers as $e) {
            $email = $e[0];
            $role = 'Employer';
            $stmt = $mysqli->prepare('INSERT INTO accounts (email, password_hash, role) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $email, $demoHash, $role);
            $stmt->execute();
            $accountId = $stmt->insert_id;
            $stmt->close();
            $employerIds[] = $accountId;

            $first = $e[6]; $last = $e[7]; $jobTitle = $e[8]; $phone = $e[9];
            $company = $e[1]; $industry = $e[2]; $location = $e[3]; $website = $e[4]; $verified = $e[5];
            $stmt = $mysqli->prepare(
                'INSERT INTO employers (account_id, first_name, last_name, job_title, phone,
                                        company_name, industry, location, website, is_verified)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            // is_verified comes only from this seed script, never from a form (Rule 12).
            $stmt->bind_param('issssssssi', $accountId, $first, $last, $jobTitle, $phone,
                              $company, $industry, $location, $website, $verified);
            $stmt->execute();
            $stmt->close();

            $demoRows[] = [$email, 'Employer', $company . ($verified ? ' (verified)' : ' (not verified)')];
            $seedCounts['employers']++;
        }

        $positionIds = [];
        foreach ($positions as $p) {
            $employerId = $employerIds[$p[0]];
            $emp = $employers[$p[0]];
            $title = $p[1]; $type = $p[2]; $allowance = $p[3]; $setup = $p[4];
            $deadline = $p[5]; $isOpen = $p[6];
            $description = build_position_description([
                'position_title' => $title,
                'position_type' => $type,
                'allowance' => $allowance,
                'work_setup' => $setup,
                'application_deadline' => $deadline,
                'company_name' => $emp[1],
                'industry' => $emp[2],
                'location' => $emp[3],
            ]);
            $stmt = $mysqli->prepare(
                'INSERT INTO positions (employer_id, position_title, position_type, allowance,
                                        work_setup, application_deadline, is_open, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('isssssis', $employerId, $title, $type, $allowance, $setup,
                              $deadline, $isOpen, $description);
            $stmt->execute();
            $positionIds[] = $stmt->insert_id;
            $stmt->close();
            $seedCounts['positions']++;
        }

        $studentIds = [];
        foreach ($students as $s) {
            $email = $s[0]; $role = 'Student';
            $stmt = $mysqli->prepare('INSERT INTO accounts (email, password_hash, role) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $email, $demoHash, $role);
            $stmt->execute();
            $accountId = $stmt->insert_id;
            $stmt->close();
            $studentIds[] = $accountId;

            $first = $s[1]; $last = $s[2]; $phone = $s[5]; $course = $s[3]; $year = $s[4];
            $stmt = $mysqli->prepare(
                'INSERT INTO students (account_id, first_name, last_name, phone, course, year_level)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('isssss', $accountId, $first, $last, $phone, $course, $year);
            $stmt->execute();
            $stmt->close();

            $demoRows[] = [$email, 'Student', $first . ' ' . $last];
            $seedCounts['students']++;
        }

        foreach ($applications as $a) {
            $studentId = $studentIds[$a[0]];
            $positionId = $positionIds[$a[1]];
            $status = $a[2];

            // One generated PDF copy per application so "View resume" works for every seeded row.
            $filename = bin2hex(random_bytes(16)) . '.pdf';
            $absolute = RESUME_DIR . DIRECTORY_SEPARATOR . $filename;
            file_put_contents($absolute, $pdf);
            $writtenFiles[] = $absolute;
            $relative = 'resumes/' . $filename;

            $stmt = $mysqli->prepare(
                'INSERT INTO applications (student_id, position_id, resume_path, current_status) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('iiss', $studentId, $positionId, $relative, $status);
            $stmt->execute();
            $stmt->close();
            $seedCounts['applications']++;
        }

        $mysqli->commit();
        $inTransaction = false;
    } catch (mysqli_sql_exception $e) {
        if ($inTransaction) {
            $mysqli->rollback(); // Keep the database empty if any insert fails.
        }
        foreach ($writtenFiles as $file) {
            @unlink($file); // Do not leave orphan PDFs behind after a rollback.
        }
        error_log('Seeding failed: ' . $e->getMessage());
        $error = 'Seeding failed. Check the server log and import database/interntrack_db.sql again.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h1 class="h5 mb-0"><i class="bi bi-database-add me-2" aria-hidden="true"></i>Demo data created</h1>
                </div>
                <div class="card-body p-4">
                    <p class="mb-3">
                        Seeded
                        <strong><?= e($seedCounts['employers']) ?></strong> employers,
                        <strong><?= e($seedCounts['positions']) ?></strong> positions,
                        <strong><?= e($seedCounts['students']) ?></strong> students and
                        <strong><?= e($seedCounts['applications']) ?></strong> applications
                        covering all five statuses.
                    </p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Email</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Details</th>
                                    <th scope="col">Password</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demoRows as $row): ?>
                                    <tr>
                                        <td><?= e($row[0]) ?></td>
                                        <td><?= e($row[1]) ?></td>
                                        <td><?= e($row[2]) ?></td>
                                        <td><code>Password123!</code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-warning mt-4 mb-0" role="alert">
                        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                        <strong>Delete or rename <code>database/seed.php</code> now.</strong>
                        Seeding is one-time only; refresh will be refused while accounts exist.
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
