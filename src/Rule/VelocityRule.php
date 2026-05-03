<?php
// src/Rule/VelocityRule.php

namespace App\Rule;

use App\Entity\Transaction;
use App\Repository\TransactionRepository;

class VelocityRule implements RuleInterface
{
    private TransactionRepository $transactionRepository;

    public function __construct(TransactionRepository $transactionRepository)
    {
        $this->transactionRepository = $transactionRepository;
    }

    public function evaluate(Transaction $transaction): RuleResult
    {
        $oneHourAgo = new \DateTimeImmutable('-1 hour');
        
        $emailCount = $this->transactionRepository->countByEmailInLastHour(
            $transaction->getEmail(),
            $oneHourAgo
        );
        
        $score = 0;
        $reason = "Normal velocity";
        
        if ($emailCount > 10) {
            $score = 60;
            $reason = "Extreme velocity: {$emailCount} transactions in last hour";
        } elseif ($emailCount > 5) {
            $score = 40;
            $reason = "High velocity: {$emailCount} transactions in last hour";
        } elseif ($emailCount > 2) {
            $score = 20;
            $reason = "Elevated velocity: {$emailCount} transactions in last hour";
        }
        
        // Check IP velocity too
        $ipCount = $this->transactionRepository->countByIpInLastHour(
            $transaction->getIpAddress(),
            $oneHourAgo
        );
        
        if ($ipCount > 20) {
            $score = max($score, 50);
            $reason .= " + High IP velocity ({$ipCount} from same IP)";
        }
        
        return new RuleResult(
            $this->getName(),
            $score,
            $score > 50 ? 'critical' : ($score > 20 ? 'medium' : 'low'),
            $reason,
            ['email_count' => $emailCount, 'ip_count' => $ipCount]
        );
    }

    public function getName(): string
    {
        return 'velocity';
    }

    public function getWeight(): int
    {
        return 30;
    }
}