<?php
/** DashboardController: getStatistics() aggregates the figures shown on the dashboard. */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/MemberController.php';

class DashboardController
{
    /**
     * A member's fee is up to date when the latest payment plus the plan
     * duration (1, 3 or 12 months) is later than today.
     */
    public static function getStatistics(): array
    {
        $totals = Database::query(
            "SELECT COUNT(*) AS total_members,
                    COALESCE(SUM(status = 'Active'), 0) AS active_members,
                    COALESCE(SUM(status = 'Active' AND paid_until > CURDATE()), 0) AS fees_up_to_date
               FROM (SELECT m.status, " . MemberController::PAID_UNTIL_SQL . " AS paid_until
                       FROM members m JOIN membership_plans p ON p.plan_id = m.plan_id) AS t"
        )->fetch();

        $collected = Database::query(
            "SELECT COALESCE(SUM(amount), 0) FROM payments
              WHERE payment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        )->fetchColumn();

        $today = Database::query('SELECT COUNT(*) FROM attendance WHERE `date` = CURDATE()')->fetchColumn();

        $active = (int)$totals['active_members'];
        $upToDate = (int)$totals['fees_up_to_date'];
        return [
            'total_members'    => (int)$totals['total_members'],
            'active_members'   => $active,
            'fees_up_to_date'  => $upToDate,
            'fee_due'          => $active - $upToDate,
            'collected_month'  => (float)$collected,
            'attendance_today' => (int)$today,
        ];
    }

    /** Active members whose fee has expired or who have never paid. */
    public static function feeDueList(int $limit = 10): array
    {
        return Database::query(
            "SELECT * FROM (
                 SELECT m.member_id, m.name, m.phone, p.plan_name, p.fee_amount,
                        " . MemberController::PAID_UNTIL_SQL . " AS paid_until
                   FROM members m JOIN membership_plans p ON p.plan_id = m.plan_id
                  WHERE m.status = 'Active') AS t
              WHERE paid_until IS NULL OR paid_until <= CURDATE()
              ORDER BY paid_until IS NOT NULL, paid_until, name
              LIMIT " . (int)$limit
        )->fetchAll();
    }
}
