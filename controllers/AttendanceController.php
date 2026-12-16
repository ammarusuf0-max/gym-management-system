<?php
/** AttendanceController: markAttendance(), listAttendance(). */

require_once __DIR__ . '/../includes/helpers.php';

class AttendanceController
{
    /** Returns null on success or an error message. */
    public static function markAttendance(int $memberId, string $date): ?string
    {
        if (!valid_date($date) || !not_future($date)) {
            return 'Attendance date must be a valid date that is not in the future.';
        }
        $member = Database::query('SELECT name, status FROM members WHERE member_id = ?', [$memberId])->fetch();
        if (!$member) {
            return 'Select a member.';
        }
        if ($member['status'] !== 'Active') {
            return $member['name'] . ' is Inactive. Reactivate the membership before marking attendance.';
        }
        try {
            Database::query('INSERT INTO attendance (member_id, `date`) VALUES (?, ?)', [$memberId, $date]);
        } catch (PDOException $ex) {
            if ($ex->errorInfo[1] == 1062) {   // duplicate key: (member_id, date) already exists
                return $member['name'] . ' is already marked present on ' . date('j M Y', strtotime($date)) . '.';
            }
            throw $ex;
        }
        return null;
    }

    public static function listAttendance(string $date): array
    {
        return Database::query(
            'SELECT a.attendance_id, a.`date`, m.member_id, m.name, p.plan_name
               FROM attendance a
               JOIN members m ON m.member_id = a.member_id
               JOIN membership_plans p ON p.plan_id = m.plan_id
              WHERE a.`date` = ?
              ORDER BY a.attendance_id DESC',
            [$date]
        )->fetchAll();
    }
}
