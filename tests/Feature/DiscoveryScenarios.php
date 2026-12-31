<?php

namespace Tests\Feature;

/** Seven made-up clients: answers, the screens they must be asked, the offer we expect. */
class DiscoveryScenarios
{
    public static function common(): array
    {
        return ['business_does' => 'We run a small business', 'business_type' => 'services', 'find_you' => ['google', 'referrals'], 'trigger' => 'A bad week in March', 'tried' => 'no',
            'first_fix' => 'The slow part', 'has_deadline' => 'soon', 'budget_state' => 'discuss', 'approver' => 'me'];
    }

    private static function n(float|int $v, string $basis = 'estimate'): array { return ['basis' => $basis, 'value' => $v]; }

    /** @return array<string, array{0: array, 1: string[], 2: string, 3: string}> answers, screens, request, offer */
    public static function all(): array
    {
        $u = ['basis' => 'unknown', 'value' => null];

        return [
            'cleaning' => [['trigger' => 'Lost a contract because nobody replied', 'areas' => ['followup'], 'enquiries' => self::n(120), 'enquiries_won' => self::n(30), 'enquiries_missed' => self::n(35), 'sale_value' => self::n(2000),
                'enquiries_tracked' => 'inbox', 'response_time' => 'days'] + self::common(), ['enquiries', 'tracking', 'replying'], 'We need a new website', 'workflow_automation'],
            'daycare' => [['areas' => ['admin'], 'task' => 'Typing enrolment forms into the register', 'task_people' => self::n(2), 'task_times' => self::n(10), 'task_minutes' => self::n(20), 'double_entry' => 'two', 'double_entry_where' => 'Paper form and spreadsheet'] + self::common(),
                ['task', 'task_time', 'double_entry'], 'Online enrolment', 'workflow_automation'],
            'auction' => [['areas' => ['operations', 'admin'], 'primary_area' => 'operations', 'task' => 'Registering bidders before each sale', 'task_people' => self::n(4), 'task_times' => self::n(30), 'task_minutes' => self::n(12), 'double_entry' => 'more', 'double_entry_where' => 'Form, spreadsheet, accounts'] + self::common(),
                ['primary', 'task', 'double_entry'], 'Custom software', 'operations_system'],
            'startup' => [['business_type' => 'startup', 'areas' => ['product'], 'product_problem' => 'Tutors can’t find students nearby', 'product_talked' => 'month', 'product_heard' => 'Six paid a deposit', 'product_commit' => 'money'] + self::common(),
                ['product', 'demand'], 'Build an app', 'product_mvp'],
            'downtime' => [['areas' => ['performance'], 'busy_when' => 'Black Friday, people ordering', 'volume_normal' => self::n(400, 'exact'), 'volume_busy' => self::n(2600, 'exact'), 'struggled' => 'system', 'struggle_result' => 'Down for five hours'] + self::common(),
                ['busy', 'struggle'], 'Faster hosting', 'cloud_devops'],
            'basic' => [['areas' => ['found'], 'has_website' => 'no', 'enquiries' => $u] + self::common(), ['website', 'enquiries'], 'A simple website', 'business_website'],
            'unsure' => [['areas' => ['unsure'], 'own_words' => 'Everything takes too long'] + self::common(), ['own_words'], 'Not sure', 'further_discovery'],
        ];
    }
}
