<?php
/** PlanController: addPlan(), updatePlan(), deletePlan(), listPlans(). */

require_once __DIR__ . '/../includes/helpers.php';

class PlanController
{
    const DURATIONS = ['Monthly', 'Quarterly', 'Yearly'];

    /** Returns a list of error messages; an empty list means the input is valid. */
    public static function validate(array $in, ?int $planId = null): array
    {
        $errors = [];
        $name = trim($in['plan_name'] ?? '');
        if (strlen($name) < 2 || strlen($name) > 50) {
            $errors[] = 'Plan name must be 2 to 50 characters.';
        } else {
            $dup = Database::query(
                'SELECT COUNT(*) FROM membership_plans WHERE LOWER(plan_name) = LOWER(?) AND plan_id <> ?',
                [$name, $planId ?? 0]
            )->fetchColumn();
            if ($dup > 0) {
                $errors[] = 'A plan with this name already exists.';
            }
        }
        if (!in_array($in['duration'] ?? '', self::DURATIONS, true)) {
            $errors[] = 'Choose Monthly, Quarterly or Yearly.';
        }
        $fee = $in['fee_amount'] ?? '';
        if (!is_numeric($fee) || $fee <= 0 || $fee > 1000000) {
            $errors[] = 'Fee must be a number greater than zero.';
        }
        return $errors;
    }

    public static function addPlan(array $in): array
    {
        $errors = self::validate($in);
        if (!$errors) {
            Database::query(
                'INSERT INTO membership_plans (plan_name, duration, fee_amount) VALUES (?, ?, ?)',
                [trim($in['plan_name']), $in['duration'], $in['fee_amount']]
            );
        }
        return $errors;
    }

    public static function updatePlan(int $planId, array $in): array
    {
        $errors = self::validate($in, $planId);
        if (!$errors) {
            Database::query(
                'UPDATE membership_plans SET plan_name = ?, duration = ?, fee_amount = ? WHERE plan_id = ?',
                [trim($in['plan_name']), $in['duration'], $in['fee_amount'], $planId]
            );
        }
        return $errors;
    }

    /** A plan that is still assigned to members cannot be deleted. */
    public static function deletePlan(int $planId): ?string
    {
        $inUse = Database::query('SELECT COUNT(*) FROM members WHERE plan_id = ?', [$planId])->fetchColumn();
        if ($inUse > 0) {
            return "This plan is assigned to $inUse member(s). Move them to another plan before deleting it.";
        }
        Database::query('DELETE FROM membership_plans WHERE plan_id = ?', [$planId]);
        return null;
    }

    public static function getPlan(int $planId): ?array
    {
        return Database::query('SELECT * FROM membership_plans WHERE plan_id = ?', [$planId])->fetch() ?: null;
    }

    public static function listPlans(): array
    {
        return Database::query(
            'SELECT p.*, COUNT(m.member_id) AS member_count
               FROM membership_plans p
               LEFT JOIN members m ON m.plan_id = p.plan_id
              GROUP BY p.plan_id
              ORDER BY p.fee_amount'
        )->fetchAll();
    }
}
