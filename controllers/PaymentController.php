<?php
/** PaymentController: recordPayment(), listPayments(). */

require_once __DIR__ . '/../includes/helpers.php';

class PaymentController
{
    public static function recordPayment(array $in): array
    {
        $errors = [];
        $memberId = (int)($in['member_id'] ?? 0);
        if ($memberId <= 0 || !Database::query('SELECT 1 FROM members WHERE member_id = ?', [$memberId])->fetch()) {
            $errors[] = 'Select a member.';
        }
        $amount = $in['amount'] ?? '';
        if (!is_numeric($amount) || $amount <= 0 || $amount > 1000000) {
            $errors[] = 'Amount must be a number greater than zero.';
        }
        $date = $in['payment_date'] ?? '';
        if (!valid_date($date) || !not_future($date)) {
            $errors[] = 'Payment date must be a valid date that is not in the future.';
        }
        if (!$errors) {
            Database::query(
                'INSERT INTO payments (member_id, amount, payment_date) VALUES (?, ?, ?)',
                [$memberId, $amount, $date]
            );
        }
        return $errors;
    }

    /** Payments for one calendar month, given as YYYY-MM. */
    public static function listPayments(string $month): array
    {
        return Database::query(
            "SELECT pay.payment_id, pay.amount, pay.payment_date, m.name, p.plan_name
               FROM payments pay
               JOIN members m ON m.member_id = pay.member_id
               JOIN membership_plans p ON p.plan_id = m.plan_id
              WHERE DATE_FORMAT(pay.payment_date, '%Y-%m') = ?
              ORDER BY pay.payment_date DESC, pay.payment_id DESC",
            [$month]
        )->fetchAll();
    }

    public static function listMembersForPayment(): array
    {
        return Database::query(
            'SELECT m.member_id, m.name, m.status, p.fee_amount FROM members m
               JOIN membership_plans p ON p.plan_id = m.plan_id
              ORDER BY m.status, m.name'
        )->fetchAll();
    }
}
