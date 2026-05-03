<?php
// src/Rule/RuleInterface.php

namespace App\Rule;

use App\Entity\Transaction;

interface RuleInterface
{
    public function evaluate(Transaction $transaction): RuleResult;
    public function getName(): string;
    public function getWeight(): int;
}

class RuleResult
{
    private string $ruleName;
    private int $scoreContribution;
    private string $severity;
    private string $reason;
    private array $metadata;

    public function __construct(string $ruleName, int $scoreContribution, string $severity, string $reason, array $metadata = [])
    {
        $this->ruleName = $ruleName;
        $this->scoreContribution = $scoreContribution;
        $this->severity = $severity;
        $this->reason = $reason;
        $this->metadata = $metadata;
    }

    public function getRuleName(): string { return $this->ruleName; }
    public function getScoreContribution(): int { return $this->scoreContribution; }
    public function getSeverity(): string { return $this->severity; }
    public function getReason(): string { return $this->reason; }
    public function getMetadata(): array { return $this->metadata; }
}