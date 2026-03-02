# Moodle 5.1 Scholarship Plugin — Complete Build Guide
### PayPal Integration · Email Delivery · Auto-Expiry

> **Plugin type:** Local plugin + Custom Availability Condition  
> **Directories:** `local/scholarship` + `availability/condition/scholarship`  
> **Moodle version:** 5.1+  
> **Payment gateway:** PayPal (via Moodle core `paygw_paypal`)

---

## Architecture Overview

```
Admin issues code
        ↓
Code stored in DB (bound to student email, 1-year expiry)
        ↓
Code auto-emailed to student AND shown on admin page (copy-like UI)
        ↓
Student clicks link in email or visits /local/scholarship/redeem.php
        ↓
System validates: code exists + unused + email matches + not expired
        ↓
Code marked redeemed, locked to user ID
        ↓
Scheduled task runs nightly:
  - Expires codes older than 1 year
  - Expires codes where student has had no Moodle activity for 180 days
        ↓
Availability condition checks scholarship OR PayPal payment
        ↓
Exam unlocks for either paying students or scholarship holders
```

---

## Expiry Rules

| Rule | Detail |
|---|---|
| **Hard expiry** | 1 year (365 days) from `timeredeemed` date |
| **Inactivity expiry** | Student has no Moodle `lastaccess` activity for 180 days (configurable) |
| **Unredeemed codes** | Expire 90 days after issue if never redeemed |
| **Revocation** | Admin can manually revoke at any time |
| **Grace period** | 7-day warning email before hard expiry |

---

## Full File Structure

```
moodle/local/scholarship/
├── classes/
│   ├── manager.php               ← Core business logic
│   ├── mailer.php                ← Email delivery
│   ├── task/
│   │   └── expire_scholarships.php  ← Scheduled expiry task
│   └── privacy/
│       └── provider.php          ← GDPR compliance
├── db/
│   ├── install.xml               ← DB schema
│   ├── access.php                ← Capabilities
│   └── tasks.php                 ← Scheduled task registration
├── lang/en/
│   └── local_scholarship.php
├── admin_dashboard.php           ← Admin management page
├── redeem.php                    ← Student redemption page
├── settings.php                  ← Plugin settings (inactivity days, etc.)
├── lib.php                       ← Moodle hooks
└── version.php

moodle/availability/condition/scholarship/
├── classes/
│   └── condition.php
├── lang/en/
│   └── availability_scholarship.php
└── version.php
```

---

## Part 1: Local Plugin

### `version.php`

```php
<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_scholarship';
$plugin->version   = 2025030100;
$plugin->requires  = 2024100700; // Moodle 5.1
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.0';
```

---

### `db/install.xml`

```xml
<?xml version="1.0" encoding="UTF-8" ?>
<XMLDB PATH="local/scholarship/db" VERSION="20250301">
  <TABLES>

    <TABLE NAME="local_scholarship_codes" COMMENT="Scholarship codes">
      <FIELDS>
        <FIELD NAME="id"             TYPE="int"  LENGTH="10" NOTNULL="true" SEQUENCE="true"/>
        <FIELD NAME="code"           TYPE="char" LENGTH="32"  NOTNULL="true"/>
        <FIELD NAME="email"          TYPE="char" LENGTH="255" NOTNULL="true"/>
        <FIELD NAME="userid"         TYPE="int"  LENGTH="10" NOTNULL="false" COMMENT="Set on redemption"/>
        <FIELD NAME="status"         TYPE="char" LENGTH="20"  NOTNULL="true" DEFAULT="issued"
                                     COMMENT="issued|redeemed|expired|revoked"/>
        <FIELD NAME="created_by"     TYPE="int"  LENGTH="10" NOTNULL="true"/>
        <FIELD NAME="timecreated"    TYPE="int"  LENGTH="10" NOTNULL="true"/>
        <FIELD NAME="timeredeemed"   TYPE="int"  LENGTH="10" NOTNULL="false"/>
        <FIELD NAME="timeexpires"    TYPE="int"  LENGTH="10" NOTNULL="false"
                                     COMMENT="Hard expiry: timeredeemed + 1 year"/>
        <FIELD NAME="timeissueexpires" TYPE="int" LENGTH="10" NOTNULL="false"
                                     COMMENT="Unredeemed code expiry: timecreated + 90 days"/>
        <FIELD NAME="warning_sent"   TYPE="int"  LENGTH="1"  NOTNULL="true" DEFAULT="0"
                                     COMMENT="1 if 7-day warning email was sent"/>
        <FIELD NAME="notes"          TYPE="text"              NOTNULL="false"/>
      </FIELDS>
      <KEYS>
        <KEY NAME="primary"     TYPE="primary" FIELDS="id"/>
        <KEY NAME="code_unique" TYPE="unique"  FIELDS="code"/>
      </KEYS>
      <INDEXES>
        <INDEX NAME="idx_email"  UNIQUE="false" FIELDS="email"/>
        <INDEX NAME="idx_userid" UNIQUE="false" FIELDS="userid"/>
        <INDEX NAME="idx_status" UNIQUE="false" FIELDS="status"/>
      </INDEXES>
    </TABLE>

    <TABLE NAME="local_scholarship_log" COMMENT="Audit log">
      <FIELDS>
        <FIELD NAME="id"           TYPE="int"  LENGTH="10" NOTNULL="true" SEQUENCE="true"/>
        <FIELD NAME="codeid"       TYPE="int"  LENGTH="10" NOTNULL="false"/>
        <FIELD NAME="userid"       TYPE="int"  LENGTH="10" NOTNULL="true"/>
        <FIELD NAME="code_entered" TYPE="char" LENGTH="32"  NOTNULL="true"/>
        <FIELD NAME="result"       TYPE="char" LENGTH="30"  NOTNULL="true"
                                   COMMENT="success|invalid_code|wrong_email|already_redeemed|revoked|expired"/>
        <FIELD NAME="ip"           TYPE="char" LENGTH="45"  NOTNULL="true"/>
        <FIELD NAME="timecreated"  TYPE="int"  LENGTH="10"  NOTNULL="true"/>
      </FIELDS>
      <KEYS>
        <KEY NAME="primary" TYPE="primary" FIELDS="id"/>
      </KEYS>
    </TABLE>

  </TABLES>
</XMLDB>
```

---

### `db/access.php`

```php
<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/scholarship:manage' => [
        'riskbitmask'  => RISK_PERSONAL,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => ['manager' => CAP_ALLOW],
    ],
    'local/scholarship:redeem' => [
        'captype'      => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => ['student' => CAP_ALLOW],
    ],
    'local/scholarship:viewlog' => [
        'riskbitmask'  => RISK_PERSONAL,
        'captype'      => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => ['manager' => CAP_ALLOW],
    ],
];
```

---

### `db/tasks.php`

```php
<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname'   => 'local_scholarship\task\expire_scholarships',
        'blocking'    => 0,
        'minute'      => '0',
        'hour'        => '2',     // Run at 2 AM nightly
        'day'         => '*',
        'month'       => '*',
        'dayofweek'   => '*',
        'disabled'    => 0,
    ],
];
```

---

### `settings.php`

```php
<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_scholarship', get_string('pluginname', 'local_scholarship'));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/inactivity_days',
        get_string('setting_inactivity_days', 'local_scholarship'),
        get_string('setting_inactivity_days_desc', 'local_scholarship'),
        180,   // Default: 180 days
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/issue_expiry_days',
        get_string('setting_issue_expiry_days', 'local_scholarship'),
        get_string('setting_issue_expiry_days_desc', 'local_scholarship'),
        90,    // Default: 90 days to redeem before code expires
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/warning_days_before',
        get_string('setting_warning_days', 'local_scholarship'),
        get_string('setting_warning_days_desc', 'local_scholarship'),
        7,
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);
}
```

---

### `classes/manager.php`

```php
<?php
namespace local_scholarship;

defined('MOODLE_INTERNAL') || die();

class manager {

    const STATUS_ISSUED   = 'issued';
    const STATUS_REDEEMED = 'redeemed';
    const STATUS_EXPIRED  = 'expired';
    const STATUS_REVOKED  = 'revoked';

    const HARD_EXPIRY_DAYS   = 365;
    const ISSUE_EXPIRY_DAYS  = 90;  // Overridden by setting

    /**
     * Issue a new scholarship code, send it by email, return the code string.
     */
    public static function issue_code(string $email, int $created_by, string $notes = ''): string {
        global $DB;

        $email = clean_param(strtolower(trim($email)), PARAM_EMAIL);
        if (!$email) {
            throw new \invalid_parameter_exception('Invalid email address.');
        }

        // Only one active (issued or redeemed) code per email
        $existing = $DB->get_records_select(
            'local_scholarship_codes',
            "email = :email AND status IN ('issued', 'redeemed')",
            ['email' => $email]
        );
        if ($existing) {
            throw new \moodle_exception('error_code_already_exists', 'local_scholarship');
        }

        $issue_expiry_days = (int) get_config('local_scholarship', 'issue_expiry_days') ?: self::ISSUE_EXPIRY_DAYS;

        // Cryptographically random 16-char code
        $code = strtoupper(bin2hex(random_bytes(8)));

        $record = (object)[
            'code'             => $code,
            'email'            => $email,
            'userid'           => null,
            'status'           => self::STATUS_ISSUED,
            'created_by'       => $created_by,
            'timecreated'      => time(),
            'timeredeemed'     => null,
            'timeexpires'      => null, // Set on redemption
            'timeissueexpires' => time() + ($issue_expiry_days * DAYSECS),
            'warning_sent'     => 0,
            'notes'            => $notes,
        ];

        $DB->insert_record('local_scholarship_codes', $record);

        // Send email to student
        mailer::send_code_email($email, $code);

        return $code;
    }

    /**
     * Redeem a code. Enforces non-transferability via email match.
     */
    public static function redeem_code(string $code, \stdClass $user): array {
        global $DB;

        $code = strtoupper(trim($code));
        $ip   = getremoteaddr();

        $log = (object)[
            'userid'       => $user->id,
            'code_entered' => $code,
            'ip'           => $ip,
            'timecreated'  => time(),
        ];

        $record = $DB->get_record('local_scholarship_codes', ['code' => $code]);

        if (!$record) {
            $log->codeid = null;
            $log->result = 'invalid_code';
            $DB->insert_record('local_scholarship_log', $log);
            return ['success' => false, 'reason' => get_string('error_invalid_code', 'local_scholarship')];
        }

        $log->codeid = $record->id;

        // Status checks
        if ($record->status === self::STATUS_REVOKED) {
            $log->result = 'revoked';
            $DB->insert_record('local_scholarship_log', $log);
            return ['success' => false, 'reason' => get_string('error_invalid_code', 'local_scholarship')];
        }
        if ($record->status === self::STATUS_EXPIRED) {
            $log->result = 'expired';
            $DB->insert_record('local_scholarship_log', $log);
            return ['success' => false, 'reason' => get_string('error_code_expired', 'local_scholarship')];
        }
        if ($record->status === self::STATUS_REDEEMED) {
            $log->result = 'already_redeemed';
            $DB->insert_record('local_scholarship_log', $log);
            return ['success' => false, 'reason' => get_string('error_already_redeemed', 'local_scholarship')];
        }

        // Check unredeemed code hasn't passed its issue expiry
        if ($record->timeissueexpires && time() > $record->timeissueexpires) {
            $DB->set_field('local_scholarship_codes', 'status', self::STATUS_EXPIRED, ['id' => $record->id]);
            $log->result = 'expired';
            $DB->insert_record('local_scholarship_log', $log);
            return ['success' => false, 'reason' => get_string('error_code_expired', 'local_scholarship')];
        }

        // *** NON-TRANSFERABILITY: email must match ***
        if (strtolower(trim($user->email)) !== strtolower(trim($record->email))) {
            $log->result = 'wrong_email';
            $DB->insert_record('local_scholarship_log', $log);
            // Same generic message as invalid code — don't leak that code exists
            return ['success' => false, 'reason' => get_string('error_invalid_code', 'local_scholarship')];
        }

        $now        = time();
        $hard_expiry = $now + (self::HARD_EXPIRY_DAYS * DAYSECS);

        $DB->update_record('local_scholarship_codes', (object)[
            'id'           => $record->id,
            'status'       => self::STATUS_REDEEMED,
            'userid'       => $user->id,
            'timeredeemed' => $now,
            'timeexpires'  => $hard_expiry,
        ]);

        $log->result = 'success';
        $DB->insert_record('local_scholarship_log', $log);

        // Notify student of successful redemption and expiry date
        mailer::send_redemption_confirmation($user, $hard_expiry);

        return ['success' => true, 'expires' => $hard_expiry];
    }

    /**
     * Check if a user has a currently active (non-expired, non-revoked) scholarship.
     * Called by the Availability condition on every exam access check.
     */
    public static function user_has_scholarship(int $userid): bool {
        global $DB;

        $record = $DB->get_record_select(
            'local_scholarship_codes',
            "userid = :userid AND status = 'redeemed'",
            ['userid' => $userid]
        );

        if (!$record) return false;

        // Double-check hard expiry in real time (task may not have run yet)
        if ($record->timeexpires && time() > $record->timeexpires) {
            $DB->set_field('local_scholarship_codes', 'status', self::STATUS_EXPIRED, ['id' => $record->id]);
            return false;
        }

        return true;
    }

    /**
     * Revoke a scholarship by record ID.
     */
    public static function revoke_code(int $codeid): void {
        global $DB;
        $DB->set_field('local_scholarship_codes', 'status', self::STATUS_REVOKED, ['id' => $codeid]);
    }

    /**
     * Get codes for admin dashboard with optional filters.
     */
    public static function get_codes(string $status = '', string $search = ''): array {
        global $DB;

        $where  = '1=1';
        $params = [];

        if ($status) {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }
        if ($search) {
            $where .= ' AND (' . $DB->sql_like('email', ':search1', false) .
                      ' OR ' . $DB->sql_like('code', ':search2', false) . ')';
            $params['search1'] = '%' . $search . '%';
            $params['search2'] = '%' . $search . '%';
        }

        return $DB->get_records_select('local_scholarship_codes', $where, $params, 'timecreated DESC');
    }
}
```

---

### `classes/mailer.php`

```php
<?php
namespace local_scholarship;

defined('MOODLE_INTERNAL') || die();

class mailer {

    /**
     * Send the scholarship code to the student immediately after issuance.
     * Uses Moodle's email_to_user() so it respects site email config.
     */
    public static function send_code_email(string $email, string $code): void {
        global $CFG;

        // Look up the Moodle user by email (may not have an account yet — handle gracefully)
        $user = \core_user::get_user_by_email($email);

        if (!$user) {
            // Create a dummy user object for email_to_user
            $user = \core_user::get_noreply_user();
            $user->email     = $email;
            $user->firstname = 'Student';
            $user->lastname  = '';
            $user->mailformat = 1; // HTML
        }

        $redeem_url = new \moodle_url('/local/scholarship/redeem.php');
        $site_name  = get_site()->fullname;

        $subject = get_string('email_code_subject', 'local_scholarship', $site_name);

        $body_html = self::render_code_email_html($code, $redeem_url->out(false), $site_name);
        $body_text = self::render_code_email_text($code, $redeem_url->out(false), $site_name);

        $noreply = \core_user::get_noreply_user();
        email_to_user($user, $noreply, $subject, $body_text, $body_html);
    }

    /**
     * Confirmation email after successful redemption.
     */
    public static function send_redemption_confirmation(\stdClass $user, int $timeexpires): void {
        $site_name   = get_site()->fullname;
        $expiry_date = userdate($timeexpires, get_string('strftimedate', 'langconfig'));

        $subject = get_string('email_redeemed_subject', 'local_scholarship', $site_name);

        $body_html = "
        <p>Hello {$user->firstname},</p>
        <p>Your scholarship has been successfully activated on <strong>{$site_name}</strong>.</p>
        <p>All exams are now available to you at no cost.</p>
        <p><strong>Your scholarship is valid until: {$expiry_date}</strong></p>
        <p>If you have any questions, please contact your administrator.</p>";

        $body_text = "Hello {$user->firstname},\n\nYour scholarship is now active on {$site_name}.\n"
                   . "All exams are available at no cost until {$expiry_date}.\n";

        $noreply = \core_user::get_noreply_user();
        email_to_user($user, $noreply, $subject, $body_text, $body_html);
    }

    /**
     * 7-day warning email before expiry.
     */
    public static function send_expiry_warning(\stdClass $user, int $timeexpires): void {
        $site_name   = get_site()->fullname;
        $expiry_date = userdate($timeexpires, get_string('strftimedate', 'langconfig'));

        $subject = get_string('email_expiry_warning_subject', 'local_scholarship', $site_name);

        $body_html = "
        <p>Hello {$user->firstname},</p>
        <p>Your scholarship on <strong>{$site_name}</strong> will expire on <strong>{$expiry_date}</strong>.</p>
        <p>After this date, you will need to pay for exams unless your scholarship is renewed.</p>
        <p>Please contact your administrator if you need an extension.</p>";

        $body_text = "Hello {$user->firstname},\n\nYour scholarship on {$site_name} expires on {$expiry_date}.\n"
                   . "Contact your administrator to request a renewal.\n";

        $noreply = \core_user::get_noreply_user();
        email_to_user($user, $noreply, $subject, $body_text, $body_html);
    }

    // --- Private helpers ---

    private static function render_code_email_html(string $code, string $url, string $site): string {
        // Renders the code with a copy-friendly monospace display + redemption link
        return "
        <p>Hello,</p>
        <p>You have been granted a scholarship on <strong>{$site}</strong>. 
           This scholarship covers all exam fees.</p>
        <p><strong>Your scholarship code is:</strong></p>
        <div style='margin:24px 0; text-align:center;'>
            <span style='font-family:monospace; font-size:28px; font-weight:bold; 
                         letter-spacing:4px; background:#f4f4f4; padding:16px 24px;
                         border:2px dashed #999; display:inline-block;
                         border-radius:6px;'>{$code}</span>
        </div>
        <p>
            <a href='{$url}' style='background:#0073aa; color:#fff; padding:12px 24px;
               border-radius:4px; text-decoration:none; font-weight:bold; display:inline-block;'>
               Click here to redeem your scholarship
            </a>
        </p>
        <p style='color:#666; font-size:13px;'>
            Or visit: <a href='{$url}'>{$url}</a><br>
            This code is personal to you and cannot be transferred. 
            It will expire if not redeemed within 90 days or after one year of use.
        </p>";
    }

    private static function render_code_email_text(string $code, string $url, string $site): string {
        return "You have been granted a scholarship on {$site}.\n\n"
             . "Your code: {$code}\n\n"
             . "Redeem at: {$url}\n\n"
             . "This code is personal to you. Do not share it.\n"
             . "It expires if not redeemed within 90 days, or after one year of active use.";
    }
}
```

---

### `classes/task/expire_scholarships.php`

```php
<?php
namespace local_scholarship\task;

defined('MOODLE_INTERNAL') || die();

class expire_scholarships extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_expire_scholarships', 'local_scholarship');
    }

    public function execute(): void {
        global $DB;

        $now              = time();
        $inactivity_days  = (int) get_config('local_scholarship', 'inactivity_days') ?: 180;
        $warning_days     = (int) get_config('local_scholarship', 'warning_days_before') ?: 7;
        $inactivity_cutoff = $now - ($inactivity_days * DAYSECS);
        $warning_cutoff   = $now + ($warning_days * DAYSECS);

        // ── 1. Expire unredeemed codes past their issue expiry ──────────────
        $unredeemed = $DB->get_records_select(
            'local_scholarship_codes',
            "status = 'issued' AND timeissueexpires < :now",
            ['now' => $now]
        );
        foreach ($unredeemed as $code) {
            $DB->set_field('local_scholarship_codes', 'status', 'expired', ['id' => $code->id]);
            mtrace("Expired unredeemed code ID {$code->id} for {$code->email}");
        }

        // ── 2. Hard expiry: 1 year since redemption ──────────────────────────
        $hard_expired = $DB->get_records_select(
            'local_scholarship_codes',
            "status = 'redeemed' AND timeexpires < :now",
            ['now' => $now]
        );
        foreach ($hard_expired as $code) {
            $DB->set_field('local_scholarship_codes', 'status', 'expired', ['id' => $code->id]);
            mtrace("Hard-expired scholarship for user ID {$code->userid}");
        }

        // ── 3. Inactivity expiry ──────────────────────────────────────────────
        // Get all active redeemed codes where the user's lastaccess is beyond the cutoff
        $sql = "SELECT sc.*
                  FROM {local_scholarship_codes} sc
                  JOIN {user} u ON u.id = sc.userid
                 WHERE sc.status = 'redeemed'
                   AND u.lastaccess > 0
                   AND u.lastaccess < :cutoff";

        $inactive = $DB->get_records_sql($sql, ['cutoff' => $inactivity_cutoff]);

        foreach ($inactive as $code) {
            $DB->set_field('local_scholarship_codes', 'status', 'expired', ['id' => $code->id]);
            mtrace("Inactivity-expired scholarship for user ID {$code->userid}");

            // Email the student to let them know
            $user = $DB->get_record('user', ['id' => $code->userid]);
            if ($user) {
                \local_scholarship\mailer::send_inactivity_expiry_notice($user);
            }
        }

        // ── 4. Send 7-day warning emails ──────────────────────────────────────
        $expiring_soon = $DB->get_records_select(
            'local_scholarship_codes',
            "status = 'redeemed' AND timeexpires < :warn AND timeexpires > :now AND warning_sent = 0",
            ['warn' => $warning_cutoff, 'now' => $now]
        );

        foreach ($expiring_soon as $code) {
            $user = $DB->get_record('user', ['id' => $code->userid]);
            if ($user) {
                \local_scholarship\mailer::send_expiry_warning($user, $code->timeexpires);
                $DB->set_field('local_scholarship_codes', 'warning_sent', 1, ['id' => $code->id]);
                mtrace("Sent expiry warning to user ID {$code->userid}");
            }
        }

        mtrace("Scholarship expiry task complete.");
    }
}
```

Add the inactivity notice method to `mailer.php`:
```php
public static function send_inactivity_expiry_notice(\stdClass $user): void {
    $site_name = get_site()->fullname;
    $subject   = get_string('email_inactivity_expired_subject', 'local_scholarship', $site_name);

    $body_html = "
    <p>Hello {$user->firstname},</p>
    <p>Your scholarship on <strong>{$site_name}</strong> has expired due to inactivity.</p>
    <p>Please contact your administrator if you believe this is an error or wish to request a renewal.</p>";

    $body_text = "Hello {$user->firstname},\n\nYour scholarship on {$site_name} has expired due to inactivity.\n"
               . "Contact your administrator to request renewal.\n";

    $noreply = \core_user::get_noreply_user();
    email_to_user($user, $noreply, $subject, $body_text, $body_html);
}
```

---

### `admin_dashboard.php`

```php
<?php
require_once('../../config.php');
require_login();
require_capability('local/scholarship:manage', context_system::instance());

$PAGE->set_url('/local/scholarship/admin_dashboard.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('admin_title', 'local_scholarship'));

$action = optional_param('action', '',  PARAM_ALPHA);
$codeid = optional_param('codeid', 0,   PARAM_INT);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    if ($action === 'issue') {
        $email = required_param('email', PARAM_EMAIL);
        $notes = optional_param('notes', '', PARAM_TEXT);
        try {
            $new_code = \local_scholarship\manager::issue_code($email, $USER->id, $notes);
            // Pass the new code to display in a copy-UI box (see below)
            $issued_code  = $new_code;
            $issued_email = $email;
        } catch (\Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

if ($action === 'revoke' && $codeid && confirm_sesskey()) {
    \local_scholarship\manager::revoke_code($codeid);
    redirect($PAGE->url, get_string('code_revoked', 'local_scholarship'), null, \core\output\notification::NOTIFY_WARNING);
}

$status_filter = optional_param('status', '', PARAM_ALPHA);
$search        = optional_param('search', '', PARAM_TEXT);
$codes         = \local_scholarship\manager::get_codes($status_filter, $search);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('admin_title', 'local_scholarship'));

// ── Show newly issued code in a copy-UI box ──────────────────────────────────
if (!empty($issued_code)) {
    echo \html_writer::div("
        <div class='alert alert-success'>
            <strong>Scholarship issued!</strong> The code has been emailed to <strong>{$issued_email}</strong>.
            You can also share it directly:
        </div>
        <div style='display:flex; align-items:center; gap:12px; margin:16px 0;'>
            <input type='text' id='new-code-display' value='{$issued_code}' readonly
                   style='font-family:monospace; font-size:22px; letter-spacing:3px;
                          padding:12px 16px; border:2px solid #0073aa; border-radius:6px;
                          width:260px; background:#f8f9fa; font-weight:bold;'>
            <button onclick=\"navigator.clipboard.writeText('{$issued_code}');
                             this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy',2000);\"
                    class='btn btn-outline-primary' style='height:48px;'>
                📋 Copy
            </button>
        </div>
        <p style='color:#666; font-size:13px;'>
            This code is bound to <strong>{$issued_email}</strong> and cannot be used by any other student.
        </p>
    ", 'mb-4');
}

if (!empty($error_msg)) {
    echo $OUTPUT->notification($error_msg, 'error');
}

// ── Issue new code form ──────────────────────────────────────────────────────
echo '<div class="card mb-4"><div class="card-body">';
echo '<h5 class="card-title">' . get_string('issue_code_heading', 'local_scholarship') . '</h5>';
echo '<form method="post" action="?action=issue">';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
echo '<div class="row g-2">';
echo '  <div class="col-md-5"><input type="email" name="email" class="form-control" placeholder="student@example.com" required></div>';
echo '  <div class="col-md-4"><input type="text" name="notes" class="form-control" placeholder="Notes (optional)"></div>';
echo '  <div class="col-md-3"><button type="submit" class="btn btn-success w-100">Issue &amp; Email Code</button></div>';
echo '</div></form></div></div>';

// ── Filter bar ───────────────────────────────────────────────────────────────
echo '<form class="row g-2 mb-3" method="get">';
echo '  <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search email or code..." value="' . htmlspecialchars($search) . '"></div>';
echo '  <div class="col-md-3">
           <select name="status" class="form-select">
             <option value="">All statuses</option>
             <option value="issued"'   . ($status_filter==='issued'   ? ' selected' : '') . '>Issued (unredeemed)</option>
             <option value="redeemed"' . ($status_filter==='redeemed' ? ' selected' : '') . '>Active</option>
             <option value="expired"'  . ($status_filter==='expired'  ? ' selected' : '') . '>Expired</option>
             <option value="revoked"'  . ($status_filter==='revoked'  ? ' selected' : '') . '>Revoked</option>
           </select></div>';
echo '  <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Filter</button></div>';
echo '</form>';

// ── Codes table ──────────────────────────────────────────────────────────────
echo '<table class="table table-striped table-hover table-sm">';
echo '<thead><tr>
        <th>Code</th><th>Email</th><th>Status</th>
        <th>Issued</th><th>Redeemed</th><th>Expires</th>
        <th>Notes</th><th>Actions</th>
      </tr></thead><tbody>';

foreach ($codes as $c) {
    $badge = match($c->status) {
        'issued'   => '<span class="badge bg-primary">Issued</span>',
        'redeemed' => '<span class="badge bg-success">Active</span>',
        'expired'  => '<span class="badge bg-secondary">Expired</span>',
        'revoked'  => '<span class="badge bg-danger">Revoked</span>',
        default    => $c->status,
    };

    // Highlight codes expiring within 14 days
    $expires_str = '—';
    $row_class   = '';
    if ($c->timeexpires) {
        $expires_str = userdate($c->timeexpires, '%d %b %Y');
        if ($c->status === 'redeemed' && $c->timeexpires < time() + (14 * DAYSECS)) {
            $row_class = 'table-warning';
        }
    }

    $redeemed_str = $c->timeredeemed ? userdate($c->timeredeemed, '%d %b %Y') : '—';

    echo "<tr class='{$row_class}'>
        <td><code style='font-size:12px;'>{$c->code}</code></td>
        <td>{$c->email}</td>
        <td>{$badge}</td>
        <td>" . userdate($c->timecreated, '%d %b %Y') . "</td>
        <td>{$redeemed_str}</td>
        <td>{$expires_str}</td>
        <td>" . htmlspecialchars($c->notes ?? '') . "</td>
        <td>";

    if ($c->status === 'issued' || $c->status === 'redeemed') {
        echo "<a href='?action=revoke&codeid={$c->id}&sesskey=" . sesskey() . "'
                 class='btn btn-sm btn-danger'
                 onclick='return confirm(\"Revoke this scholarship? The student will lose exam access.\")'>
                 Revoke</a>";
    }
    echo "</td></tr>";
}
echo '</tbody></table>';
echo $OUTPUT->footer();
```

---

### `redeem.php` (Student page)

```php
<?php
require_once('../../config.php');
require_login();
require_capability('local/scholarship:redeem', context_system::instance());

$PAGE->set_url('/local/scholarship/redeem.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('redeem_title', 'local_scholarship'));

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $code   = required_param('code', PARAM_ALPHANUMEXT);
    $result = \local_scholarship\manager::redeem_code($code, $USER);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('redeem_title', 'local_scholarship'));

$has_scholarship = \local_scholarship\manager::user_has_scholarship($USER->id);

if ($has_scholarship) {
    // Show active scholarship status
    $record = $DB->get_record_select(
        'local_scholarship_codes',
        "userid = :uid AND status = 'redeemed'",
        ['uid' => $USER->id]
    );
    $expiry = $record ? userdate($record->timeexpires, '%d %B %Y') : '';
    echo $OUTPUT->notification(
        get_string('already_has_scholarship', 'local_scholarship') . " Your scholarship is valid until <strong>{$expiry}</strong>.",
        'info'
    );
} else {
    if ($result) {
        if ($result['success']) {
            $expiry = userdate($result['expires'], '%d %B %Y');
            echo $OUTPUT->notification(
                get_string('redeem_success', 'local_scholarship') . " Valid until <strong>{$expiry}</strong>.",
                'success'
            );
        } else {
            echo $OUTPUT->notification($result['reason'], 'error');
        }
    }

    // Show redemption form
    echo '<div class="card" style="max-width:500px;">';
    echo '<div class="card-body">';
    echo '<p>' . get_string('redeem_instructions', 'local_scholarship') . '</p>';
    echo '<form method="post" action="">';
    echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
    echo '<div class="mb-3">';
    echo '  <label for="code" class="form-label">' . get_string('enter_code', 'local_scholarship') . '</label>';
    echo '  <input type="text" class="form-control font-monospace" id="code" name="code"
                   maxlength="32" required placeholder="e.g. A3F2C891D4E60B72"
                   autocomplete="off"
                   style="font-family:monospace; font-size:18px; letter-spacing:2px; text-transform:uppercase;">';
    echo '</div>';
    echo '<button type="submit" class="btn btn-primary">' . get_string('redeem_btn', 'local_scholarship') . '</button>';
    echo '</form>';
    echo '</div></div>';
}

echo $OUTPUT->footer();
```

---

## Part 2: Availability Condition

### `availability/condition/scholarship/classes/condition.php`

```php
<?php
namespace availability_scholarship;

defined('MOODLE_INTERNAL') || die();

class condition extends \core_availability\condition {

    public function __construct(\stdClass $structure) {
        // No configuration — condition is simply "has active scholarship"
    }

    /**
     * Core check: does this user have an active, non-expired scholarship?
     * Moodle calls this for every activity access check.
     */
    public function is_available($not, \core_availability\info $info, $grabthelot, $userid): bool {
        $result = \local_scholarship\manager::user_has_scholarship($userid);
        return $not ? !$result : $result;
    }

    public function get_description($full, $not, \core_availability\info $info): string {
        return $not
            ? get_string('condition_description_not', 'availability_scholarship')
            : get_string('condition_description', 'availability_scholarship');
    }

    public function get_standalone_description($full, $not, \core_availability\info $info): string {
        return $this->get_description($full, $not, $info);
    }

    protected function get_debug_string(): string {
        return 'scholarship_active';
    }

    public function save(): \stdClass {
        return (object)['type' => 'scholarship'];
    }
}
```

---

## Part 3: PayPal + Scholarship Availability Setup

### How to Configure Each Exam/Quiz

In the Moodle quiz editor → **Restrict access** → Add restriction → set up:

```
┌──────────────────────────────────────────────────────────────────┐
│  Student must match  [ANY ▼]  of the following:                  │
│                                                                  │
│  ┌── Restriction 1 ─────────────────────────────────────────┐   │
│  │  Payment: PayPal  $7.00 USD  [must have paid]            │   │
│  └──────────────────────────────────────────────────────────┘   │
│                                                                  │
│  ┌── Restriction 2 ─────────────────────────────────────────┐   │
│  │  Scholarship: [has active scholarship]                   │   │
│  └──────────────────────────────────────────────────────────┘   │
│                                                                  │
│  ☑ Show activity as unavailable (greyed out) when blocked        │
└──────────────────────────────────────────────────────────────────┘
```

**Result:**
- Student with no payment, no scholarship → Locked (sees PayPal button)
- Student who paid $7 → Unlocked
- Student with active scholarship → Unlocked (no payment screen shown)
- Student whose scholarship expired → Locked again (sees PayPal button)

> **Tip:** If you want to apply this to many exams at once, use Moodle's **Course Restrictions** at the section level rather than setting it on each individual quiz.

---

## Part 4: Language Strings

### `local/scholarship/lang/en/local_scholarship.php`

```php
<?php
$string['pluginname']                   = 'Scholarship Manager';
$string['admin_title']                  = 'Scholarship Code Management';
$string['redeem_title']                 = 'Redeem Your Scholarship Code';
$string['redeem_instructions']          = 'Enter the code you received by email. The code is personal to you and will activate free access to all exams.';
$string['issue_code_heading']           = 'Issue New Scholarship Code';
$string['enter_code']                   = 'Your scholarship code';
$string['redeem_btn']                   = 'Activate Scholarship';
$string['redeem_success']               = 'Your scholarship has been activated! All exams are now free for you.';
$string['already_has_scholarship']      = 'You have an active scholarship.';
$string['code_revoked']                 = 'Scholarship code revoked.';
$string['task_expire_scholarships']     = 'Expire scholarship codes (nightly)';
$string['setting_inactivity_days']      = 'Inactivity expiry (days)';
$string['setting_inactivity_days_desc'] = 'Expire scholarships when a student has not logged in for this many days.';
$string['setting_issue_expiry_days']    = 'Unredeemed code expiry (days)';
$string['setting_issue_expiry_days_desc'] = 'Expire unredeemed codes after this many days.';
$string['setting_warning_days']         = 'Warning email (days before expiry)';
$string['setting_warning_days_desc']    = 'Send students an expiry warning this many days before their scholarship expires.';
$string['error_invalid_code']           = 'That code is not valid. Please check the code and try again, or contact your administrator.';
$string['error_already_redeemed']       = 'That code has already been used.';
$string['error_code_expired']           = 'That code has expired. Please contact your administrator.';
$string['error_code_already_exists']    = 'An active scholarship already exists for that email address.';
$string['email_code_subject']           = 'Your scholarship code for {$a}';
$string['email_redeemed_subject']       = 'Scholarship activated — {$a}';
$string['email_expiry_warning_subject'] = 'Your scholarship is expiring soon — {$a}';
$string['email_inactivity_expired_subject'] = 'Your scholarship has expired — {$a}';
```

---

## Part 5: Installation & Testing

### Install Steps

```bash
# Copy both plugin directories
cp -r local/scholarship          /var/www/moodle/local/
cp -r availability/condition/scholarship  /var/www/moodle/availability/condition/

# Fix ownership
chown -R www-data:www-data /var/www/moodle/local/scholarship
chown -R www-data:www-data /var/www/moodle/availability/condition/scholarship

# Then: Moodle Admin → Site Administration → Notifications
# Moodle will detect and install both plugins
```

### Configure Settings

**Site Admin → Plugins → Local plugins → Scholarship Manager:**
- Inactivity expiry days: `180`
- Unredeemed code expiry: `90`
- Warning days before expiry: `7`

**Verify the scheduled task is active:**  
Site Admin → Server → Scheduled tasks → find *"Expire scholarship codes"* → ensure it is enabled

### Critical Test Matrix

| Test | Expected Result |
|---|---|
| Issue code for `a@test.com`, redeem as user with `b@test.com` | Fail — generic "not valid" message |
| Issue code, redeem as correct email user | Success + confirmation email received |
| Redeem same code a second time | Fail — "already used" |
| Issue second code for same email (active scholarship exists) | Fail — "already active" |
| Manually run expiry task after setting `timeexpires` to past | Code → expired, user locked out |
| Inactivity: set user `lastaccess` to 181 days ago, run task | Code → expired, user receives email |
| 7-day warning: set `timeexpires` to `now + 5 days`, run task | Warning email sent, `warning_sent = 1` |
| Admin revokes code | Immediate lockout, status → revoked |
| Student with active scholarship accesses exam | Unlocked (no PayPal prompt) |
| Student with expired scholarship accesses exam | Locked (PayPal button shown) |

---

## Cost & Infrastructure Notes

- **No additional cost** — uses Moodle's built-in email (configure SMTP under Site Admin → Server → Email)
- **PayPal integration** is handled entirely by Moodle's existing `paygw_paypal` plugin — no changes needed there
- **Scheduled task** uses Moodle's cron — ensure your server cron is set to run `php admin/cli/cron.php` at least every 15 minutes (standard Moodle requirement)
