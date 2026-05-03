<?php
// src/Rule/EmailReputationRule.php

namespace App\Rule;

use App\Entity\Transaction;

class EmailReputationRule implements RuleInterface
{
    private array $disposableDomains = [
        'tempmail.com', '10minutemail.com', 'guerrillamail.com',
        'mailinator.com', 'throwawaymail.com'
    ];

    public function evaluate(Transaction $transaction): RuleResult
    {
        $email = $transaction->getEmail();
        $domain = substr(strrchr($email, "@"), 1);
        
        // Check for disposable email
        if (in_array($domain, $this->disposableDomains)) {
            return new RuleResult(
                $this->getName(),
                45,
                'high',
                "Disposable email domain detected: {$domain}"
            );
        }
        
        // Check for suspicious patterns
        if (preg_match('/^[a-zA-Z0-9]+[0-9]{5,}@/', $email)) {
            return new RuleResult(
                $this->getName(),
                30,
                'medium',
                "Suspicious email pattern (random numbers)"
            );
        }
        
        return new RuleResult(
            $this->getName(),
            0,
            'low',
            "Email domain appears legitimate"
        );
    }

    public function getName(): string
    {
        return 'email_reputation';
    }

    public function getWeight(): int
    {
        return 25;
    }
}