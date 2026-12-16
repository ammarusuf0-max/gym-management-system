<?php
/** MemberController: addMember(), updateMember(), deleteMember(), getMember(), listMembers(). */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/PlanController.php';

class MemberController
{
    const STATUSES = ['Active', 'Inactive'];

    /**
     * SQL expression for the date until which a member's fee is covered:
     * the latest payment date plus the duration of the member's plan.
     * Expects the members table aliased as m and membership_plans as p.
     */
    const PAID_UNTIL_SQL = "(SELECT DATE_ADD(MAX(pay.payment_date), INTERVAL
                                (CASE p.duration WHEN 'Monthly' THEN 1 WHEN 'Quarterly' THEN 3 ELSE 12 END) MONTH)
                               FROM payments pay WHERE pay.member_id = m.member_id)";

    public static function validate(array $in, bool $isUpdate = false): array
    {
        $errors = [];
        $name = trim($in['name'] ?? '');
        if (!preg_match("/^[A-Za-z][A-Za-z .]{1,99}$/", $name)) {
            $errors[] = 'Name must be 2 to 100 characters using letters, spaces and full stops.';
        }
        $phone = normalise_phone($in['phone'] ?? '');
        if (!preg_match('/^\d{10,15}$/', $phone)) {
            $errors[] = 'Phone number must contain 10 to 15 digits.';
        }
        if (strlen(trim($in['address'] ?? '')) > 255) {
            $errors[] = 'Address must be 255 characters or fewer.';
        }
        $planId = (int)($in['plan_id'] ?? 0);
        if ($planId <= 0 || !PlanController::getPlan($planId)) {
            $errors[] = 'Select a membership plan.';
        }
        $date = $in['joining_date'] ?? '';
        if (!valid_date($date) || !not_future($date)) {
            $errors[] = 'Joining date must be a valid date that is not in the future.';
        }
        if ($isUpdate && !in_array($in['status'] ?? '', self::STATUSES, true)) {
            $errors[] = 'Status must be Active or Inactive.';
        }
        return $errors;
    }

    public static function addMember(array $in): array
    {
        $errors = self::validate($in);
        if (!$errors) {
            $address = trim($in['address'] ?? '');
            Database::query(
                "INSERT INTO members (name, phone, address, plan_id, joining_date, status)
                 VALUES (?, ?, ?, ?, ?, 'Active')",
                [trim($in['name']), normalise_phone($in['phone']), $address === '' ? null : $address,
                 (int)$in['plan_id'], $in['joining_date']]
            );
        }
        return $errors;
    }

    public static function updateMember(int $memberId, array $in): array
    {
        $errors = self::validate($in, true);
        if (!$errors) {
            $address = trim($in['address'] ?? '');
            Database::query(
                'UPDATE members SET name = ?, phone = ?, address = ?, plan_id = ?, joining_date = ?, status = ?
                  WHERE member_id = ?',
                [trim($in['name']), normalise_phone($in['phone']), $address === '' ? null : $address,
                 (int)$in['plan_id'], $in['joining_date'], $in['status'], $memberId]
            );
        }
        return $errors;
    }

    /**
     * Deletes a member only when no attendance or payment history exists.
     * Members with history are kept so fee records are never lost; the admin
     * is asked to mark them Inactive instead.
     */
    public static function deleteMember(int $memberId): ?string
    {
        $visits = Database::query('SELECT COUNT(*) FROM attendance WHERE member_id = ?', [$memberId])->fetchColumn();
        $payments = Database::query('SELECT COUNT(*) FROM payments WHERE member_id = ?', [$memberId])->fetchColumn();
        if ($visits > 0 || $payments > 0) {
            return "This member has $visits attendance and $payments payment record(s). "
                 . 'Set the status to Inactive instead so the history is kept.';
        }
        Database::query('DELETE FROM members WHERE member_id = ?', [$memberId]);
        return null;
    }

    public static function getMember(int $memberId): ?array
    {
        return Database::query('SELECT * FROM members WHERE member_id = ?', [$memberId])->fetch() ?: null;
    }

    /** Lists members with their plan and the date until which their fee is paid. */
    public static function listMembers(string $search = ''): array
    {
        $sql = "SELECT m.*, p.plan_name, p.fee_amount, " . self::PAID_UNTIL_SQL . " AS paid_until
                  FROM members m
                  JOIN membership_plans p ON p.plan_id = m.plan_id";
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE m.name LIKE ? OR m.phone LIKE ?';
            $params = ["%$search%", '%' . normalise_phone($search) . '%'];
        }
        $sql .= ' ORDER BY m.status, m.name';
        return Database::query($sql, $params)->fetchAll();
    }

    public static function listActive(): array
    {
        return Database::query(
            "SELECT m.member_id, m.name, p.fee_amount FROM members m
               JOIN membership_plans p ON p.plan_id = m.plan_id
              WHERE m.status = 'Active' ORDER BY m.name"
        )->fetchAll();
    }
}
