<?php

// Shared helpers for Inspection Scheduling and Crew Management.

// Generate CSRF token using existing website security.
function m5_token(): string {
    return csrf_token();
}


// Validate user permission and CSRF token.
function m5_post(): void {

    if (!can_manage()) {
        http_response_code(403);
        exit('You do not have permission.');
    }

    $token = (string)($_POST['csrf_token'] ?? '');

    if ($token === '' || !hash_equals(m5_token(), $token)) {
        http_response_code(403);
        exit('Invalid or expired security token. Go back, reload the page and try again.');
    }
}


// Generate hidden form inputs.
function m5_hidden(string $mode, int $id = 0): void {

    echo '<input type="hidden" name="csrf_token" value="'.e(m5_token()).'">';

    echo '<input type="hidden" name="mode" value="'.e($mode).'">';

    echo '<input type="hidden" name="id" value="'.$id.'">';
}


// Execute prepared SQL statements.
function m5_query(
    PDO $pdo,
    string $sql,
    array $args = []
): PDOStatement {

    $s = $pdo->prepare($sql);
    $s->execute($args);

    return $s;
}


// Validate required conditions.
function m5_require(bool $ok, string $message): void {

    if (!$ok) {
        throw new DomainException($message);
    }
}


// Validate and format date and time.
function m5_date(string $v): string {

    $d = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $v
    );

    m5_require(
        $d !== false && $d->format('Y-m-d\TH:i') === $v,
        'Invalid date or time.'
    );

    return $d->format('Y-m-d H:i:s');
}


// Generate colour-coded status badges.
function m5_badge(string $s): string {

    $c = in_array(
        $s,
        ['On Duty', 'Available', 'Completed'],
        true
    ) ? 'green' : (
        in_array(
            $s,
            ['Off Duty', 'Unavailable', 'Cancelled'],
            true
        ) ? 'red' : (
            $s === 'In Progress' ? 'amber' : 'blue'
        )
    );

    return '<span class="badge badge-'.$c.'">'
        .e($s).
        '</span>';
}


// Manage database transactions and prevent conflicting updates.
function m5_write(PDO $pdo, callable $fn): string {

    $locked = false;

    try {

        $locked = (int)$pdo->query(
            "SELECT GET_LOCK('railcontrol_member5', 10)"
        )->fetchColumn() === 1;

        m5_require(
            $locked,
            'System busy. Please retry.'
        );

        $pdo->beginTransaction();

        $fn();

        $pdo->commit();

        $_SESSION['member5_flash'] =
            'Record saved successfully.';

    } catch (Throwable $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (!($ex instanceof DomainException)) {
            error_log($ex->getMessage());
        }

        return $ex instanceof DomainException
            ? $ex->getMessage()
            : 'Unable to save. Check unique codes, linked records and database setup.';

    } finally {

        if ($locked) {

            $pdo->query(
                "SELECT RELEASE_LOCK('railcontrol_member5')"
            );
        }
    }

    header('Location: index.php');
    exit;
}


// Display success and error messages.
function m5_flash(string $error): void {

    if ($error) {

        echo '<div class="alert error">'
            .e($error).
            '</div>';
    }

    if (isset($_SESSION['member5_flash'])) {

        echo '<div class="alert success">'
            .e($_SESSION['member5_flash']).
            '</div>';

        unset($_SESSION['member5_flash']);
    }
}


// Detect overlapping crew assignments.
function m5_conflict(
    PDO $pdo,
    int $crew,
    string $start,
    string $end,
    int $exclude = 0
): bool {

    return (bool)m5_query(

        $pdo,

        "SELECT 1
         FROM crew_assignments ca

         JOIN inspection_schedules s
             ON s.id = ca.inspection_schedule_id

         WHERE ca.crew_id = ?
         AND s.id <> ?

         AND ca.assignment_status IN (
             'Assigned',
             'In Progress'
         )

         AND s.inspection_status IN (
             'Scheduled',
             'In Progress'
         )

         AND s.start_time < ?
         AND s.end_time > ?

         LIMIT 1",

        [
            $crew,
            $exclude,
            $end,
            $start
        ]

    )->fetchColumn();
}


// Automatically synchronize crew availability and duty status.
function m5_sync(PDO $pdo, int $crew): void {

    $states = m5_query(

        $pdo,

        "SELECT assignment_status
         FROM crew_assignments

         WHERE crew_id = ?

         AND assignment_status IN (
             'Assigned',
             'In Progress'
         )",

        [$crew]

    )->fetchAll(PDO::FETCH_COLUMN);


    // Crew is currently performing an inspection.
    if (in_array('In Progress', $states, true)) {

        m5_query(

            $pdo,

            "UPDATE crews
             SET status = 'Assigned',
                 duty_status = 'On Duty'
             WHERE id = ?",

            [$crew]
        );

    // Crew has an upcoming assignment.
    } elseif ($states) {

        m5_query(

            $pdo,

            "UPDATE crews
             SET status = 'Assigned'
             WHERE id = ?",

            [$crew]
        );

    // Crew has no remaining active assignments.
    } else {

        m5_query(

            $pdo,

            "UPDATE crews
             SET status = 'Available'
             WHERE id = ?
             AND status = 'Assigned'",

            [$crew]
        );
    }
}